@extends('layouts.app')
@section('title', 'Edit Vehicle')
@section('content')
<h3 class="mb-3">Edit Vehicle</h3>
<div class="card shadow-sm" style="max-width: 720px;"><div class="card-body">
    <form method="POST" action="{{ $base }}/{{ $vehicle->id }}">
        @csrf @method('PUT')
        @include('vehicles._fields')
        <button class="btn btn-primary">Update</button>
        <a href="{{ $base }}" class="btn btn-secondary">Cancel</a>
    </form>
</div></div>
@endsection
