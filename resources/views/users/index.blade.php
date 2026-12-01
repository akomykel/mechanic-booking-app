@extends('layouts.app')
@section('title', 'User Management')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0">User Management</h3>
    <a href="{{ route('users.create') }}" class="btn btn-primary">+ Add User</a>
</div>

<ul class="nav nav-tabs mb-3">
    <li class="nav-item"><a class="nav-link {{ $trashed ? '' : 'active' }}" href="{{ route('users.index') }}">Users</a></li>
    <li class="nav-item"><a class="nav-link {{ $trashed ? 'active' : '' }}" href="{{ route('users.index', ['trashed' => 1]) }}">Deleted ({{ $trashedCount }})</a></li>
</ul>
@if($trashed)
    <div class="alert alert-secondary py-2 small">Deleted users cannot log in, but nothing is erased. Click <strong>Restore</strong> to bring one back.</div>
@endif

<form class="mb-3" method="GET">
    @if($trashed)<input type="hidden" name="trashed" value="1">@endif
    <div class="input-group" style="max-width: 400px;">
        <input name="search" value="{{ request('search') }}" class="form-control" placeholder="Search name or email">
        <button class="btn btn-outline-secondary">Search</button>
    </div>
</form>

<div class="card shadow-sm"><div class="table-responsive">
<table class="table table-hover mb-0 align-middle table-stack">
    <thead class="table-light">
        <tr><th>Lastname</th><th>Firstname</th><th>Address</th><th>Contact #</th><th>Email</th><th>User Type</th><th>Status</th><th>Rating</th><th width="260">Actions</th></tr>
    </thead>
    <tbody>
    @forelse($users as $u)
        <tr>
            <td>{{ $u->lastname }}</td>
            <td>{{ $u->firstname }}</td>
            <td>{{ $u->address }}</td>
            <td>{{ $u->contact_number }}</td>
            <td>{{ $u->email }}</td>
            <td><span class="badge bg-info text-dark">{{ $u->role_label }}</span></td>
            <td><span class="badge {{ $u->status === 'active' ? 'bg-success' : 'bg-danger' }}">{{ ucfirst($u->status) }}</span></td>
            <td>
                @if($u->role === 'mechanic')
                    @if($u->rating_count)
                        @include('partials.stars', ['value' => $u->avg_rating])
                        <small>{{ number_format($u->avg_rating, 1) }} ({{ $u->rating_count }})</small>
                    @else
                        <small class="text-muted">No ratings</small>
                    @endif
                @else
                    <span class="text-muted">—</span>
                @endif
            </td>
            <td>
                @if($trashed)
                    <form method="POST" action="{{ route('users.restore', $u) }}" class="d-inline"
                          onsubmit="return confirm('Restore this user?')">
                        @csrf @method('PATCH')
                        <button class="btn btn-sm btn-success">Restore</button>
                    </form>
                @else
                    <a href="{{ route('users.edit', $u) }}" class="btn btn-sm btn-warning">Edit</a>
                    @if($u->ownsVehicles())
                        <a href="{{ route('users.vehicles.index', $u) }}" class="btn btn-sm btn-outline-secondary">Vehicles ({{ $u->vehicles_count }})</a>
                    @endif
                    <form method="POST" action="{{ route('users.destroy', $u) }}" class="d-inline"
                          onsubmit="return confirm('Delete this user? You can restore them later from the Deleted tab.')">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-danger">Delete</button>
                    </form>
                @endif
            </td>
        </tr>
    @empty
        <tr><td colspan="9" class="text-center text-muted py-4">{{ $trashed ? 'No deleted users.' : 'No users found.' }}</td></tr>
    @endforelse
    </tbody>
</table></div></div>
<div class="mt-3">{{ $users->links('pagination::bootstrap-5') }}</div>
@endsection
