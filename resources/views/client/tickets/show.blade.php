@extends('client.layout')

@section('content')
@php
    $steps = [
        ['label' => 'Ticket Submitted', 'done' => true],
        ['label' => 'Under Review', 'done' => !$ticket->reopening_requested || in_array($ticket->reopen_status, ['pending_review', 'more_info_requested', 'approved', 'rejected'], true)],
        ['label' => $ticket->reopen_status === 'rejected' ? 'Reopening Declined' : 'Reopening Approved', 'done' => in_array($ticket->reopen_status, ['approved', 'rejected'], true)],
        ['label' => 'Project Reopened', 'done' => $ticket->reopen_status === 'approved' && ($ticket->project && strtolower((string) $ticket->project->status) === 'reopened' || $ticket->reopeningRecord)],
        ['label' => 'Work In Progress', 'done' => in_array(strtolower((string) $ticket->status), ['in_progress', 'resolved', 'closed'], true) || ($ticket->reopen_status === 'approved' && $ticket->forwarded_to_pm_id)],
        ['label' => 'Ready for Verification', 'done' => in_array(strtolower((string) $ticket->status), ['resolved', 'closed'], true) || $ticket->client_resolution_status === 'awaiting_client'],
        ['label' => 'Resolved', 'done' => strtolower((string) $ticket->status) === 'closed' && $ticket->client_resolution_status === 'confirmed'],
    ];
    $awaitingVerification = $ticket->status === 'resolved' || $ticket->client_resolution_status === 'awaiting_client';
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <div class="d-flex align-items-center gap-2 mb-1">
            <h3 class="fw-bold mb-0 text-dark">{{ $ticket->reference_code }}: {{ $ticket->subject }}</h3>
            <span class="badge bg-label-info px-3 py-2">{{ \App\Models\Ticket::statusLabel($ticket->status) }}</span>
        </div>
        <small class="text-muted">Project: <strong>{{ $ticket->project?->name ?? 'N/A' }}</strong> · Raised {{ $ticket->created_at?->format('d M Y, h:i A') }}</small>
    </div>
    <a href="{{ route('client.tickets.index') }}" class="btn btn-outline-secondary rounded-pill px-4">Back to Tickets</a>
</div>

<!-- Client Progress Timeline -->
<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body">
        <div class="d-flex flex-wrap justify-content-between gap-2">
            @foreach($steps as $idx => $step)
                <div class="d-flex align-items-center gap-2">
                    <span class="badge rounded-circle p-2 {{ $step['done'] ? 'bg-success' : 'bg-label-secondary' }}">
                        <i class="bx {{ $step['done'] ? 'bx-check' : 'bx-time-five' }}"></i>
                    </span>
                    <span class="small {{ $step['done'] ? 'fw-bold text-dark' : 'text-muted' }}">{{ $step['label'] }}</span>
                </div>
            @endforeach
        </div>
    </div>
</div>

@if($awaitingVerification)
<div class="card border-primary border-2 shadow-sm rounded-4 mb-4">
    <div class="card-body p-4">
        <h5 class="fw-bold text-primary mb-2"><i class="bx bx-badge-check me-1"></i> Ready for Client Verification</h5>
        <p class="text-muted mb-3">The project team marked this issue resolved. Please verify the fix and confirm closure or let us know if anything still persists.</p>
        <div class="row g-3">
            <div class="col-md-6">
                <form method="POST" action="{{ route('client.tickets.confirm', $ticket->id) }}">
                    @csrf
                    <div class="mb-2">
                        <input type="text" name="feedback" class="form-control" placeholder="Optional confirmation note...">
                    </div>
                    <button type="submit" class="btn btn-success w-100 rounded-pill fw-semibold">
                        <i class="bx bx-check-circle me-1"></i> Confirm Issue Resolved
                    </button>
                </form>
            </div>
            <div class="col-md-6">
                <form method="POST" action="{{ route('client.tickets.dispute', $ticket->id) }}">
                    @csrf
                    <div class="mb-2">
                        <input type="text" name="feedback" class="form-control" required placeholder="Describe what issue still persists...">
                    </div>
                    <button type="submit" class="btn btn-outline-danger w-100 rounded-pill fw-semibold">
                        <i class="bx bx-x-circle me-1"></i> Report Issue Persists
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endif

<div class="row g-4">
    <div class="col-lg-8">
        <!-- Issue Description -->
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-header bg-white border-bottom py-3">
                <h5 class="fw-bold mb-0">Ticket Details</h5>
            </div>
            <div class="card-body">
                <p style="white-space: pre-line;">{{ $ticket->description }}</p>
                @if($ticket->affected_url)
                    <div class="mb-3 small">
                        <strong>Affected URL:</strong>
                        <a href="{{ $ticket->affected_url }}" target="_blank" rel="noopener noreferrer">{{ $ticket->affected_url }}</a>
                    </div>
                @endif
                @if($ticket->attachment)
                    <a href="{{ route('client.tickets.attachment', $ticket->id) }}" class="btn btn-sm btn-outline-primary rounded-pill">
                        <i class="bx bx-download me-1"></i> Download Attachment ({{ basename($ticket->attachment) }})
                    </a>
                @endif
            </div>
        </div>

        <!-- Client-Visible Updates & Replies -->
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-header bg-white border-bottom py-3">
                <h5 class="fw-bold mb-0">Conversation & Evidence</h5>
            </div>
            <div class="card-body">
                @forelse($replies as $reply)
                    <div class="pb-3 mb-3 border-bottom">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="fw-bold text-dark">{{ $reply->user?->name ?? 'Support Team' }}</span>
                            <small class="text-muted">{{ $reply->created_at?->diffForHumans() }}</small>
                        </div>
                        <p class="mb-2 text-secondary" style="white-space: pre-line;">{{ $reply->message }}</p>
                        @if($reply->attachment)
                            <a href="{{ route('client.tickets.attachment', [$ticket->id, 'reply_id' => $reply->id]) }}" class="btn btn-xs btn-light border rounded-pill">
                                <i class="bx bx-paperclip me-1"></i> {{ basename($reply->attachment) }}
                            </a>
                        @endif
                    </div>
                @empty
                    <p class="text-muted text-center py-3">No replies yet.</p>
                @endforelse

                @if(strtolower((string) $ticket->status) !== 'closed')
                <form method="POST" action="{{ route('client.tickets.reply', $ticket->id) }}" enctype="multipart/form-data" class="mt-3">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Add Reply or Additional Information</label>
                        <textarea name="message" class="form-control" rows="3" required placeholder="Share clarifications, test feedback, or additional context..."></textarea>
                    </div>
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <input type="file" name="attachment" class="form-control form-control-sm w-auto">
                        <button type="submit" class="btn btn-primary rounded-pill px-4">Send Reply</button>
                    </div>
                </form>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-header bg-white border-bottom py-3">
                <h5 class="fw-bold mb-0">Ticket Summary</h5>
            </div>
            <div class="card-body">
                <div class="mb-2 d-flex justify-content-between"><span class="text-muted">Category</span><strong>{{ $ticket->category ?? 'General Support' }}</strong></div>
                <div class="mb-2 d-flex justify-content-between"><span class="text-muted">Priority</span><strong>{{ ucfirst((string) $ticket->priority) }}</strong></div>
                <div class="mb-2 d-flex justify-content-between"><span class="text-muted">Reopening Requested</span><strong>{{ $ticket->reopening_requested ? 'Yes' : 'No' }}</strong></div>
                @if($ticket->reopening_requested)
                    <div class="mb-2 d-flex justify-content-between"><span class="text-muted">Approval Status</span><strong>{{ ucfirst(str_replace('_', ' ', (string) $ticket->reopen_status)) }}</strong></div>
                @endif
                @if($ticket->reopen_review_note && in_array($ticket->reopen_status, ['rejected', 'more_info_requested'], true))
                    <div class="alert alert-light border mt-3 mb-0 small">
                        <strong>Reviewer Message:</strong> {{ $ticket->reopen_review_note }}
                    </div>
                @endif
            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-header bg-white border-bottom py-3">
                <h5 class="fw-bold mb-0">Activity History</h5>
            </div>
            <div class="card-body">
                @forelse($activities as $act)
                    <div class="pb-3 mb-3 border-bottom">
                        <div class="d-flex justify-content-between">
                            <span class="fw-bold small">{{ $act->type }}</span>
                            <small class="text-muted">{{ $act->created_at?->format('d M, H:i') }}</small>
                        </div>
                        <div class="small text-muted">{{ $act->content }}</div>
                    </div>
                @empty
                    <p class="text-muted small mb-0">No events recorded yet.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
