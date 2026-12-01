@extends('client.layout')

@section('content')
@php
    $st = strtolower((string) $project->status);
    $badge = match($st) {
        'completed' => 'bg-label-success',
        'reopened' => 'bg-label-warning',
        'in progress' => 'bg-label-primary',
        'on hold' => 'bg-label-secondary',
        default => 'bg-label-info',
    };
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <div class="d-flex align-items-center gap-2 mb-1">
            <h3 class="fw-bold mb-0 text-dark">{{ $project->name }}</h3>
            <span class="badge {{ $badge }} px-3 py-2">{{ ucfirst($st ?: 'active') }}</span>
        </div>
        <small class="text-muted">Reference: {{ $project->project_code ?: 'PRJ-' . $project->id }}</small>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('client.tickets.create', ['project_id' => $project->id]) }}" class="btn btn-primary rounded-pill px-4">
            <i class="bx bx-support me-1"></i> Raise Support Ticket
        </a>
        <a href="{{ route('client.projects.index') }}" class="btn btn-outline-secondary rounded-pill px-4">Back</a>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-header bg-white border-bottom py-3">
                <h5 class="fw-bold mb-0">Project Overview</h5>
            </div>
            <div class="card-body">
                <p class="text-secondary mb-4">{{ $project->description ?: 'No summary description provided.' }}</p>

                <div class="row g-3">
                    <div class="col-sm-4">
                        <div class="p-3 bg-light rounded-3">
                            <small class="text-muted d-block">Start Date</small>
                            <strong>{{ $project->start_date ? \Carbon\Carbon::parse($project->start_date)->format('d M Y') : 'N/A' }}</strong>
                        </div>
                    </div>
                    <div class="col-sm-4">
                        <div class="p-3 bg-light rounded-3">
                            <small class="text-muted d-block">Completion / Target</small>
                            <strong>
                                @if($project->completed_at)
                                    {{ $project->completed_at->format('d M Y') }}
                                @elseif($project->original_completed_at)
                                    {{ $project->original_completed_at->format('d M Y') }}
                                @elseif($project->deadline)
                                    {{ \Carbon\Carbon::parse($project->deadline)->format('d M Y') }}
                                @else
                                    N/A
                                @endif
                            </strong>
                        </div>
                    </div>
                    <div class="col-sm-4">
                        <div class="p-3 bg-light rounded-3">
                            <small class="text-muted d-block">Progress</small>
                            <strong>{{ (int) ($project->completion_percent ?? 0) }}%</strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Client-Visible Milestones -->
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-header bg-white border-bottom py-3">
                <h5 class="fw-bold mb-0"><i class="bx bx-flag text-success me-2"></i>Approved Milestones</h5>
            </div>
            <div class="card-body">
                @forelse($project->milestones as $milestone)
                    <div class="d-flex justify-content-between align-items-start py-2 border-bottom">
                        <div>
                            <div class="fw-bold text-dark">{{ $milestone->title }}</div>
                            @if($milestone->summary)
                                <small class="text-muted">{{ $milestone->summary }}</small>
                            @endif
                        </div>
                        <span class="badge bg-label-success">{{ ucfirst((string) $milestone->status) }}</span>
                    </div>
                @empty
                    <p class="text-muted mb-0">No approved client milestones published yet.</p>
                @endforelse
            </div>
        </div>

        <!-- Deliverables -->
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-header bg-white border-bottom py-3">
                <h5 class="fw-bold mb-0"><i class="bx bx-file text-primary me-2"></i>Project Deliverables</h5>
            </div>
            <div class="card-body">
                @forelse($project->files as $file)
                    <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                        <div class="fw-semibold text-dark">{{ $file->filename ?: basename($file->file_path) }}</div>
                        <a href="{{ route('client.projects.files.download', [$project->id, $file->id]) }}" class="btn btn-sm btn-outline-primary rounded-pill">
                            <i class="bx bx-download me-1"></i> Download
                        </a>
                    </div>
                @empty
                    <p class="text-muted mb-0">No deliverables uploaded yet.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-header bg-white border-bottom py-3">
                <h5 class="fw-bold mb-0">Assigned Project Manager</h5>
            </div>
            <div class="card-body">
                @if($activePm)
                    <div class="fw-bold text-dark fs-6">{{ $activePm->name }}</div>
                    <small class="text-muted">{{ $activePm->designation ?? 'Project Manager' }}</small>
                @else
                    <span class="text-muted small">Pending assignment by company management</span>
                @endif
            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-header bg-white border-bottom py-3">
                <h5 class="fw-bold mb-0">Reopening History</h5>
            </div>
            <div class="card-body">
                @forelse($project->reopenings as $cycle)
                    <div class="pb-3 mb-3 border-bottom">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="fw-bold small">Cycle #{{ $cycle->reopen_cycle_number }}</span>
                            <span class="badge {{ $cycle->status === 'active' ? 'bg-label-warning' : 'bg-label-success' }}">{{ ucfirst($cycle->status) }}</span>
                        </div>
                        <div class="small text-muted">{{ $cycle->reason }}</div>
                        <small class="text-muted d-block mt-1">
                            Reopened: {{ $cycle->approved_at?->format('d M Y') }}
                            @if($cycle->closed_at) · Closed: {{ $cycle->closed_at->format('d M Y') }} @endif
                        </small>
                    </div>
                @empty
                    <p class="text-muted small mb-0">No reopening cycles recorded on this project.</p>
                @endforelse
            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-header bg-white border-bottom py-3">
                <h5 class="fw-bold mb-0">Related Support Tickets</h5>
            </div>
            <div class="card-body">
                @forelse($relatedTickets as $relTicket)
                    <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                        <div>
                            <a href="{{ route('client.tickets.show', $relTicket->id) }}" class="fw-bold text-dark d-block">{{ $relTicket->reference_code }}</a>
                            <small class="text-muted">{{ \Illuminate\Support\Str::limit($relTicket->subject, 35) }}</small>
                        </div>
                        <span class="badge bg-label-info">{{ \App\Models\Ticket::statusLabel($relTicket->status) }}</span>
                    </div>
                @empty
                    <p class="text-muted small mb-0">No support tickets linked to this project.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
