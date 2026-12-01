@extends('client.layout')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold mb-1 text-dark">My Support Tickets</h3>
        <p class="text-muted mb-0">Track support issues, project reopening approvals, and verification updates.</p>
    </div>
    <a href="{{ route('client.tickets.create') }}" class="btn btn-primary rounded-pill px-4">
        <i class="bx bx-plus-circle me-1"></i> Raise Ticket
    </a>
</div>

<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('client.tickets.index') }}" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label fw-semibold">Search Ticket</label>
                <input type="text" name="search" class="form-control" value="{{ request('search') }}" placeholder="Ticket ID or subject...">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Project</label>
                <select name="project_id" class="form-select">
                    <option value="">All Projects</option>
                    @foreach($projects as $proj)
                        <option value="{{ $proj->id }}" @selected((int) request('project_id') === $proj->id)>{{ $proj->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Status</label>
                <select name="status" class="form-select">
                    <option value="all">All Statuses</option>
                    @foreach(\App\Models\Ticket::STATUSES as $key => $label)
                        <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1">Filter</button>
                <a href="{{ route('client.tickets.index') }}" class="btn btn-outline-secondary">Reset</a>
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
                        <th>Ticket ID</th>
                        <th>Project & Subject</th>
                        <th>Category</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>Reopening</th>
                        <th>Last Update</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($tickets as $tkt)
                        @php
                            $pBadge = match(strtolower((string) $tkt->priority)) {
                                'critical' => 'bg-label-danger',
                                'high' => 'bg-label-warning',
                                'medium' => 'bg-label-info',
                                default => 'bg-label-secondary',
                            };
                            $rBadge = match((string) $tkt->reopen_status) {
                                'approved' => 'bg-label-success',
                                'rejected' => 'bg-label-danger',
                                'more_info_requested' => 'bg-label-warning',
                                'pending_review' => 'bg-label-primary',
                                default => 'bg-label-secondary',
                            };
                        @endphp
                        <tr>
                            <td class="fw-bold text-primary">{{ $tkt->reference_code }}</td>
                            <td>
                                <div class="fw-bold text-dark">{{ \Illuminate\Support\Str::limit($tkt->subject, 45) }}</div>
                                <small class="text-muted">{{ $tkt->project?->name ?? 'Project' }}</small>
                            </td>
                            <td><small>{{ $tkt->category ?? $tkt->affected_module ?? 'Support' }}</small></td>
                            <td><span class="badge {{ $pBadge }}">{{ ucfirst((string) $tkt->priority) }}</span></td>
                            <td><span class="badge bg-label-info">{{ \App\Models\Ticket::statusLabel($tkt->status) }}</span></td>
                            <td>
                                @if($tkt->reopening_requested)
                                    <span class="badge {{ $rBadge }}">{{ ucfirst(str_replace('_', ' ', (string) $tkt->reopen_status)) }}</span>
                                @else
                                    <span class="text-muted small">Standard Support</span>
                                @endif
                            </td>
                            <td class="small text-muted">
                                <div>{{ $tkt->updated_at?->format('d M Y') }}</div>
                                <small>{{ $tkt->updated_at?->diffForHumans() }}</small>
                            </td>
                            <td class="text-end">
                                <a href="{{ route('client.tickets.show', $tkt->id) }}" class="btn btn-sm btn-outline-primary rounded-pill">View Ticket</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-5">No support tickets match your filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($tickets->hasPages())
        <div class="card-footer bg-white">{{ $tickets->links() }}</div>
    @endif
</div>
@endsection
