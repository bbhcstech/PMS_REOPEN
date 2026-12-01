@extends('admin.layout.app')

@section('content')
<div class="container-fluid px-4 py-4">
    @if($ticket->project)
        {{-- Standardized Project Header & 13-Tab Navigation --}}
        @include('admin.projects.partials.header', [
            'project' => $ticket->project,
            'activeTab' => 'tickets'
        ])
    @endif

    <!-- Top Header & Breadcrumbs -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                <span class="badge bg-dark-subtle text-dark border px-2 py-1">{{ $ticket->reference_code }}</span>
                <h3 class="fw-bold mb-0 text-dark">Ticket #{{ $ticket->id }}: {{ Str::limit($ticket->subject, 50) }}</h3>
                @if(strtolower((string)$ticket->status) == 'open')
                    <span class="badge bg-warning text-dark px-3 py-2 fs-6">Start</span>
                @elseif(strtolower((string)$ticket->status) == 'reopened')
                    <span class="badge bg-danger px-3 py-2 fs-6 animate-pulse"><i class="bx bx-redo me-1"></i> REOPENED</span>
                @elseif(strtolower((string)$ticket->status) == 'ready_for_verification')
                    <span class="badge bg-primary px-3 py-2 fs-6"><i class="bx bx-check-shield me-1"></i> Ready for Client Verification</span>
                @elseif(strtolower((string)$ticket->status) == 'resolved')
                    <span class="badge bg-success px-3 py-2 fs-6">Finished</span>
                @elseif(strtolower((string)$ticket->status) == 'closed')
                    <span class="badge bg-secondary px-3 py-2 fs-6">Closed</span>
                @else
                    <span class="badge bg-info px-3 py-2 fs-6">{{ \App\Models\Ticket::statusLabel($ticket->status) }}</span>
                @endif

                @if($ticket->reopening_requested)
                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning px-3 py-2">
                        Reopening: {{ ucwords(str_replace('_', ' ', (string) ($ticket->reopen_status ?? 'pending_review'))) }}
                    </span>
                @endif

                @php
                    $priorityColors = ['low' => 'bg-secondary', 'medium' => 'bg-info', 'high' => 'bg-warning text-dark', 'critical' => 'bg-danger'];
                @endphp
                <span class="badge {{ $priorityColors[strtolower((string)$ticket->priority)] ?? 'bg-primary' }} px-3 py-2 fs-6">
                    <i class="bx bx-flag me-1"></i> {{ ucfirst($ticket->priority) }} Priority
                </span>
            </div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('tickets.index') }}" class="text-decoration-none">Tickets</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Ticket #{{ $ticket->id }}</li>
                </ol>
            </nav>
        </div>

        <div class="d-flex align-items-center gap-2">
            @if(\App\Support\TicketAccess::canManage($ticket))
            <a href="{{ route('tickets.edit', $ticket->id) }}" class="btn btn-outline-primary rounded-pill px-3 shadow-sm">
                <i class="bx bx-edit me-1"></i> Edit Ticket
            </a>
            @endif

            <!-- Log Time Modal Trigger -->
            @if($ticket->project_id && (\App\Support\TicketAccess::canManage($ticket) || (int) $ticket->agent_id === (int) auth()->id()))
            <button type="button" class="btn btn-primary rounded-pill px-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#logTimeModal">
                <i class="bx bx-time me-1"></i> Log Time (Timesheet)
            </button>
            @endif

            @if(\App\Support\TicketAccess::canManage($ticket))
                <!-- Reopen Ticket Modal Trigger -->
                <button type="button" class="btn btn-outline-danger rounded-pill px-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#reopenTicketModal">
                    <i class="bx bx-redo me-1"></i> Reopen Ticket
                </button>
            @endif

            <a href="{{ route('tickets.index') }}" class="btn btn-outline-secondary rounded-pill px-3">
                <i class="bx bx-arrow-back me-1"></i> Back
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-3 shadow-sm mb-4" role="alert">
            <i class="bx bx-check-circle me-2 fs-5 align-middle"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show rounded-3 shadow-sm mb-4" role="alert">
            <i class="bx bx-error-circle me-2 fs-5 align-middle"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show rounded-3 shadow-sm mb-4" role="alert">
            <i class="bx bx-error-circle me-2 fs-5 align-middle"></i> {{ $errors->first() }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="row g-4">
        <!-- Left Main Panel -->
        <div class="col-lg-8">
            <!-- Ticket Detail Card -->
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-header bg-white border-bottom py-3 d-flex align-items-center justify-content-between">
                    <h5 class="fw-bold mb-0 text-dark"><i class="bx bx-file-find text-primary me-2"></i> Issue & Problem Details</h5>
                    <small class="text-muted">Raised {{ $ticket->created_at->format('d M Y, h:i A') }} ({{ $ticket->created_at->diffForHumans() }})</small>
                </div>
                <div class="card-body p-4">
                    <h4 class="fw-bold text-dark mb-2">{{ $ticket->subject }}</h4>
                    
                    <!-- Affected Module & Target Deadline bar -->
                    <div class="d-flex flex-wrap align-items-center gap-3 mb-4 p-3 bg-light rounded-3 border">
                        <div>
                            <span class="text-muted small d-block">Affected Project Part / Module:</span>
                            <span class="fw-bold text-dark"><i class="bx bx-layer text-primary me-1"></i> {{ $ticket->affected_module ?? 'General Application Feature' }}</span>
                        </div>
                        <div class="vr d-none d-sm-block"></div>
                        <div>
                            <span class="text-muted small d-block">Target Resolution Deadline:</span>
                            @if($ticket->deadline)
                                @php
                                    $isOverdue = \Carbon\Carbon::parse($ticket->deadline)->isPast() && !in_array(strtolower((string)$ticket->status), ['resolved', 'closed']);
                                @endphp
                                <span class="fw-bold {{ $isOverdue ? 'text-danger' : 'text-dark' }}">
                                    <i class="bx bx-calendar-event me-1"></i> {{ \Carbon\Carbon::parse($ticket->deadline)->format('d M Y') }}
                                    @if($isOverdue)
                                        <span class="badge bg-danger text-white ms-1">OVERDUE</span>
                                    @endif
                                </span>
                            @else
                                <span class="text-muted italic">No Deadline Specified</span>
                            @endif
                        </div>
                    </div>

                    <div class="p-3 bg-white rounded-3 mb-4 border text-secondary" style="white-space: pre-line; line-height: 1.6;">
                        {{ $ticket->description }}
                    </div>

                    @if($ticket->affected_url || $ticket->category)
                        <div class="d-flex flex-wrap gap-3 mb-3 small text-muted">
                            @if($ticket->category)
                                <span><strong>Category:</strong> {{ ucfirst($ticket->category) }}</span>
                            @endif
                            @if($ticket->affected_url)
                                <span><strong>Affected URL:</strong> <a href="{{ $ticket->affected_url }}" target="_blank" rel="noopener noreferrer">{{ $ticket->affected_url }}</a></span>
                            @endif
                        </div>
                    @endif

                    @if($ticket->attachment)
                        <div class="p-3 bg-white border rounded-3 d-flex align-items-center justify-content-between">
                            <div class="d-flex align-items-center gap-3">
                                <div class="p-2 bg-primary-subtle text-primary rounded-3">
                                    <i class="bx bx-file-blank fs-2"></i>
                                </div>
                                <div>
                                    <div class="fw-bold text-dark">{{ basename($ticket->attachment) }}</div>
                                    <small class="text-muted">Error Log / Bug Sheet Attachment for Developer</small>
                                </div>
                            </div>
                            <a href="{{ route('tickets.attachment', $ticket->id) }}" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                <i class="bx bx-download me-1"></i> Download File
                            </a>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Linked Development Tasks Card -->
            @if($ticket->project_id)
                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-header bg-white border-bottom py-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
                        <h5 class="fw-bold mb-0 text-dark"><i class="bx bx-task text-primary me-2"></i> Linked Development Tasks ({{ $ticket->tasks->count() }})</h5>
                        @if(\App\Support\TicketAccess::canManage($ticket))
                            <div class="d-flex gap-2">
                                <a href="{{ route('project-members.create', $ticket->project_id) }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                                    <i class="bx bx-user-plus me-1"></i> Add Member
                                </a>
                                <a href="{{ route('tasks.create', ['project_id' => $ticket->project_id, 'ticket_id' => $ticket->id]) }}" class="btn btn-sm btn-primary rounded-pill px-3">
                                    <i class="bx bx-plus me-1"></i> Add Task for Ticket
                                </a>
                            </div>
                        @endif
                    </div>
                    <div class="card-body p-4">
                        @forelse($ticket->tasks as $linkedTask)
                            <div class="d-flex align-items-center justify-content-between p-3 border rounded-3 mb-2">
                                <div>
                                    <a href="{{ route('tasks.show', $linkedTask->id) }}" class="fw-bold text-dark text-decoration-none">{{ $linkedTask->heading }}</a>
                                    <div class="small text-muted">
                                        Assignees: {{ $linkedTask->users->pluck('name')->implode(', ') ?: 'Unassigned' }}
                                        @if($linkedTask->due_date)
                                            &bull; Due {{ \Carbon\Carbon::parse($linkedTask->due_date)->format('d M Y') }}
                                        @endif
                                    </div>
                                </div>
                                <span class="badge bg-{{ $linkedTask->status === 'completed' ? 'success' : 'info' }} text-uppercase">{{ str_replace('_', ' ', $linkedTask->status) }}</span>
                            </div>
                        @empty
                            <p class="text-muted mb-0">No development tasks linked to this ticket yet.</p>
                        @endforelse
                    </div>
                </div>
            @endif

            <!-- Time Logged / Timesheet Summary Card -->
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-header bg-white border-bottom py-3 d-flex align-items-center justify-content-between">
                    <h5 class="fw-bold mb-0 text-dark"><i class="bx bx-time-five text-info me-2"></i> Timesheet & Logged Hours</h5>
                    <button type="button" class="btn btn-sm btn-primary rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#logTimeModal">
                        + Log Hours
                    </button>
                </div>
                <div class="card-body p-4">
                    @forelse($timeLogs as $log)
                        <div class="d-flex align-items-center justify-content-between p-3 border-bottom last-border-0">
                            <div>
                                <div class="fw-semibold text-dark">{{ $log->employee?->name ?? 'Developer' }}</div>
                                <small class="text-muted">{{ $log->memo }}</small>
                            </div>
                            <div class="text-end">
                                <span class="badge bg-primary-subtle text-primary fw-bold fs-6 px-3 py-1">{{ $log->total_hours }} hrs</span>
                                <div class="text-muted small mt-1">{{ \Carbon\Carbon::parse($log->start_date)->format('d M Y') }}</div>
                            </div>
                        </div>
                    @empty
                        <div class="text-center text-muted py-3">
                            <i class="bx bx-info-circle fs-3 d-block mb-1 opacity-50"></i>
                            No hours logged on this ticket yet. Click "+ Log Hours" to add developer working time to timesheets.
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- Conversation & Replies Timeline -->
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-header bg-white border-bottom py-3">
                    <h5 class="fw-bold mb-0 text-dark"><i class="bx bx-conversation text-success me-2"></i> Conversation & Updates</h5>
                </div>
                <div class="card-body p-4">
                    @forelse($replies as $reply)
                        <div class="d-flex gap-3 mb-4 pb-3 border-bottom">
                            <div class="flex-shrink-0">
                                <div class="avatar bg-primary text-white rounded-circle d-flex align-items-center justify-content-center fw-bold" style="width: 42px; height: 42px;">
                                    {{ strtoupper(substr($reply->user->name ?? 'U', 0, 2)) }}
                                </div>
                            </div>
                            <div class="flex-grow-1">
                                <div class="d-flex align-items-center justify-content-between mb-1">
                                    <h6 class="fw-bold mb-0 text-dark">
                                        {{ $reply->user->name ?? 'User' }}
                                        <span class="badge bg-light text-secondary ms-2 small">{{ ucfirst($reply->user->role ?? 'user') }}</span>
                                        @if($reply->is_internal)
                                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning ms-1 small">Internal Note</span>
                                        @endif
                                    </h6>
                                    <small class="text-muted">{{ $reply->created_at->diffForHumans() }}</small>
                                </div>
                                <p class="text-secondary mb-2" style="white-space: pre-line;">{{ $reply->message }}</p>
                                @if($reply->attachment)
                                    <a href="{{ route('tickets.attachment', ['id' => $ticket->id, 'reply_id' => $reply->id]) }}" class="btn btn-sm btn-light border rounded-pill">
                                        <i class="bx bx-paperclip me-1 text-primary"></i> {{ basename($reply->attachment) }}
                                    </a>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="text-muted text-center py-3">No conversation updates yet.</p>
                    @endforelse

                    <!-- Add Reply Form -->
                    <form action="{{ route('tickets.reply', $ticket->id) }}" method="POST" enctype="multipart/form-data" class="mt-4">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label fw-semibold text-dark">Add Update / Comment</label>
                            <textarea name="message" class="form-control rounded-3" rows="3" placeholder="Type status update, developer notes, or client response..." required></textarea>
                        </div>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" value="1" id="replyIsInternal" name="is_internal">
                            <label class="form-check-label small text-muted" for="replyIsInternal">
                                Mark as internal team note (hidden from Client Portal)
                            </label>
                        </div>
                        <div class="d-flex align-items-center justify-content-between gap-3">
                            <input type="file" name="attachment" class="form-control form-control-sm w-auto" />
                            <button type="submit" class="btn btn-primary rounded-pill px-4">
                                <i class="bx bx-send me-1"></i> Post Update
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Right Side Panel (Client, Project, Agent Details & Admin Controls) -->
        <div class="col-lg-4">
            <!-- Client & Project Details Card -->
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-header bg-white border-bottom py-3">
                    <h5 class="fw-bold mb-0 text-dark"><i class="bx bx-briefcase text-primary me-2"></i> Client & Project Info</h5>
                </div>
                <div class="card-body p-4">
                    <!-- Project Info -->
                    <div class="mb-4">
                        <label class="text-muted small text-uppercase fw-bold d-block mb-1">Delivered Product / Project</label>
                        @if($ticket->project)
                            <div class="fw-bold text-dark fs-5">{{ $ticket->project->name }}</div>
                            <div class="small text-muted mb-2">Category: {{ $ticket->project->category?->name ?? 'Product' }}</div>
                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                                Status: {{ ucfirst($ticket->project->status ?? 'Active') }}
                            </span>
                        @else
                            <div class="text-muted italic">No specific project linked</div>
                        @endif
                    </div>

                    <hr />

                    <!-- Client Info -->
                    <div>
                        <label class="text-muted small text-uppercase fw-bold d-block mb-1">Client / Requester Details</label>
                        <div class="d-flex align-items-center gap-3 mt-2">
                            <div class="avatar bg-info text-white rounded-circle d-flex align-items-center justify-content-center fw-bold" style="width: 40px; height: 40px;">
                                {{ strtoupper(substr($ticket->requester_name ?? 'C', 0, 2)) }}
                            </div>
                            <div>
                                <div class="fw-bold text-dark">{{ $ticket->requester_name ?? 'Client' }}</div>
                                <div class="small text-muted">{{ $ticket->requester?->email ?? 'Client Account' }}</div>
                                <div class="small text-primary"><i class="bx bx-user me-1"></i> {{ ucfirst($ticket->requester_type ?? 'Client') }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Admin / HR Project Reopening Governance -->
            @if(\App\Support\TicketAccess::isAdminOrHr() && $ticket->reopening_requested)
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-header bg-white border-bottom py-3 d-flex align-items-center justify-content-between">
                    <h5 class="fw-bold mb-0 text-dark"><i class="bx bx-shield-quarter text-warning me-2"></i> Reopening Approval</h5>
                    <span class="badge bg-warning-subtle text-warning-emphasis border">{{ ucwords(str_replace('_', ' ', (string) ($ticket->reopen_status ?? 'pending_review'))) }}</span>
                </div>
                <div class="card-body p-4">
                    @if($ticket->reviewer)
                        <div class="small text-muted mb-2">
                            Reviewed by <strong>{{ $ticket->reviewer->name }}</strong>
                            @if($ticket->reopen_reviewed_at) on {{ $ticket->reopen_reviewed_at->format('d M Y, h:i A') }} @endif
                        </div>
                    @endif
                    @if($ticket->reopen_review_note)
                        <div class="p-2 bg-light rounded-3 small mb-3 border">{{ $ticket->reopen_review_note }}</div>
                    @endif

                    @if(in_array($ticket->reopen_status, ['pending_review', 'more_info_requested'], true))
                        <form method="POST" action="{{ route('tickets.reopen-review', $ticket->id) }}" class="mb-3">
                            @csrf
                            <input type="hidden" name="decision" value="approve">
                            <div class="mb-2">
                                <label class="form-label small fw-semibold">Approval / Forwarding Note (Optional)</label>
                                <textarea name="note" class="form-control form-control-sm" rows="2" placeholder="Optional note for PM / team..."></textarea>
                            </div>
                            <button type="submit" class="btn btn-success w-100 rounded-3 fw-semibold">
                                <i class="bx bx-check-circle me-1"></i> Approve &amp; Reopen Project
                            </button>
                        </form>

                        <form method="POST" action="{{ route('tickets.reopen-review', $ticket->id) }}" class="mb-3">
                            @csrf
                            <div class="mb-2">
                                <label class="form-label small fw-semibold">Feedback / Reason (Required for Request Info or Reject)</label>
                                <textarea name="note" class="form-control form-control-sm" rows="2" required placeholder="Explain what info is needed or why rejected..."></textarea>
                            </div>
                            <div class="d-flex gap-2">
                                <button type="submit" name="decision" value="request_info" class="btn btn-outline-warning btn-sm flex-fill">Request Info</button>
                                <button type="submit" name="decision" value="reject" class="btn btn-outline-danger btn-sm flex-fill">Reject Request</button>
                            </div>
                        </form>
                    @endif
                </div>
            </div>
            @endif

            <!-- PM Assignment / Reassignment Card (Admin & HR) -->
            @if(\App\Support\TicketAccess::isAdminOrHr() && $ticket->project)
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-header bg-white border-bottom py-3">
                    <h5 class="fw-bold mb-0 text-dark"><i class="bx bx-user-pin text-primary me-2"></i> Project Manager Handover</h5>
                </div>
                <div class="card-body p-4">
                    @if($pmNeedsReassignment)
                        <div class="alert alert-warning small rounded-3">
                            <strong>PM Reassignment Required:</strong>
                            @if($ticket->project->projectManager)
                                Previous PM <strong>{{ $ticket->project->projectManager->name }}</strong> is inactive/resigned. Assign an active Project Manager to proceed.
                            @else
                                No active Project Manager is assigned to this project.
                            @endif
                        </div>
                    @elseif($ticket->forwardedPm)
                        <div class="small text-muted mb-3">
                            Active PM: <strong class="text-dark">{{ $ticket->forwardedPm->name }}</strong>
                            @if($ticket->forwarded_to_pm_at)
                                <br>Forwarded {{ $ticket->forwarded_to_pm_at->diffForHumans() }}
                            @endif
                        </div>
                    @endif

                    <form method="POST" action="{{ route('tickets.reassign-pm', $ticket->id) }}">
                        @csrf
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Assign Active Project Manager</label>
                            <select name="project_manager_id" class="form-select form-select-sm" required>
                                <option value="">-- Select Active Staff --</option>
                                @foreach($eligibleManagers as $mgr)
                                    <option value="{{ $mgr->id }}" @selected((int) ($ticket->forwarded_to_pm_id ?: $ticket->project?->project_manager_id) === (int) $mgr->id)>
                                        {{ $mgr->name }} ({{ ucfirst($mgr->role) }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-2">
                            <input type="text" name="reason" class="form-control form-control-sm" placeholder="Reason for assignment / handover">
                        </div>
                        <button type="submit" class="btn btn-outline-primary btn-sm w-100 rounded-3 fw-semibold">
                            <i class="bx bx-transfer me-1"></i> Assign Active PM &amp; Forward
                        </button>
                    </form>
                </div>
            </div>
            @endif

            <!-- Ready for Client Verification Card -->
            @if(\App\Support\TicketAccess::canManage($ticket) && in_array($ticket->status, ['open', 'in_progress', 'reopened', 'pending', 'resolved'], true))
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-header bg-white border-bottom py-3">
                    <h5 class="fw-bold mb-0 text-dark"><i class="bx bx-check-shield text-success me-2"></i> Client Verification</h5>
                </div>
                <div class="card-body p-4">
                    <form method="POST" action="{{ route('tickets.ready-verification', $ticket->id) }}">
                        @csrf
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Verification Summary for Client (Optional)</label>
                            <textarea name="summary" class="form-control form-control-sm" rows="2" placeholder="Describe what was fixed and what the client should verify..."></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm w-100 rounded-3 fw-semibold">
                            <i class="bx bx-check-double me-1"></i> Mark Ready for Client Verification
                        </button>
                    </form>
                </div>
            </div>
            @endif

            <!-- Assigned Employee & Ticket Management Card -->
            @if(\App\Support\TicketAccess::canManage($ticket))
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-header bg-white border-bottom py-3">
                    <h5 class="fw-bold mb-0 text-dark"><i class="bx bx-user-check text-success me-2"></i> Assigned Employee</h5>
                </div>
                <div class="card-body p-4">
                    <form method="POST" action="{{ route('tickets.updateDetails', $ticket->id) }}">
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Assigned Employee / Agent</label>
                            <select name="agent_id" class="form-select rounded-3">
                                <option value="">-- Select Employee --</option>
                                @foreach($agents as $agent)
                                    <option value="{{ $agent->id }}" {{ $ticket->agent_id == $agent->id ? 'selected' : '' }}>
                                        {{ $agent->name }} ({{ $agent->email }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Ticket Group</label>
                            <select name="group_id" class="form-select rounded-3">
                                <option value="">-- Select Group --</option>
                                @foreach($groups as $group)
                                    <option value="{{ $group->id }}" {{ $ticket->group_id == $group->id ? 'selected' : '' }}>
                                        {{ $group->group_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Priority</label>
                            <select name="priority" class="form-select rounded-3">
                                @foreach(['low', 'medium', 'high', 'critical'] as $p)
                                    <option value="{{ $p }}" {{ strtolower($ticket->priority) == $p ? 'selected' : '' }}>
                                        {{ ucfirst($p) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-semibold">Status</label>
                            <select name="status" class="form-select rounded-3">
                                @foreach(array_keys(\App\Models\Ticket::STATUSES) as $st)
                                    <option value="{{ $st }}" {{ strtolower($ticket->status) == $st ? 'selected' : '' }}>
                                        {{ \App\Models\Ticket::statusLabel($st) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 rounded-3 py-2 fw-semibold">
                            <i class="bx bx-save me-1"></i> Update Ticket Details
                        </button>
                    </form>
                </div>
            </div>
            @elseif((int) $ticket->agent_id === (int) auth()->id() && (auth()->user()?->hasModulePermission('tickets', 'edit') ?? false))
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-header"><h5 class="mb-0">Work progress</h5></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('tickets.change-status') }}">
                        @csrf
                        <input type="hidden" name="ticketId" value="{{ $ticket->id }}">
                        <label class="form-label" for="ticket-progress">Status</label>
                        <select id="ticket-progress" name="status" class="form-select mb-3">
                            @foreach(\App\Models\Ticket::STATUSES as $value => $label)
                            <option value="{{ $value }}" @selected($ticket->status === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <button class="btn btn-primary" type="submit">Update progress</button>
                    </form>
                </div>
            </div>
            @endif
        </div>
    </div>
</div>

<!-- Modal 1: Log Time Modal -->
<div class="modal fade" id="logTimeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <form action="{{ route('tickets.logTime', $ticket->id) }}" method="POST">
                @csrf
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold"><i class="bx bx-time text-primary me-2"></i> Log Hours on Ticket Timesheet</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Date</label>
                        <input type="date" name="start_date" class="form-control rounded-3" value="{{ now()->toDateString() }}" required />
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Hours Worked</label>
                        <input type="number" step="0.25" min="0.25" max="24" name="hours" class="form-control rounded-3" placeholder="e.g. 2.5" required />
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Work Summary / Memo</label>
                        <textarea name="memo" class="form-control rounded-3" rows="3" placeholder="Describe work done to resolve ticket..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-light rounded-pill" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4">Log to Timesheet</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal 2: Reopen Ticket Modal -->
<div class="modal fade" id="reopenTicketModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <form action="{{ route('tickets.reopen', $ticket->id) }}" method="POST">
                @csrf
                <div class="modal-header border-bottom bg-danger-subtle">
                    <h5 class="modal-title fw-bold text-danger"><i class="bx bx-redo me-2"></i> Reopen Ticket #{{ $ticket->id }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <p class="text-secondary mb-3">Reopening this ticket will mark the status as <strong>REOPENED</strong> and send an instant notification to the assigned developer <strong>({{ $ticket->agent?->name ?? 'Assigned Employee' }})</strong> on their notification menu and Personal Dashboard.</p>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Reason / Client Feedback Statement</label>
                        <textarea name="reason" class="form-control rounded-3" rows="3" placeholder="Enter reason for reopening (e.g. Client reported issue still occurs on checkout page)..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-light rounded-pill" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger rounded-pill px-4">Reopen & Notify Developer</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
