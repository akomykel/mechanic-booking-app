@extends('layouts.app')
@section('title', 'Vehicles')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h3 class="mb-0">{{ auth()->id() === $owner->id ? 'My Vehicles' : 'Vehicles of ' . $owner->full_name }}</h3>
        @if(auth()->id() !== $owner->id)
            <a href="{{ route('users.index') }}" class="small">&larr; Back to User Management</a>
        @endif
    </div>
    <a href="{{ $base }}/create" class="btn btn-primary">+ Add Vehicle</a>
</div>

<ul class="nav nav-tabs mb-3">
    <li class="nav-item"><a class="nav-link {{ $trashed ? '' : 'active' }}" href="{{ $base }}">Vehicles</a></li>
    <li class="nav-item"><a class="nav-link {{ $trashed ? 'active' : '' }}" href="{{ $base }}?trashed=1">Deleted ({{ $trashedCount }})</a></li>
</ul>

<div class="card shadow-sm"><div class="table-responsive">
<table class="table table-hover mb-0 align-middle table-stack">
    <thead class="table-light">
        <tr><th>Vehicle Type</th><th>Year</th><th>Make</th><th>Model</th><th>Plate #</th><th width="170">Actions</th></tr>
    </thead>
    <tbody>
    @forelse($vehicles as $v)
        <tr>
            <td>{{ $v->vehicle_type }}</td>
            <td>{{ $v->year }}</td>
            <td>{{ $v->make }}</td>
            <td>{{ $v->model }}</td>
            <td>{{ $v->plate_number }}</td>
            <td>
                @if($trashed)
                    <form method="POST" action="{{ $base }}/{{ $v->id }}/restore" class="d-inline"
                          onsubmit="return confirm('Restore this vehicle?')">
                        @csrf @method('PATCH')
                        <button class="btn btn-sm btn-success">Restore</button>
                    </form>
                @else
                    <a href="{{ $base }}/{{ $v->id }}/edit" class="btn btn-sm btn-warning">Edit</a>
                    <form method="POST" action="{{ $base }}/{{ $v->id }}" class="d-inline"
                          onsubmit="return confirm('Delete this vehicle? You can restore it later from the Deleted tab.')">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-danger">Delete</button>
                    </form>
                @endif
            </td>
        </tr>
    @empty
        <tr><td colspan="6" class="text-center text-muted py-4">{{ $trashed ? 'No deleted vehicles.' : 'No vehicles registered yet.' }}</td></tr>
    @endforelse
    </tbody>
</table></div></div>
@endsection
