<?php

namespace App\Services;

use App\Models\Central\CompanyComplaint;
use App\Models\Central\ComplaintConversation;
use App\Models\Central\ComplaintAttachment;
use App\Models\Central\ComplaintActivity;
use App\Models\Central\CentralNotification;
use App\Models\Central\SuperAdminActivityLog;
use App\Models\Central\Company;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{DB, Route};
use Illuminate\Support\Str;

class ComplaintService
{
    /**
     * Create a new complaint from a Company Admin.
     */
    public function createComplaint(array $data, Company $company, $user): CompanyComplaint
    {
        \App\Support\PlatformSupportAccess::authorizeCompanyAdmin($user, (int) $company->id);
        ComplaintSchema::ensure();

        $raisedByName = Str::limit(trim((string) ($user?->name ?: (($company->name ?: 'Company') . ' Admin'))), 150, '');
        $raisedByEmail = Str::limit(trim((string) ($user?->email ?: ($company->email ?: 'admin@company.local'))), 150, '');
        $subject = Str::limit(trim((string) ($data['subject'] ?? 'Support Request')), 255, '');
        $category = Str::limit(trim((string) ($data['category'] ?? 'Technical Issue')) ?: 'Technical Issue', 100, '');
        $priority = strtoupper((string) ($data['priority'] ?? 'MEDIUM'));
        if (! in_array($priority, ['LOW', 'MEDIUM', 'HIGH', 'CRITICAL'], true)) {
            $priority = 'MEDIUM';
        }
        $relatedModule = ! empty($data['related_module']) ? Str::limit((string) $data['related_module'], 100, '') : null;
        $relatedRecordId = ! empty($data['related_record_id']) ? Str::limit((string) $data['related_record_id'], 100, '') : null;

        $complaint = DB::connection('central')->transaction(function () use ($data, $company, $user, $raisedByName, $raisedByEmail, $subject, $category, $priority, $relatedModule, $relatedRecordId) {
            $created = null;
            $ticketId = null;

            for ($attempt = 0; $attempt < 3; $attempt++) {
                $ticketId = CompanyComplaint::generateTicketId();
                try {
                    $created = CompanyComplaint::create([
                        'ticket_id'         => $ticketId,
                        'company_id'        => $company->id,
                        'raised_by_id'      => $user?->id ?? 0,
                        'raised_by_type'    => 'company_admin',
                        'raised_by_name'    => $raisedByName,
                        'raised_by_email'   => $raisedByEmail,
                        'subject'           => $subject,
                        'category'          => $category,
                        'priority'          => $priority,
                        'status'            => 'OPEN',
                        'related_module'    => $relatedModule,
                        'related_record_id' => $relatedRecordId,
                        'description'       => $data['description'],
                        'last_reply_at'     => now(),
                    ]);
                    break;
                } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
                    if ($attempt === 2) {
                        throw $e;
                    }
                }
            }

            // Add initial conversation entry
            ComplaintConversation::create([
                'complaint_id' => $created->id,
                'sender_type'  => 'company_admin',
                'sender_id'    => $user?->id ?? 0,
                'sender_name'  => $raisedByName,
                'sender_email' => $raisedByEmail,
                'message'      => $data['description'],
            ]);

            // Handle attachment file uploads if present
            if (!empty($data['attachment']) && $data['attachment'] instanceof UploadedFile) {
                $this->storeAttachment($created, null, $data['attachment'], 'company_admin');
            }

            // Log complaint activity
            ComplaintActivity::log(
                $created->id,
                'Ticket Created',
                $raisedByName,
                'company_admin',
                $user?->id,
                null,
                'OPEN',
                "Complaint ticket {$ticketId} created by {$raisedByName}."
            );

            return $created;
        });

        // Generate Central System Notification for Super Admin without blocking ticket creation
        $this->notifySafely([
            'company_id'        => $company->id,
            'type'              => 'NEW_COMPLAINT',
            'title'             => Str::limit("New Complaint Raised: {$complaint->ticket_id}", 255, ''),
            'message'           => "{$company->name} raised a {$complaint->priority} priority complaint regarding {$complaint->category}: {$complaint->subject}",
            'severity'          => in_array($complaint->priority, ['HIGH', 'CRITICAL']) ? 'CRITICAL' : 'WARNING',
            'related_module'    => 'Complaints',
            'related_record_id' => Str::limit($complaint->ticket_id, 100, ''),
            'action_url'        => $this->safeComplaintUrl('superadmin.complaints.show', '/superadmin/complaints/' . $complaint->id, $complaint->id),
            'target_audience'   => 'super_admin',
        ]);

        return $complaint;
    }

    /**
     * Add a response message to a complaint timeline.
     */
    public function addResponse(CompanyComplaint $complaint, string $message, $sender, string $senderType = 'super_admin', array $files = []): ComplaintConversation
    {
        if ($senderType !== 'super_admin') \App\Support\PlatformSupportAccess::authorizeCompanyAdmin($sender, (int) $complaint->company_id);
        ComplaintSchema::ensure();
        $senderName = Str::limit(trim((string) ($sender?->name ?: ($senderType === 'super_admin' ? 'Super Admin' : 'Company Admin'))), 150, '');
        $senderEmail = $sender?->email ? Str::limit((string) $sender->email, 150, '') : null;

        $conversation = ComplaintConversation::create([
            'complaint_id' => $complaint->id,
            'sender_type'  => $senderType,
            'sender_id'    => $sender?->id ?? null,
            'sender_name'  => $senderName,
            'sender_email' => $senderEmail,
            'message'      => $message,
        ]);

        // Save attachments if uploaded
        foreach ($files as $file) {
            if ($file instanceof UploadedFile) {
                $this->storeAttachment($complaint, $conversation->id, $file, $senderType);
            }
        }

        $complaint->update(['last_reply_at' => now()]);

        // Auto update status to WAITING FOR COMPANY if Super Admin responds, or IN PROGRESS if Company Admin responds
        if ($senderType === 'super_admin' && in_array($complaint->status, ['OPEN', 'IN PROGRESS'])) {
            $complaint->update(['status' => 'WAITING FOR COMPANY']);
        } elseif ($senderType === 'company_admin' && $complaint->status === 'WAITING FOR COMPANY') {
            $complaint->update(['status' => 'IN PROGRESS']);
        }

        // Log activity
        ComplaintActivity::log(
            $complaint->id,
            'Response Added',
            $senderName,
            $senderType,
            $sender?->id,
            null,
            null,
            "{$senderName} added a response to ticket {$complaint->ticket_id}."
        );

        if ($senderType === 'super_admin') {
            try {
                SuperAdminActivityLog::record(
                    'complaint_response_added',
                    $complaint->company_id,
                    "Responded to complaint ticket #{$complaint->ticket_id}",
                    ['ticket_id' => $complaint->ticket_id, 'complaint_id' => $complaint->id]
                );
            } catch (\Throwable $e) {
                report($e);
            }

            // Generate notification for Company Admin
            $this->notifySafely([
                'company_id'        => $complaint->company_id,
                'type'              => 'COMPLAINT_RESPONSE_RECEIVED',
                'title'             => Str::limit("Response Received on Ticket {$complaint->ticket_id}", 255, ''),
                'message'           => "Super Admin replied to your ticket: {$complaint->subject}",
                'severity'          => 'INFO',
                'related_module'    => 'Complaints',
                'related_record_id' => Str::limit((string) $complaint->ticket_id, 100, ''),
                'action_url'        => $this->safeComplaintUrl('admin.company-complaints.show', '/admin/company-complaints/' . $complaint->id, $complaint->id),
                'target_audience'   => 'company_admin',
            ]);
        } else {
            // Notification for Super Admin
            $this->notifySafely([
                'company_id'        => $complaint->company_id,
                'type'              => 'COMPLAINT_RESPONSE_RECEIVED',
                'title'             => Str::limit("Company Reply on Ticket {$complaint->ticket_id}", 255, ''),
                'message'           => "{$complaint->company?->name} replied to ticket: {$complaint->subject}",
                'severity'          => 'INFO',
                'related_module'    => 'Complaints',
                'related_record_id' => Str::limit((string) $complaint->ticket_id, 100, ''),
                'action_url'        => $this->safeComplaintUrl('superadmin.complaints.show', '/superadmin/complaints/' . $complaint->id, $complaint->id),
                'target_audience'   => 'super_admin',
            ]);
        }

        return $conversation;
    }

    /**
     * Change ticket status.
     */
    public function updateStatus(CompanyComplaint $complaint, string $newStatus, $actor, string $actorType = 'super_admin', ?string $note = null): bool
    {
        if ($actorType !== 'super_admin') \App\Support\PlatformSupportAccess::authorizeCompanyAdmin($actor, (int) $complaint->company_id);
        ComplaintSchema::ensure();
        $newStatus = strtoupper($newStatus);
        $oldStatus = $complaint->status;

        if ($oldStatus === $newStatus) {
            return false;
        }

        $actorName = Str::limit(trim((string) ($actor?->name ?: ($actorType === 'super_admin' ? 'Super Admin' : 'Company Admin'))), 150, '');

        $complaint->update([
            'status'        => $newStatus,
            'last_reply_at' => now(),
        ]);

        ComplaintActivity::log(
            $complaint->id,
            'Status Changed',
            $actorName,
            $actorType,
            $actor?->id,
            $oldStatus,
            $newStatus,
            "Ticket status changed from {$oldStatus} to {$newStatus}." . ($note ? " Note: {$note}" : '')
        );

        if ($actorType === 'super_admin') {
            try {
                SuperAdminActivityLog::record(
                    'complaint_status_updated',
                    $complaint->company_id,
                    "Updated ticket #{$complaint->ticket_id} status from {$oldStatus} to {$newStatus}",
                    ['ticket_id' => $complaint->ticket_id, 'old_status' => $oldStatus, 'new_status' => $newStatus]
                );
            } catch (\Throwable $e) {
                report($e);
            }

            // Generate Notification for Company Admin
            $this->notifySafely([
                'company_id'        => $complaint->company_id,
                'type'              => 'COMPLAINT_STATUS_CHANGED',
                'title'             => Str::limit("Ticket {$complaint->ticket_id} Status Updated", 255, ''),
                'message'           => "Your complaint ticket status has been changed to {$newStatus}.",
                'severity'          => in_array($newStatus, ['RESOLVED', 'CLOSED']) ? 'SUCCESS' : 'INFO',
                'related_module'    => 'Complaints',
                'related_record_id' => Str::limit((string) $complaint->ticket_id, 100, ''),
                'action_url'        => $this->safeComplaintUrl('admin.company-complaints.show', '/admin/company-complaints/' . $complaint->id, $complaint->id),
                'target_audience'   => 'company_admin',
            ]);
        }

        return true;
    }

    /**
     * Assign complaint to Super Admin or support staff.
     */
    public function assignTicket(CompanyComplaint $complaint, ?int $superAdminId, string $assigneeName, $actor): void
    {
        $actorName = $actor?->name ?? 'Super Admin';
        $prevAssignee = $complaint->assigned_to_name ?? 'Unassigned';

        $complaint->update([
            'assigned_super_admin_id' => $superAdminId,
            'assigned_to_name'        => $assigneeName,
            'assigned_at'             => now(),
        ]);

        ComplaintActivity::log(
            $complaint->id,
            'Ticket Assigned',
            $actorName,
            'super_admin',
            $actor?->id,
            $prevAssignee,
            $assigneeName,
            "Ticket #{$complaint->ticket_id} assigned to {$assigneeName}."
        );

        SuperAdminActivityLog::record(
            'complaint_assigned',
            $complaint->company_id,
            "Assigned ticket #{$complaint->ticket_id} to {$assigneeName}",
            ['ticket_id' => $complaint->ticket_id, 'assigned_to' => $assigneeName]
        );
    }

    /**
     * Safely store file attachments (no executable files allowed).
     */
    protected function storeAttachment(CompanyComplaint $complaint, ?int $conversationId, UploadedFile $file, string $uploadedByType): ComplaintAttachment
    {
        $extension = strtolower($file->getClientOriginalExtension() ?: ($file->guessExtension() ?: 'bin'));

        if (in_array($extension, ['php', 'exe', 'sh', 'bat', 'cmd', 'js', 'vbs', 'phtml', 'phar', 'cgi', 'pl'], true)) {
            throw new \InvalidArgumentException("Security Alert: Executable file upload disallowed.");
        }

        // Read uploaded file metadata before move() removes the temporary upload path.
        $originalName = Str::limit($file->getClientOriginalName() ?: ('attachment.' . $extension), 255, '');
        $originalSize = (int) ($file->getSize() ?: 0);
        $mimeType = Str::limit((string) ($file->getClientMimeType() ?: $extension), 100, '');

        $folder = 'admin/uploads/complaints/' . date('Y/m');
        $filename = time() . '_' . Str::random(8) . '.' . $extension;
        $filePath = $folder . '/' . $filename;
        $storedFile = null;
        $candidates = [public_path($folder), storage_path('app/private/' . $folder)];

        foreach ($candidates as $index => $destinationPath) {
            if (! is_dir($destinationPath)) {
                @mkdir($destinationPath, 0775, true);
            }
            if (! is_dir($destinationPath)) {
                continue;
            }
            try {
                $file->move($destinationPath, $filename);
                $storedFile = $destinationPath . DIRECTORY_SEPARATOR . $filename;
                break;
            } catch (\Throwable $e) {
                if ($index === count($candidates) - 1) {
                    throw $e;
                }
            }
        }

        if (! $storedFile) {
            throw new \RuntimeException('Unable to prepare complaint attachment directory.');
        }

        return ComplaintAttachment::create([
            'complaint_id'     => $complaint->id,
            'conversation_id'  => $conversationId,
            'original_name'    => $originalName,
            'file_path'        => $filePath,
            'file_size'        => (@is_file($storedFile) ? @filesize($storedFile) : false) ?: $originalSize,
            'mime_type'        => $mimeType,
            'uploaded_by_type' => $uploadedByType,
        ]);
    }

    /**
     * Resolve an uploaded complaint attachment from public/ or fallback private storage.
     */
    public function resolveAttachmentPath(string $relativePath): ?string
    {
        $clean = ltrim(str_replace('\\', '/', $relativePath), '/');
        if ($clean === '' || str_contains($clean, '..')) {
            return null;
        }
        foreach ([public_path($clean), storage_path('app/private/' . $clean)] as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }
        return null;
    }

    /** Record non-blocking central notifications so notification glitches never abort ticket actions. */
    private function notifySafely(array $payload): void
    {
        try {
            CentralNotification::createNotification($payload);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    private function safeComplaintUrl(string $routeName, string $fallbackPath, int $complaintId): string
    {
        $url = Route::has($routeName) ? route($routeName, $complaintId) : url($fallbackPath);
        return Str::limit($url, 255, '');
    }
}
