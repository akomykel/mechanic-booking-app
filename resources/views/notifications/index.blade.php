@extends('layouts.app')
@section('title', 'Notifications')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0">Notifications</h3>
    @if(auth()->user()->unreadNotifications()->count() > 0)
        <form method="POST" action="{{ route('notifications.readAll') }}">
            @csrf
            <button class="btn btn-outline-secondary btn-sm">Mark all as read</button>
        </form>
    @endif
</div>

<div class="list-group shadow-sm">
    @forelse($notifications as $n)
        <a href="{{ route('notifications.open', $n->id) }}"
           class="list-group-item list-group-item-action d-flex justify-content-between align-items-start {{ $n->read_at ? '' : 'list-group-item-primary' }}">
            <div>
                {!! $n->read_at ? '' : '<span class="badge bg-primary me-1">new</span>' !!}{{ $n->data['message'] ?? '' }}
            </div>
            <small class="text-muted ms-3 text-nowrap">{{ $n->created_at->diffForHumans() }}</small>
        </a>
    @empty
        <div class="list-group-item text-center text-muted py-4">No notifications yet.</div>
    @endforelse
</div>
<div class="mt-3">{{ $notifications->links('pagination::bootstrap-5') }}</div>
@endsection
