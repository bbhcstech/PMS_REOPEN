<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\{Client, Project, ProjectFile, Reply, Ticket, TicketActivity, User};
use App\Services\{PasswordManagementService, ProjectReopeningService, SystemNotificationService};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Hash, Storage};
use Illuminate\Validation\Rule;

class ClientPortalController extends Controller
{
    public function __construct(private ProjectReopeningService $reopeningService)
    {
    }

    private function clientContext(Request $request): array
    {
        $user = auth()->user();
        $client = $request->attributes->get('client_profile') ?? $user->clientProfile();
        abort_unless($user && $client && $user->company_id, 403);

        return [$user, $client, (int) $user->company_id];
    }

    private function clientProjectsQuery(Client $client, int $companyId)
    {
        return Project::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->where('company_id', $companyId)
            ->where('client_id', $client->id);
    }

    private function clientTicketsQuery(Client $client, User $user, int $companyId)
    {
        return Ticket::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where(function ($q) use ($client, $user) {
                $q->where('client_id', $client->id)
                    ->orWhere(fn ($legacy) => $legacy->whereNull('client_id')->where('requester_id', $user->id));
            });
    }

    private function authorizeClientProject(Project $project, Client $client, int $companyId): void
    {
        abort_unless(
            ! $project->trashed()
            && (int) $project->company_id === $companyId
            && (int) $project->client_id === (int) $client->id,
            403,
            'Unauthorized access to project.'
        );
    }

    private function authorizeClientTicket(Ticket $ticket, Client $client, User $user, int $companyId): void
    {
        $owns = (int) $ticket->company_id === $companyId
            && ((int) $ticket->client_id === (int) $client->id
                || ($ticket->client_id === null && (int) $ticket->requester_id === (int) $user->id));

        abort_unless($owns, 403, 'Unauthorized access to support ticket.');
    }

    public function dashboard(Request $request)
    {
        [$user, $client, $companyId] = $this->clientContext($request);

        $allProjects = $this->clientProjectsQuery($client, $companyId)->with('projectManager')->get();
        $allTickets = $this->clientTicketsQuery($client, $user, $companyId)->with('project')->get();

        $stats = [
            'total_projects' => $allProjects->count(),
            'active_projects' => $allProjects->filter(fn ($p) => in_array(strtolower((string) $p->status), ['not started', 'in progress', 'pending', 'on hold', 'delayed'], true))->count(),
            'completed_projects' => $allProjects->filter(fn ($p) => strtolower((string) $p->status) === 'completed')->count(),
            'reopened_projects' => $allProjects->filter(fn ($p) => strtolower((string) $p->status) === 'reopened')->count(),
            'open_tickets' => $allTickets->filter(fn ($t) => ! in_array(strtolower((string) $t->status), ['closed', 'resolved'], true))->count(),
            'resolved_tickets' => $allTickets->filter(fn ($t) => in_array(strtolower((string) $t->status), ['closed', 'resolved'], true))->count(),
        ];

        $ticketIds = $allTickets->pluck('id')->all();
        $projectIds = $allProjects->pluck('id')->all();

        $recentTicketActivity = $ticketIds
            ? TicketActivity::with('ticket')
                ->whereIn('ticket_id', $ticketIds)
                ->where(fn ($q) => $q->where('is_client_visible', true)->orWhereNull('is_client_visible'))
                ->latest('id')
                ->take(8)
                ->get()
            : collect();

        $recentProjectUpdates = $projectIds
            ? \App\Models\ProjectUpdate::with('project')
                ->whereIn('project_id', $projectIds)
                ->latest('id')
                ->take(6)
                ->get()
            : collect();

        $recentProjects = $allProjects->sortByDesc('updated_at')->take(5);
        $recentTickets = $allTickets->sortByDesc('updated_at')->take(5);
        $unreadNotificationsCount = $user->unreadNotifications()->count();

        return view('client.dashboard', compact(
            'client',
            'stats',
            'recentTicketActivity',
            'recentProjectUpdates',
            'recentProjects',
            'recentTickets',
            'unreadNotificationsCount'
        ));
    }

    public function projects(Request $request)
    {
        [$user, $client, $companyId] = $this->clientContext($request);

        $query = $this->clientProjectsQuery($client, $companyId)
            ->with(['projectManager.employeeDetail'])
            ->withCount(['tickets' => fn ($q) => $q->where('company_id', $companyId)]);

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")
                ->orWhere('project_code', 'like', "%{$search}%"));
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->whereRaw('LOWER(status) = ?', [strtolower((string) $request->status)]);
        }

        $projects = $query->latest('updated_at')->paginate(10)->appends($request->query());

        return view('client.projects.index', compact('client', 'projects'));
    }

    public function showProject(Request $request, Project $project)
    {
        [$user, $client, $companyId] = $this->clientContext($request);
        $this->authorizeClientProject($project, $client, $companyId);

        $project->load([
            'projectManager.employeeDetail',
            'milestones' => fn ($q) => $q->whereIn(\Illuminate\Support\Facades\DB::raw('LOWER(status)'), ['completed', 'complete'])->latest('id'),
            'files' => fn ($q) => $q->latest('id'),
            'reopenings' => fn ($q) => $q->with('ticket')->latest('id'),
            'updates' => fn ($q) => $q->latest('id')->take(8),
        ]);

        $activePm = $project->resolvedActiveProjectManager();
        $relatedTickets = $this->clientTicketsQuery($client, $user, $companyId)
            ->where('project_id', $project->id)
            ->latest('updated_at')
            ->get();

        return view('client.projects.show', compact('client', 'project', 'activePm', 'relatedTickets'));
    }

    public function downloadProjectFile(Request $request, Project $project, ProjectFile $file)
    {
        [$user, $client, $companyId] = $this->clientContext($request);
        $this->authorizeClientProject($project, $client, $companyId);
        abort_unless((int) $file->project_id === (int) $project->id, 404);

        $path = (string) $file->file_path;
        if (Storage::disk('local')->exists($path)) {
            return Storage::disk('local')->download($path, $file->filename ?: basename($path));
        }

        $publicFullPath = public_path($path);
        abort_unless(file_exists($publicFullPath) && is_file($publicFullPath), 404);

        return response()->download($publicFullPath, $file->filename ?: basename($publicFullPath));
    }

    public function tickets(Request $request)
    {
        [$user, $client, $companyId] = $this->clientContext($request);

        $projects = $this->clientProjectsQuery($client, $companyId)->orderBy('name')->get();
        $query = $this->clientTicketsQuery($client, $user, $companyId)->with(['project']);

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(fn ($q) => $q->where('subject', 'like', "%{$search}%")
                ->orWhere('ticket_code', 'like', "%{$search}%")
                ->orWhere('id', $search));
        }

        if ($request->filled('project_id')) {
            $query->where('project_id', (int) $request->project_id);
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->whereRaw('LOWER(status) = ?', [strtolower((string) $request->status)]);
        }

        $tickets = $query->latest('updated_at')->paginate(12)->appends($request->query());

        return view('client.tickets.index', compact('client', 'projects', 'tickets'));
    }

    public function createTicket(Request $request)
    {
        [$user, $client, $companyId] = $this->clientContext($request);

        $projects = $this->clientProjectsQuery($client, $companyId)
            ->orderBy('name')
            ->get();

        $selectedProjectId = $request->integer('project_id') ?: null;

        return view('client.tickets.create', compact('client', 'projects', 'selectedProjectId'));
    }

    public function storeTicket(Request $request)
    {
        [$user, $client, $companyId] = $this->clientContext($request);

        $data = $request->validate([
            'project_id' => ['required', 'integer'],
            'subject' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:100'],
            'priority' => ['required', 'in:low,medium,high,critical'],
            'description' => ['required', 'string', 'max:10000'],
            'affected_url' => ['nullable', 'url', 'max:500'],
            'reopening_requested' => ['nullable', 'boolean'],
            'attachment' => ['nullable', 'file', 'mimes:jpeg,png,jpg,gif,webp,pdf,docx,xlsx,xls,csv,txt,zip', 'max:10240'],
        ]);

        $project = $this->clientProjectsQuery($client, $companyId)
            ->whereKey((int) $data['project_id'])
            ->first();

        abort_unless($project, 403, 'Selected project is not authorized under your client account.');

        $ticket = $this->reopeningService->submitClientTicket(
            $user,
            $client,
            $project,
            $data,
            $request->file('attachment')
        );

        return redirect()
            ->route('client.tickets.show', $ticket->id)
            ->with('success', "Support ticket {$ticket->reference_code} submitted successfully. Our review team has been notified.");
    }

    public function showTicket(Request $request, Ticket $ticket)
    {
        [$user, $client, $companyId] = $this->clientContext($request);
        $this->authorizeClientTicket($ticket, $client, $user, $companyId);

        $ticket->load([
            'project.projectManager.employeeDetail',
            'reopeningRecord',
        ]);

        $activities = TicketActivity::with('user')
            ->where('ticket_id', $ticket->id)
            ->where(fn ($q) => $q->where('is_client_visible', true)->orWhereNull('is_client_visible'))
            ->latest('id')
            ->get();

        $replies = Reply::with('user')
            ->where('ticket_id', $ticket->id)
            ->where(fn ($q) => $q->where('is_internal', false)->orWhereNull('is_internal'))
            ->latest('id')
            ->get();

        return view('client.tickets.show', compact('client', 'ticket', 'activities', 'replies'));
    }

    public function replyTicket(Request $request, Ticket $ticket)
    {
        [$user, $client, $companyId] = $this->clientContext($request);
        $this->authorizeClientTicket($ticket, $client, $user, $companyId);

        $data = $request->validate([
            'message' => ['required', 'string', 'max:5000'],
            'attachment' => ['nullable', 'file', 'mimes:jpeg,png,jpg,gif,webp,pdf,docx,xlsx,xls,csv,txt,zip', 'max:5120'],
        ]);

        $attachmentPath = $request->hasFile('attachment')
            ? $this->reopeningService->storeTicketAttachment($request->file('attachment'), $companyId, 'client-ticket-replies')
            : null;

        DB::connection('tenant')->transaction(function () use ($ticket, $user, $data, $attachmentPath) {
            Reply::create([
                'ticket_id' => $ticket->id,
                'user_id' => $user->id,
                'message' => $data['message'],
                'attachment' => $attachmentPath,
                'is_internal' => false,
            ]);

            if ($ticket->reopen_status === 'more_info_requested') {
                $ticket->forceFill([
                    'reopen_status' => 'pending_review',
                    'status' => 'open',
                ])->save();
            }

            $this->reopeningService->logActivity(
                $ticket,
                $user->id,
                'Client Provided Update',
                'Client added a reply: ' . \Illuminate\Support\Str::limit($data['message'], 120),
                true
            );
        });

        $recipients = SystemNotificationService::adminsAndHr($companyId);
        if ($ticket->forwarded_to_pm_id || $ticket->agent_id) {
            $pm = User::withoutGlobalScopes()->where('company_id', $companyId)->find($ticket->forwarded_to_pm_id ?: $ticket->agent_id);
            if ($pm) {
                $recipients = $recipients->push($pm)->unique('id');
            }
        }
        SystemNotificationService::notifyUser(
            $recipients,
            'Client Reply on ' . $ticket->reference_code,
            $client->name . ' replied to ticket ' . $ticket->reference_code . '.',
            route('tickets.show', $ticket->id),
            ['ticket_id' => $ticket->id, 'project_id' => $ticket->project_id, 'type' => 'client_ticket_reply']
        );

        return back()->with('success', 'Your message has been added to the ticket.');
    }

    public function confirmTicket(Request $request, Ticket $ticket)
    {
        [$user, $client] = $this->clientContext($request);
        $data = $request->validate([
            'feedback' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->reopeningService->handleClientResolution($ticket, $user, $client, true, $data['feedback'] ?? null);

        return back()->with('success', 'Thank you! Resolution confirmed and ticket closed.');
    }

    public function disputeTicket(Request $request, Ticket $ticket)
    {
        [$user, $client] = $this->clientContext($request);
        $data = $request->validate([
            'feedback' => ['required', 'string', 'max:2000'],
        ]);

        $this->reopeningService->handleClientResolution($ticket, $user, $client, false, $data['feedback']);

        return back()->with('success', 'Issue reported as unresolved. The Project Manager has been notified.');
    }

    public function downloadAttachment(Request $request, Ticket $ticket)
    {
        [$user, $client, $companyId] = $this->clientContext($request);
        $this->authorizeClientTicket($ticket, $client, $user, $companyId);

        $path = $request->filled('reply_id')
            ? (string) (Reply::where('ticket_id', $ticket->id)
                ->where(fn ($q) => $q->where('is_internal', false)->orWhereNull('is_internal'))
                ->findOrFail($request->integer('reply_id'))
                ->attachment)
            : (string) $ticket->attachment;

        abort_unless($path !== '', 404);

        if (Storage::disk('local')->exists($path)) {
            return Storage::disk('local')->download($path, basename($path), ['Cache-Control' => 'private, no-store']);
        }

        $publicPath = public_path($path);
        abort_unless(file_exists($publicPath) && is_file($publicPath), 404);

        return response()->file($publicPath, ['Cache-Control' => 'private, no-store']);
    }

    public function notifications(Request $request)
    {
        [$user, $client] = $this->clientContext($request);

        $notifications = $user->notifications()->paginate(15);
        $unreadCount = $user->unreadNotifications()->count();

        return view('client.notifications.index', compact('client', 'notifications', 'unreadCount'));
    }

    public function markNotificationRead(Request $request, string $id)
    {
        [$user] = $this->clientContext($request);
        $notification = $user->notifications()->find($id);
        if ($notification) {
            $notification->markAsRead();
        }

        return back()->with('success', 'Notification marked as read.');
    }

    public function markAllNotificationsRead(Request $request)
    {
        [$user] = $this->clientContext($request);
        $user->unreadNotifications->markAsRead();

        return back()->with('success', 'All notifications marked as read.');
    }

    public function editProfile(Request $request)
    {
        [$user, $client] = $this->clientContext($request);

        return view('client.profile.edit', compact('user', 'client'));
    }

    public function updateProfile(Request $request)
    {
        [$user, $client, $companyId] = $this->clientContext($request);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('tenant.users', 'email')->ignore($user->id),
                Rule::unique('tenant.clients', 'email')->ignore($client->id),
            ],
            'mobile' => ['nullable', 'string', 'max:40'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'company_address' => ['nullable', 'string', 'max:1000'],
            'website' => ['nullable', 'url', 'max:255'],
            'password' => ['nullable', 'string', 'confirmed'],
        ]);

        if (! empty($data['password'])) {
            PasswordManagementService::validateComplexity($data['password'], 'password');
        }

        DB::connection('tenant')->transaction(function () use ($user, $client, $data) {
            $userUpdate = [
                'name' => $data['name'],
                'email' => $data['email'],
                'mobile' => $data['mobile'] ?? $user->mobile,
            ];
            $clientUpdate = [
                'name' => $data['name'],
                'email' => $data['email'],
                'mobile' => $data['mobile'] ?? $client->mobile,
                'company_name' => $data['company_name'] ?? $client->company_name,
                'company_address' => $data['company_address'] ?? $client->company_address,
                'website' => $data['website'] ?? $client->website,
            ];

            if (! empty($data['password'])) {
                $hashed = Hash::make($data['password']);
                $userUpdate['password'] = $hashed;
                $clientUpdate['password'] = $hashed;
            }

            $user->forceFill($userUpdate)->save();
            $client->forceFill($clientUpdate)->save();
        });

        return back()->with('success', 'Your profile has been updated.');
    }
}
