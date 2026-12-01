@extends('layouts.app')
@section('title', 'User Types')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0">User Types</h3>
    <a href="{{ route('user-types.create') }}" class="btn btn-primary">+ Add User Type</a>
</div>

<ul class="nav nav-tabs mb-3">
    <li class="nav-item"><a class="nav-link {{ $trashed ? '' : 'active' }}" href="{{ route('user-types.index') }}">User Types</a></li>
    <li class="nav-item"><a class="nav-link {{ $trashed ? 'active' : '' }}" href="{{ route('user-types.index', ['trashed' => 1]) }}">Deleted ({{ $trashedCount }})</a></li>
</ul>

<div class="alert alert-info small">
    Click <strong>Edit</strong> on a type to choose what it is <strong>allowed</strong> to do - anything not ticked is <strong>restricted</strong>.
    The 4 built-in types cannot be deleted; the Super Admin type always has full access.
</div>

<div class="card shadow-sm"><div class="table-responsive">
<table class="table table-hover mb-0 align-middle table-stack">
    <thead class="table-light">
        <tr><th>#</th><th>Name</th><th>Code</th><th>Description</th><th>Kind</th><th>Access</th><th>Users</th><th>Status</th><th width="150">Actions</th></tr>
    </thead>
    <tbody>
    @forelse($types as $t)
        <tr>
            <td>{{ $t->id }}</td>
            <td>{{ $t->name }}</td>
            <td><code>{{ $t->slug }}</code></td>
            <td>{{ $t->description }}</td>
            <td>{{ $t->is_system ? 'Built-in' : 'Custom' }}</td>
            <td>
                @if($t->slug === 'super_admin')
                    <span class="badge bg-dark">Full access</span>
                @else
                    <span class="badge bg-secondary">{{ $t->permissions_count }} of {{ count(\App\Support\Permissions::keys()) }} allowed</span>
                @endif
            </td>
            <td>{{ $t->users_count }}</td>
            <td><span class="badge {{ $t->status === 'active' ? 'bg-success' : 'bg-danger' }}">{{ ucfirst($t->status) }}</span></td>
            <td>
                @if($trashed)
                    <form method="POST" action="{{ route('user-types.restore', $t) }}" class="d-inline"
                          onsubmit="return confirm('Restore this user type?')">
                        @csrf @method('PATCH')
                        <button class="btn btn-sm btn-success">Restore</button>
                    </form>
                @else
                    <a href="{{ route('user-types.edit', $t) }}" class="btn btn-sm btn-warning">Edit</a>
                    @unless($t->is_system)
                        <form method="POST" action="{{ route('user-types.destroy', $t) }}" class="d-inline"
                              onsubmit="return confirm('Delete this user type? You can restore it later from the Deleted tab.')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-danger">Delete</button>
                        </form>
                    @endunless
                @endif
            </td>
        </tr>
    @empty
        <tr><td colspan="9" class="text-center text-muted py-4">{{ $trashed ? 'No deleted user types.' : 'No user types.' }}</td></tr>
    @endforelse
    </tbody>
</table></div></div>
<div class="mt-3">{{ $types->links('pagination::bootstrap-5') }}</div>
@endsection
