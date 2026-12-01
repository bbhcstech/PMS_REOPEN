@extends('client.layout')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold mb-1 text-dark">Notifications</h3>
        <p class="text-muted mb-0">Status updates on your support tickets, reopening approvals, and project milestones.</p>
    </div>
    @if($unreadCount > 0)
        <form method="POST" action="{{ route('client.notifications.read-all') }}">
            @csrf
            <button type="submit" class="btn btn-outline-primary rounded-pill px-4">
                <i class="bx bx-check-double me-1"></i> Mark All Read ({{ $unreadCount }})
            </button>
        </form>
    @endif
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-0">
        @forelse($notifications as $notification)
            @php
                $data = is_array($notification->data) ? $notification->data : [];
                $isUnread = empty($notification->read_at);
            @endphp
            <div class="p-4 border-bottom d-flex flex-wrap justify-content-between align-items-start gap-3 {{ $isUnread ? 'bg-light' : '' }}">
                <div>
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <span class="fw-bold text-dark">{{ $data['title'] ?? 'Update' }}</span>
                        @if($isUnread)
                            <span class="badge bg-primary">New</span>
                        @endif
                    </div>
                    <p class="text-muted mb-1">{{ $data['message'] ?? '' }}</p>
                    <small class="text-muted">{{ $notification->created_at?->diffForHumans() }}</small>
                </div>
                <div class="d-flex gap-2">
                    @if(!empty($data['url']))
                        <a href="{{ $data['url'] }}" class="btn btn-sm btn-outline-primary rounded-pill">View</a>
                    @endif
                    @if($isUnread)
                        <form method="POST" action="{{ route('client.notifications.read', $notification->id) }}">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-light border rounded-pill">Mark Read</button>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <div class="text-center text-muted py-5">
                <i class="bx bx-bell-off fs-2 d-block mb-2 opacity-50"></i>
                No notifications yet.
            </div>
        @endforelse
    </div>
    @if($notifications->hasPages())
        <div class="card-footer bg-white">{{ $notifications->links() }}</div>
    @endif
</div>
@endsection
