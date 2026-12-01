@extends('client.layout')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold mb-1 text-dark">My Projects</h3>
        <p class="text-muted mb-0">View your authorized projects, delivery progress, and Project Manager details.</p>
    </div>
    <a href="{{ route('client.tickets.create') }}" class="btn btn-primary rounded-pill px-4">
        <i class="bx bx-plus-circle me-1"></i> Raise Support Ticket
    </a>
</div>

<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('client.projects.index') }}" class="row g-3 align-items-end">
            <div class="col-md-5">
                <label class="form-label fw-semibold">Search Project</label>
                <input type="text" name="search" class="form-control" value="{{ request('search') }}" placeholder="Name or reference code...">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Status</label>
                <select name="status" class="form-select">
                    <option value="all">All Statuses</option>
                    @foreach(['not started', 'in progress', 'on hold', 'reopened', 'completed'] as $statusOpt)
                        <option value="{{ $statusOpt }}" @selected(strtolower((string) request('status')) === $statusOpt)>{{ ucfirst($statusOpt) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1">Filter</button>
                <a href="{{ route('client.projects.index') }}" class="btn btn-outline-secondary flex-grow-1">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Project</th>
                        <th>Status</th>
                        <th>Project Manager</th>
                        <th>Timeline</th>
                        <th>Progress</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($projects as $project)
                        @php
                            $st = strtolower((string) $project->status);
                            $badge = match($st) {
                                'completed' => 'bg-label-success',
                                'reopened' => 'bg-label-warning',
                                'in progress' => 'bg-label-primary',
                                'on hold' => 'bg-label-secondary',
                                default => 'bg-label-info',
                            };
                            $pm = $project->resolvedActiveProjectManager();
                        @endphp
                        <tr>
                            <td>
                                <div class="fw-bold text-dark">{{ $project->name }}</div>
                                <small class="text-muted">{{ $project->project_code ?: 'PRJ-' . $project->id }}</small>
                                @if($project->description)
                                    <div class="text-muted small mt-1">{{ \Illuminate\Support\Str::limit($project->description, 75) }}</div>
                                @endif
                            </td>
                            <td><span class="badge {{ $badge }}">{{ ucfirst($st ?: 'active') }}</span></td>
                            <td>{{ $pm?->name ?? 'Assigned by Management' }}</td>
                            <td class="small text-muted">
                                <div>Start: {{ $project->start_date ? \Carbon\Carbon::parse($project->start_date)->format('d M Y') : 'N/A' }}</div>
                                @if($project->completed_at || $st === 'completed')
                                    <div>Completed: {{ $project->completed_at ? $project->completed_at->format('d M Y') : ($project->deadline ? \Carbon\Carbon::parse($project->deadline)->format('d M Y') : 'Completed') }}</div>
                                @elseif($project->deadline)
                                    <div>Target: {{ \Carbon\Carbon::parse($project->deadline)->format('d M Y') }}</div>
                                @endif
                            </td>
                            <td style="min-width:130px;">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="progress flex-grow-1" style="height:6px;">
                                        <div class="progress-bar" style="width: {{ max(0, min(100, (int) ($project->completion_percent ?? 0))) }}%"></div>
                                    </div>
                                    <small class="fw-bold">{{ (int) ($project->completion_percent ?? 0) }}%</small>
                                </div>
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('client.projects.show', $project->id) }}" class="btn btn-sm btn-primary rounded-pill">
                                    View Project Details
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-5">No matching projects found for your account.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($projects->hasPages())
        <div class="card-footer bg-white">{{ $projects->links() }}</div>
    @endif
</div>
@endsection
