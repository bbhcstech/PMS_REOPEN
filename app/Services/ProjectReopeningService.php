<?php

namespace App\Services;

use App\Models\{
    Client,
    Project,
    ProjectActivity,
    ProjectManagerAssignment,
    ProjectReopening,
    ProjectUpdate,
    Reply,
    Task,
    Ticket,
    TicketActivity,
    User
};
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{DB, Log, Mail, Schema, Storage};
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProjectReopeningService
{
    public function generateTicketCode(int $companyId): string
    {
        $year = now()->format('Y');
        $prefix = "TKT-{$year}-";

        $lastCode = Ticket::withoutGlobalScopes()
            ->where(function ($q) use ($companyId) {
                $q->where('company_id', $companyId)->orWhereNull('company_id');
            })
            ->where('ticket_code', 'like', $prefix . '%')
            ->lockForUpdate()
            ->orderByDesc('id')
            ->value('ticket_code');

        $nextNum = 1;
        if ($lastCode && preg_match('/-(\d+)$/', $lastCode, $m)) {
            $nextNum = ((int) $m[1]) + 1;
        } else {
            $nextNum = (Ticket::withoutGlobalScopes()->max('id') ?? 0) + 1;
        }

        return $prefix . str_pad((string) $nextNum, 4, '0', STR_PAD_LEFT);
    }

    public function storeTicketAttachment(UploadedFile $file, int $companyId, string $folder = 'client-tickets'): string
    {
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'bin');
        $filename = (string) Str::uuid() . '.' . preg_replace('/[^a-z0-9]/i', '', $ext);
        $relativeDir = trim($folder, '/') . '/' . $companyId;
        Storage::disk('local')->putFileAs($relativeDir, $file, $filename);

        return $relativeDir . '/' . $filename;
    }

    public function submitClientTicket(User $user, Client $client, Project $project, array $data, ?UploadedFile $attachment = null): Ticket
    {
        ClientPortalSchema::ensure();

        $companyId = (int) $user->company_id;
        abort_unless(
            (int) $project->company_id === $companyId && (int) $project->client_id === (int) $client->id,
            403,
            'You can only raise tickets for projects authorized under your client account.'
        );

        $reopeningRequested = ! empty($data['reopening_requested']);
        $projectStatus = strtolower(trim((string) $project->status));
        if ($reopeningRequested && ! in_array($projectStatus, ['completed', 'closed', 'reopened'], true)) {
            throw ValidationException::withMessages([
                'reopening_requested' => 'Project reopening can only be requested for completed or closed projects.',
            ]);
        }

        $attachmentPath = $attachment ? $this->storeTicketAttachment($attachment, $companyId) : null;

        $ticket = DB::connection('tenant')->transaction(function () use ($user, $client, $project, $companyId, $data, $reopeningRequested, $attachmentPath) {
            $ticketCode = $this->generateTicketCode($companyId);

            $ticket = Ticket::create([
                'company_id' => $companyId,
                'ticket_code' => $ticketCode,
                'client_id' => $client->id,
                'requester_id' => $user->id,
                'requester_type' => 'client',
                'requester_name' => $client->name ?: $user->name,
                'project_id' => $project->id,
                'category' => $data['category'] ?? 'General Support',
                'affected_module' => $data['category'] ?? 'General Support',
                'affected_url' => $data['affected_url'] ?? null,
                'subject' => $data['subject'],
                'description' => $data['description'],
                'priority' => $data['priority'] ?? 'medium',
                'attachment' => $attachmentPath,
                'status' => 'open',
                'reopening_requested' => $reopeningRequested,
                'reopen_status' => $reopeningRequested ? 'pending_review' : 'none',
                'client_resolution_status' => 'none',
                'channel' => 'client_portal',
            ]);

            $this->logActivity(
                $ticket,
                $user->id,
                'Ticket Submitted',
                $reopeningRequested
                    ? 'Ticket ' . $ticketCode . ' submitted with a Project Reopening Request.'
                    : 'Support ticket ' . $ticketCode . ' submitted via Client Portal.',
                true
            );

            return $ticket;
        });

        // Notify Admin and HR (no duplicate tickets created)
        $this->notifyAdminsAndHr(
            $companyId,
            $reopeningRequested ? 'Client Project Reopening Request' : 'New Client Support Ticket',
            ($client->name ?? $user->name) . ' raised ' . $ticket->reference_code . ' for project "' . $project->name . '": ' . $ticket->subject,
            route('tickets.show', $ticket->id),
            [
                'ticket_id' => $ticket->id,
                'project_id' => $project->id,
                'type' => $reopeningRequested ? 'client_reopening_requested' : 'client_ticket_submitted',
                'icon' => 'fa-ticket',
                'color' => $reopeningRequested ? 'warning' : 'info',
            ]
        );

        // Notify Client
        $this->notifyClient(
            $ticket,
            'Ticket Submitted: ' . $ticket->reference_code,
            'Your ticket "' . $ticket->subject . '" for "' . $project->name . '" has been submitted and routed to our review team.',
            route('client.tickets.show', $ticket->id),
            ['type' => 'client_ticket_confirmation']
        );

        return $ticket;
    }

    /**
     * Admin OR HR first-final-decision approval / rejection / info request for client reopening tickets.
     */
    public function reviewReopeningRequest(Ticket $ticket, User $reviewer, string $decision, ?string $note = null): Ticket
    {
        ClientPortalSchema::ensure();

        abort_unless(
            $reviewer->company_id && (WorkforceAccess::isAdmin($reviewer) || WorkforceAccess::isHr($reviewer)),
            403,
            'Only Company Admin or HR may review reopening requests.'
        );

        $companyId = (int) $reviewer->company_id;
        abort_unless((int) ($ticket->company_id ?: $ticket->requester?->company_id) === $companyId, 403);

        $trimmedNote = trim((string) $note);
        if (in_array($decision, ['reject', 'request_info'], true) && $trimmedNote === '') {
            throw ValidationException::withMessages([
                'note' => $decision === 'reject'
                    ? 'A rejection reason is required.'
                    : 'Please specify what additional information the client needs to provide.',
            ]);
        }

        $result = DB::connection('tenant')->transaction(function () use ($ticket, $reviewer, $companyId, $decision, $trimmedNote) {
            /** @var Ticket $lockedTicket */
            $lockedTicket = Ticket::withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->whereKey($ticket->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedTicket->reopening_requested) {
                throw ValidationException::withMessages(['decision' => 'This ticket does not contain a project reopening request.']);
            }

            if ($decision === 'request_info') {
                if (in_array($lockedTicket->reopen_status, ['approved', 'rejected'], true)) {
                    throw ValidationException::withMessages(['decision' => 'A final reopening decision has already been recorded.']);
                }

                $lockedTicket->forceFill([
                    'reopen_status' => 'more_info_requested',
                    'status' => 'pending',
                    'reopen_reviewed_by' => $reviewer->id,
                    'reopen_reviewed_at' => now(),
                    'reopen_review_note' => $trimmedNote,
                ])->save();

                Reply::create([
                    'ticket_id' => $lockedTicket->id,
                    'user_id' => $reviewer->id,
                    'message' => 'Additional information requested: ' . $trimmedNote,
                    'is_internal' => false,
                ]);

                $this->logActivity(
                    $lockedTicket,
                    $reviewer->id,
                    'More Information Requested',
                    'Reviewer requested clarification: ' . $trimmedNote,
                    true
                );

                return ['ticket' => $lockedTicket, 'pm' => null, 'needs_pm_assignment' => false, 'reopened_now' => false];
            }

            if (in_array($lockedTicket->reopen_status, ['approved', 'rejected'], true)) {
                throw ValidationException::withMessages([
                    'decision' => 'A final decision (' . strtoupper($lockedTicket->reopen_status) . ') has already been recorded for this ticket.',
                ]);
            }

            $reviewerRoleLabel = WorkforceAccess::isAdmin($reviewer) ? 'Admin' : 'HR';

            if ($decision === 'reject') {
                $lockedTicket->forceFill([
                    'reopen_status' => 'rejected',
                    'status' => 'closed',
                    'reopen_reviewed_by' => $reviewer->id,
                    'reopen_reviewed_at' => now(),
                    'reopen_review_note' => $trimmedNote,
                    'closed_at' => now(),
                ])->save();

                $this->logActivity(
                    $lockedTicket,
                    $reviewer->id,
                    'Reopening Rejected',
                    'Reopening request declined by ' . $reviewerRoleLabel . '. Reason: ' . $trimmedNote,
                    true
                );

                return ['ticket' => $lockedTicket, 'pm' => null, 'needs_pm_assignment' => false, 'reopened_now' => false];
            }

            // decision === 'approve'
            /** @var Project $project */
            $project = Project::withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->whereKey($lockedTicket->project_id)
                ->lockForUpdate()
                ->firstOrFail();

            $activeCycle = ProjectReopening::withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->where('project_id', $project->id)
                ->where('status', 'active')
                ->lockForUpdate()
                ->first();

            $reopenedNow = false;
            if (! $activeCycle) {
                $cycleNumber = (int) ($project->reopen_count ?? 0) + 1;
                $previousStatus = (string) ($project->status ?: 'completed');
                $previousCompletion = (int) ($project->completion_percent ?? 100);
                $previousCompletedAt = $project->completed_at ?? $project->original_completed_at ?? $project->updated_at;

                if (empty($project->original_completed_at) && strtolower($previousStatus) === 'completed') {
                    $project->original_completed_at = $previousCompletedAt;
                }

                $project->forceFill([
                    'status' => 'reopened',
                    'last_reopened_at' => now(),
                    'reopen_count' => $cycleNumber,
                ])->save();

                $activeCycle = ProjectReopening::create([
                    'company_id' => $companyId,
                    'project_id' => $project->id,
                    'ticket_id' => $lockedTicket->id,
                    'reopen_cycle_number' => $cycleNumber,
                    'status' => 'active',
                    'previous_status' => $previousStatus,
                    'previous_completion_percent' => $previousCompletion,
                    'previous_completed_at' => $previousCompletedAt,
                    'reason' => $trimmedNote ?: ('Approved support ticket ' . $lockedTicket->reference_code . ': ' . $lockedTicket->subject),
                    'approved_by' => $reviewer->id,
                    'approved_by_role' => strtolower($reviewerRoleLabel),
                    'approved_at' => now(),
                ]);

                ProjectActivity::create([
                    'project_id' => $project->id,
                    'activity' => $reviewer->name . ' (' . $reviewerRoleLabel . ') reopened project for ticket ' . $lockedTicket->reference_code,
                ]);

                ProjectUpdate::create([
                    'project_id' => $project->id,
                    'employee_id' => null,
                    'status' => 'reopened',
                    'progress' => (int) ($project->completion_percent ?? 0),
                    'remarks' => 'Reopened (Cycle #' . $cycleNumber . ') via ' . $lockedTicket->reference_code . '.',
                    'updated_by' => $reviewer->id,
                ]);

                $reopenedNow = true;
            }

            $activePm = $project->resolvedActiveProjectManager();
            if ($activePm && empty($project->project_manager_id)) {
                $project->forceFill(['project_manager_id' => $activePm->id])->saveQuietly();
                ProjectManagerAssignment::firstOrCreate([
                    'company_id' => $companyId,
                    'project_id' => $project->id,
                    'project_manager_id' => $activePm->id,
                    'is_active' => true,
                ], [
                    'ticket_id' => $lockedTicket->id,
                    'assigned_by' => $reviewer->id,
                    'assigned_at' => now(),
                ]);
            }

            $lockedTicket->forceFill([
                'reopen_status' => 'approved',
                'status' => 'reopened',
                'reopen_reviewed_by' => $reviewer->id,
                'reopen_reviewed_at' => now(),
                'reopen_review_note' => $trimmedNote ?: null,
                'forwarded_to_pm_id' => $activePm?->id,
                'forwarded_to_pm_at' => $activePm ? now() : null,
                'agent_id' => $activePm?->id,
            ])->save();

            $this->logActivity(
                $lockedTicket,
                $reviewer->id,
                'Reopening Approved',
                'Project reopening approved by ' . $reviewerRoleLabel . '.',
                true
            );

            $this->logActivity(
                $lockedTicket,
                $reviewer->id,
                'Project Reopened',
                'Project "' . $project->name . '" reopened cleanly (Cycle #' . $activeCycle->reopen_cycle_number . ').',
                true
            );

            if ($activePm) {
                $this->logActivity(
                    $lockedTicket,
                    $reviewer->id,
                    'Forwarded to Project Manager',
                    'Ticket forwarded to Project Manager ' . $activePm->name . '.',
                    false,
                    $activePm->id
                );
            } else {
                $this->logActivity(
                    $lockedTicket,
                    $reviewer->id,
                    'PM Reassignment Required',
                    'Original Project Manager is inactive or unassigned. Admin/HR reassignment required.',
                    false
                );
            }

            return [
                'ticket' => $lockedTicket->fresh(),
                'pm' => $activePm,
                'needs_pm_assignment' => $activePm === null,
                'reopened_now' => $reopenedNow,
            ];
        });

        /** @var Ticket $updatedTicket */
        $updatedTicket = $result['ticket'];
        $project = $updatedTicket->project;

        // Post-commit notifications
        if ($decision === 'request_info') {
            $this->notifyClient(
                $updatedTicket,
                'Action Needed on ' . $updatedTicket->reference_code,
                'Additional information was requested: ' . $trimmedNote,
                route('client.tickets.show', $updatedTicket->id),
                ['type' => 'client_ticket_more_info']
            );
        } elseif ($decision === 'reject') {
            $this->notifyClient(
                $updatedTicket,
                'Reopening Request Declined: ' . $updatedTicket->reference_code,
                'Your reopening request for "' . ($project?->name ?? 'project') . '" was declined. Reason: ' . $trimmedNote,
                route('client.tickets.show', $updatedTicket->id),
                ['type' => 'client_reopening_rejected']
            );
            $this->notifyPeerReviewers($reviewer, $updatedTicket, 'Rejected');
        } else {
            $this->notifyClient(
                $updatedTicket,
                'Project Reopened: ' . ($project?->name ?? $updatedTicket->reference_code),
                'Your reopening request for ticket ' . $updatedTicket->reference_code . ' has been approved and the project has been reopened.',
                route('client.tickets.show', $updatedTicket->id),
                ['type' => 'client_reopening_approved']
            );
            $this->notifyPeerReviewers($reviewer, $updatedTicket, 'Approved');

            if ($result['pm']) {
                SystemNotificationService::notifyUser(
                    $result['pm'],
                    'Reopened Ticket Assigned: ' . $updatedTicket->reference_code,
                    'Ticket ' . $updatedTicket->reference_code . ' on "' . ($project?->name ?? 'Project') . '" has been forwarded to you for resolution.',
                    route('tickets.show', $updatedTicket->id),
                    ['ticket_id' => $updatedTicket->id, 'project_id' => $project?->id, 'type' => 'pm_reopened_ticket_assigned']
                );
            } else {
                $this->notifyAdminsAndHr(
                    $companyId,
                    'PM Assignment Required for Reopened Ticket',
                    'Original Project Manager for "' . ($project?->name ?? 'Project') . '" is inactive/unavailable. Please assign an active Project Manager for ' . $updatedTicket->reference_code . '.',
                    route('tickets.show', $updatedTicket->id),
                    ['ticket_id' => $updatedTicket->id, 'project_id' => $project?->id, 'type' => 'pm_reassignment_required', 'color' => 'danger']
                );
            }
        }

        return $updatedTicket;
    }

    /**
     * Assign or reassign an active Project Manager and forward pending reopened tickets.
     */
    public function assignProjectManager(Project $project, User $actor, int $newManagerId, ?Ticket $ticket = null, ?string $reason = null): ProjectManagerAssignment
    {
        ClientPortalSchema::ensure();

        abort_unless(
            $actor->company_id && (WorkforceAccess::isAdmin($actor) || WorkforceAccess::isHr($actor)),
            403,
            'Only Company Admin or HR may reassign Project Managers.'
        );

        $companyId = (int) $actor->company_id;
        abort_unless((int) $project->company_id === $companyId, 403);

        $newManager = User::withoutGlobalScopes()
            ->with('employeeDetail')
            ->where('company_id', $companyId)
            ->findOrFail($newManagerId);

        abort_if(
            in_array($newManager->normalizedRole(), ['client', 'superadmin'], true) || ! $newManager->isWorkforceActive(),
            422,
            'Selected user is inactive or ineligible to act as a Project Manager.'
        );

        $assignment = DB::connection('tenant')->transaction(function () use ($project, $actor, $newManager, $companyId, $ticket, $reason) {
            ProjectManagerAssignment::withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->where('project_id', $project->id)
                ->where('is_active', true)
                ->update(['is_active' => false, 'ended_at' => now()]);

            $assignment = ProjectManagerAssignment::create([
                'company_id' => $companyId,
                'project_id' => $project->id,
                'ticket_id' => $ticket?->id,
                'project_manager_id' => $newManager->id,
                'assigned_by' => $actor->id,
                'is_active' => true,
                'reassignment_reason' => $reason ?: 'Project Manager assigned during ticket handling.',
                'assigned_at' => now(),
            ]);

            $project->forceFill(['project_manager_id' => $newManager->id])->saveQuietly();
            $project->users()->syncWithoutDetaching([
                $newManager->id => [
                    'role' => 'Project Admin',
                    'assigned_by' => $actor->id,
                    'assigned_at' => now(),
                ],
            ]);

            $ticketsToForward = Ticket::withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->where('project_id', $project->id)
                ->where('reopen_status', 'approved')
                ->whereNotIn('status', ['closed'])
                ->when($ticket, fn ($q) => $q->whereKey($ticket->id))
                ->get();

            foreach ($ticketsToForward as $forwardTicket) {
                $forwardTicket->forceFill([
                    'forwarded_to_pm_id' => $newManager->id,
                    'forwarded_to_pm_at' => now(),
                    'agent_id' => $newManager->id,
                ])->save();

                $this->logActivity(
                    $forwardTicket,
                    $actor->id,
                    'Project Manager Assigned',
                    'Ticket forwarded to Project Manager ' . $newManager->name . ($reason ? ' (' . $reason . ')' : '.'),
                    false,
                    $newManager->id
                );
            }

            ProjectActivity::create([
                'project_id' => $project->id,
                'activity' => $actor->name . ' assigned active Project Manager: ' . $newManager->name,
            ]);

            return $assignment;
        });

        SystemNotificationService::notifyUser(
            $newManager,
            'Assigned as Project Manager: ' . $project->name,
            'You have been assigned to manage reopened project "' . $project->name . '"' . ($ticket ? ' for ticket ' . $ticket->reference_code : '') . '.',
            $ticket ? route('tickets.show', $ticket->id) : route('projects.show', $project->id),
            ['project_id' => $project->id, 'ticket_id' => $ticket?->id, 'type' => 'pm_reassigned']
        );

        return $assignment;
    }

    public function markReadyForVerification(Ticket $ticket, User $actor, ?string $summary = null): Ticket
    {
        ClientPortalSchema::ensure();

        $companyId = (int) $actor->company_id;
        abort_unless((int) ($ticket->company_id ?: $ticket->requester?->company_id) === $companyId, 403);
        $project = $ticket->project;

        $isAuthorizedPm = $project && ((int) $project->project_manager_id === (int) $actor->id || (int) $ticket->forwarded_to_pm_id === (int) $actor->id);
        abort_unless($isAuthorizedPm || TicketAccess::canManage(), 403, 'Only authorized Project Manager, Admin, or HR may mark work ready for client verification.');

        $incompleteLinkedTasks = $ticket->tasks()
            ->whereRaw("LOWER(COALESCE(status, '')) <> ?", ['completed'])
            ->count();

        if ($incompleteLinkedTasks > 0) {
            throw ValidationException::withMessages([
                'verification' => "All linked project tasks must be Completed before requesting client verification ({$incompleteLinkedTasks} still pending).",
            ]);
        }

        DB::connection('tenant')->transaction(function () use ($ticket, $actor, $summary) {
            $ticket->forceFill([
                'status' => 'resolved',
                'client_resolution_status' => 'awaiting_client',
                'ready_for_client_verification_at' => now(),
            ])->save();

            $this->logActivity(
                $ticket,
                $actor->id,
                'Ready for Client Verification',
                $summary ?: 'Resolution completed and marked ready for client verification.',
                true
            );
        });

        $this->notifyClient(
            $ticket->fresh(),
            'Ready for Your Verification: ' . $ticket->reference_code,
            'Work on "' . $ticket->subject . '" has been completed. Please review and confirm resolution in your Client Portal.',
            route('client.tickets.show', $ticket->id),
            ['type' => 'client_verification_ready']
        );

        return $ticket->fresh();
    }

    public function handleClientResolution(Ticket $ticket, User $clientUser, Client $client, bool $confirmed, ?string $feedback = null): Ticket
    {
        ClientPortalSchema::ensure();

        $companyId = (int) $clientUser->company_id;
        abort_unless(
            (int) $ticket->company_id === $companyId && (int) $ticket->client_id === (int) $client->id,
            403,
            'Unauthorized resolution update.'
        );

        if ($ticket->status !== 'resolved' && $ticket->client_resolution_status !== 'awaiting_client') {
            throw ValidationException::withMessages([
                'resolution' => 'This ticket is not currently awaiting client verification.',
            ]);
        }

        $trimmedFeedback = trim((string) $feedback);
        if (! $confirmed && $trimmedFeedback === '') {
            throw ValidationException::withMessages([
                'feedback' => 'Please describe what still persists so the team can continue fixing it.',
            ]);
        }

        DB::connection('tenant')->transaction(function () use ($ticket, $clientUser, $confirmed, $trimmedFeedback) {
            if ($confirmed) {
                $ticket->forceFill([
                    'status' => 'closed',
                    'client_resolution_status' => 'confirmed',
                    'client_confirmed_at' => now(),
                    'client_resolution_note' => $trimmedFeedback ?: 'Client confirmed issue resolved.',
                    'closed_at' => now(),
                ])->save();

                $this->logActivity(
                    $ticket,
                    $clientUser->id,
                    'Resolved',
                    'Client confirmed the issue is resolved and closed ticket ' . $ticket->reference_code . '.',
                    true
                );
            } else {
                $ticket->forceFill([
                    'status' => 'reopened',
                    'client_resolution_status' => 'persists',
                    'client_resolution_note' => $trimmedFeedback,
                ])->save();

                Reply::create([
                    'ticket_id' => $ticket->id,
                    'user_id' => $clientUser->id,
                    'message' => 'Client reported issue persists: ' . $trimmedFeedback,
                    'is_internal' => false,
                ]);

                $this->logActivity(
                    $ticket,
                    $clientUser->id,
                    'Issue Persists — Ticket Reopened',
                    'Client reported the issue still persists: ' . $trimmedFeedback,
                    true
                );
            }
        });

        $recipients = SystemNotificationService::adminsAndHr($companyId);
        if ($ticket->forwarded_to_pm_id || $ticket->project?->project_manager_id) {
            $pm = User::withoutGlobalScopes()->where('company_id', $companyId)
                ->find($ticket->forwarded_to_pm_id ?: $ticket->project?->project_manager_id);
            if ($pm) {
                $recipients = $recipients->push($pm)->unique('id');
            }
        }

        SystemNotificationService::notifyUser(
            $recipients,
            $confirmed ? 'Client Confirmed Ticket Resolution' : 'Client Reported Issue Persists',
            $confirmed
                ? ($client->name . ' confirmed resolution for ' . $ticket->reference_code . '.')
                : ($client->name . ' reported the issue persists on ' . $ticket->reference_code . ': ' . $trimmedFeedback),
            route('tickets.show', $ticket->id),
            [
                'ticket_id' => $ticket->id,
                'project_id' => $ticket->project_id,
                'type' => $confirmed ? 'client_confirmed_resolution' : 'client_disputed_resolution',
                'color' => $confirmed ? 'success' : 'warning',
            ]
        );

        return $ticket->fresh();
    }

    public function closeReopenedProject(Project $project, User $actor, ?string $closureNotes = null): Project
    {
        ClientPortalSchema::ensure();

        $companyId = (int) $actor->company_id;
        abort_unless((int) $project->company_id === $companyId, 403);
        $isPm = (int) $project->project_manager_id === (int) $actor->id;
        abort_unless($isPm || in_array($actor->normalizedRole(), ['admin', 'hr', 'manager', 'superadmin'], true), 403);

        DB::connection('tenant')->transaction(function () use ($project, $actor, $companyId, $closureNotes) {
            /** @var Project $lockedProject */
            $lockedProject = Project::withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->whereKey($project->id)
                ->lockForUpdate()
                ->firstOrFail();

            $activeCycle = ProjectReopening::withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->where('project_id', $lockedProject->id)
                ->where('status', 'active')
                ->lockForUpdate()
                ->first();

            if (strtolower((string) $lockedProject->status) !== 'reopened' && ! $activeCycle) {
                throw ValidationException::withMessages(['project' => 'This project is not currently in a reopened cycle.']);
            }

            // Ensure no other active reopening tickets remain unclosed
            $openReopeningTickets = Ticket::withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->where('project_id', $lockedProject->id)
                ->where('reopening_requested', true)
                ->whereIn('reopen_status', ['pending_review', 'more_info_requested', 'approved'])
                ->whereRaw("LOWER(COALESCE(status, '')) <> ?", ['closed'])
                ->count();

            if ($openReopeningTickets > 0) {
                throw ValidationException::withMessages([
                    'project' => "Cannot re-close project while {$openReopeningTickets} reopening ticket(s) remain unclosed or awaiting client confirmation.",
                ]);
            }

            // Ensure all tasks linked to reopening tickets on this project are completed
            $linkedTicketIds = Ticket::withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->where('project_id', $lockedProject->id)
                ->where('reopening_requested', true)
                ->pluck('id');

            if ($linkedTicketIds->isNotEmpty()) {
                $pendingTasks = Task::withoutGlobalScopes()
                    ->where('project_id', $lockedProject->id)
                    ->whereIn('ticket_id', $linkedTicketIds)
                    ->whereRaw("LOWER(COALESCE(status, '')) <> ?", ['completed'])
                    ->count();

                if ($pendingTasks > 0) {
                    throw ValidationException::withMessages([
                        'project' => "Cannot re-close project while {$pendingTasks} ticket-linked task(s) remain incomplete.",
                    ]);
                }
            }

            if ($activeCycle) {
                $activeCycle->forceFill([
                    'status' => 'closed',
                    'closed_by' => $actor->id,
                    'closed_at' => now(),
                    'closure_notes' => $closureNotes ?: 'Verified closure after completion of reopened cycle.',
                ])->save();
            }

            $lockedProject->forceFill([
                'status' => 'completed',
                'completed_at' => now(),
                'completion_percent' => 100,
            ])->saveQuietly();

            ProjectActivity::create([
                'project_id' => $lockedProject->id,
                'activity' => $actor->name . ' verified completion and re-closed project: ' . $lockedProject->name,
            ]);

            ProjectUpdate::create([
                'project_id' => $lockedProject->id,
                'employee_id' => null,
                'status' => 'completed',
                'progress' => 100,
                'remarks' => $closureNotes ?: 'Reopened cycle verified and project returned to Completed.',
                'updated_by' => $actor->id,
            ]);
        });

        $fresh = $project->fresh('client.user');
        $clientUser = $fresh?->client?->user;
        if ($clientUser) {
            SystemNotificationService::notifyUser(
                $clientUser,
                'Project Completed: ' . $fresh->name,
                'Project "' . $fresh->name . '" has been verified and returned to Completed status.',
                route('client.projects.show', $fresh->id),
                ['project_id' => $fresh->id, 'type' => 'client_project_reclosed']
            );
        }

        return $fresh;
    }

    public function logActivity(Ticket $ticket, ?int $userId, string $type, string $content, bool $clientVisible = true, ?int $assignedTo = null): TicketActivity
    {
        return TicketActivity::create([
            'ticket_id' => $ticket->id,
            'project_id' => $ticket->project_id,
            'user_id' => $userId,
            'assigned_to' => $assignedTo ?? $ticket->agent_id,
            'group_id' => $ticket->group_id,
            'type_id' => $ticket->type_id,
            'status' => $ticket->status,
            'priority' => $ticket->priority,
            'type' => $type,
            'content' => $content,
            'is_client_visible' => $clientVisible,
        ]);
    }

    public function notifyAdminsAndHr(int $companyId, string $title, string $message, string $url, array $data = []): void
    {
        $recipients = SystemNotificationService::adminsAndHr($companyId);
        SystemNotificationService::send($recipients, $title, $message, $url, ['company_id' => $companyId] + $data);
    }

    public function notifyClient(Ticket $ticket, string $title, string $message, string $url, array $data = []): void
    {
        $clientUser = $ticket->requester ?: $ticket->clientRecord?->user;
        if (! $clientUser || $clientUser->normalizedRole() !== 'client') {
            return;
        }

        SystemNotificationService::send(
            collect([$clientUser]),
            $title,
            $message,
            $url,
            ['company_id' => (int) ($ticket->company_id ?: $clientUser->company_id), 'ticket_id' => $ticket->id, 'project_id' => $ticket->project_id] + $data
        );

        if ($clientUser->email && ($ticket->clientRecord?->email_notifications ?? true)) {
            try {
                Mail::raw("{$title}\n\n{$message}\n\nView details: {$url}", function ($mail) use ($clientUser, $title) {
                    $mail->to($clientUser->email, $clientUser->name)->subject($title);
                });
            } catch (\Throwable $e) {
                Log::warning('Client email notification skipped: ' . $e->getMessage());
            }
        }
    }

    private function notifyPeerReviewers(User $decider, Ticket $ticket, string $outcome): void
    {
        $companyId = (int) $decider->company_id;
        $peers = SystemNotificationService::adminsAndHr($companyId)->reject(fn (User $u) => (int) $u->id === (int) $decider->id);
        if ($peers->isEmpty()) {
            return;
        }

        $role = WorkforceAccess::isAdmin($decider) ? 'Admin' : 'HR';
        SystemNotificationService::send(
            $peers,
            "Reopening Request {$outcome} by {$role}",
            "{$decider->name} ({$role}) already {$outcome} reopening request {$ticket->reference_code}. No duplicate review is needed.",
            route('tickets.show', $ticket->id),
            ['company_id' => $companyId, 'ticket_id' => $ticket->id, 'project_id' => $ticket->project_id, 'type' => 'reopening_decision_recorded']
        );
    }
}
