@extends('client.layout')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold mb-1 text-dark">Welcome back, {{ $client->name }}</h3>
        <p class="text-muted mb-0">Overview of your authorized projects, active support tickets, and recent progress.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('client.projects.index') }}" class="btn btn-outline-primary rounded-pill px-4">
            <i class="bx bx-briefcase me-1"></i> My Projects
        </a>
        <a href="{{ route('client.tickets.create') }}" class="btn btn-primary rounded-pill px-4 shadow-sm">
            <i class="bx bx-plus-circle me-1"></i> Raise Ticket
        </a>
    </div>
</div>

<!-- Metrics Cards -->
<div class="row g-3 mb-4">
    <div class="col-xl-2 col-md-4 col-6">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted small fw-semibold">Total Projects</span>
                    <span class="badge bg-label-primary rounded-circle p-2"><i class="bx bx-layer"></i></span>
                </div>
                <h3 class="fw-extrabold mb-0">{{ $stats['total_projects'] }}</h3>
            </div>
        </div>
    </div>
    <div class="col-xl-2 col-md-4 col-6">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted small fw-semibold">Active Projects</span>
                    <span class="badge bg-label-info rounded-circle p-2"><i class="bx bx-loader-circle"></i></span>
                </div>
                <h3 class="fw-extrabold mb-0 text-info">{{ $stats['active_projects'] }}</h3>
            </div>
        </div>
    </div>
    <div class="col-xl-2 col-md-4 col-6">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted small fw-semibold">Completed</span>
                    <span class="badge bg-label-success rounded-circle p-2"><i class="bx bx-check-circle"></i></span>
                </div>
                <h3 class="fw-extrabold mb-0 text-success">{{ $stats['completed_projects'] }}</h3>
            </div>
        </div>
    </div>
    <div class="col-xl-2 col-md-4 col-6">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted small fw-semibold">Reopened</span>
                    <span class="badge bg-label-warning rounded-circle p-2"><i class="bx bx-redo"></i></span>
                </div>
                <h3 class="fw-extrabold mb-0 text-warning">{{ $stats['reopened_projects'] }}</h3>
            </div>
        </div>
    </div>
    <div class="col-xl-2 col-md-4 col-6">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted small fw-semibold">Open Tickets</span>
                    <span class="badge bg-label-danger rounded-circle p-2"><i class="bx bx-support"></i></span>
                </div>
                <h3 class="fw-extrabold mb-0 text-danger">{{ $stats['open_tickets'] }}</h3>
            </div>
        </div>
    </div>
    <div class="col-xl-2 col-md-4 col-6">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted small fw-semibold">Resolved Tickets</span>
                    <span class="badge bg-label-secondary rounded-circle p-2"><i class="bx bx-badge-check"></i></span>
                </div>
                <h3 class="fw-extrabold mb-0">{{ $stats['resolved_tickets'] }}</h3>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Recent Projects -->
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0"><i class="bx bx-briefcase text-primary me-2"></i>My Projects</h5>
                <a href="{{ route('client.projects.index') }}" class="btn btn-sm btn-outline-primary rounded-pill">View All</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Project</th>
                                <th>Status</th>
                                <th>Progress</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentProjects as $proj)
                                @php
                                    $st = strtolower((string) $proj->status);
                                    $badge = match($st) {
                                        'completed' => 'bg-label-success',
                                        'reopened' => 'bg-label-warning',
                                        'in progress' => 'bg-label-primary',
                                        'on hold' => 'bg-label-secondary',
                                        default => 'bg-label-info',
                                    };
                                @endphp
                                <tr>
                                    <td>
                                        <div class="fw-bold text-dark">{{ $proj->name }}</div>
                                        <small class="text-muted">{{ $proj->project_code ?: 'Project #' . $proj->id }}</small>
                                    </td>
                                    <td><span class="badge {{ $badge }}">{{ ucfirst($st ?: 'active') }}</span></td>
                                    <td style="min-width:120px;">
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="progress flex-grow-1" style="height:6px;">
                                                <div class="progress-bar" style="width: {{ max(0, min(100, (int) ($proj->completion_percent ?? 0))) }}%"></div>
                                            </div>
                                            <small class="fw-semibold">{{ (int) ($proj->completion_percent ?? 0) }}%</small>
                                        </div>
                                    </td>
                                    <td class="text-end">
                                        <a href="{{ route('client.projects.show', $proj->id) }}" class="btn btn-sm btn-light rounded-pill">Details</a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-5">
                                        No projects are currently assigned to your account.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Ticket Activity -->
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0"><i class="bx bx-history text-info me-2"></i>Recent Ticket Activity</h5>
                <a href="{{ route('client.tickets.index') }}" class="btn btn-sm btn-outline-info rounded-pill">All Tickets</a>
            </div>
            <div class="card-body">
                @forelse($recentTicketActivity as $activity)
                    <div class="d-flex gap-3 pb-3 mb-3 border-bottom">
                        <div class="flex-shrink-0">
                            <span class="badge bg-label-primary rounded-circle p-2"><i class="bx bx-bell"></i></span>
                        </div>
                        <div class="flex-grow-1">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-bold text-dark small">{{ $activity->type }}</span>
                                <small class="text-muted">{{ $activity->created_at?->diffForHumans() }}</small>
                            </div>
                            <div class="text-muted small">{{ $activity->content }}</div>
                            @if($activity->ticket)
                                <a href="{{ route('client.tickets.show', $activity->ticket_id) }}" class="small fw-semibold">
                                    View {{ $activity->ticket->reference_code }}
                                </a>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="text-center text-muted py-5">
                        <i class="bx bx-support fs-2 d-block mb-2 opacity-50"></i>
                        No recent ticket activity yet.
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>

<!-- Recent Project Updates -->
<div class="card border-0 shadow-sm rounded-4">
    <div class="card-header bg-white border-bottom py-3">
        <h5 class="fw-bold mb-0"><i class="bx bx-trending-up text-success me-2"></i>Recent Project Updates</h5>
    </div>
    <div class="card-body">
        @forelse($recentProjectUpdates as $update)
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 py-2 border-bottom">
                <div>
                    <span class="fw-bold text-dark">{{ $update->project?->name ?? 'Project' }}</span>
                    <span class="badge bg-label-primary ms-2">{{ ucfirst((string) $update->status) }} ({{ (int) $update->progress }}%)</span>
                    @if($update->remarks)
                        <div class="text-muted small">{{ $update->remarks }}</div>
                    @endif
                </div>
                <small class="text-muted">{{ $update->created_at?->format('d M Y, h:i A') }}</small>
            </div>
        @empty
            <div class="text-center text-muted py-4">No project updates recorded yet.</div>
        @endforelse
    </div>
</div>
@endsection
