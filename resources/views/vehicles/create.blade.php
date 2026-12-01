@extends('layouts.app')
@section('title', 'Add Vehicle')
@section('content')
<h3 class="mb-3">Add Vehicle{{ auth()->id() !== $owner->id ? ' for ' . $owner->full_name : '' }}</h3>
<div class="card shadow-sm" style="max-width: 720px;"><div class="card-body">
    <form method="POST" action="{{ $base }}">
        @csrf
        @include('vehicles._fields')
        <button class="btn btn-primary">Save</button>
        <a href="{{ $base }}" class="btn btn-secondary">Cancel</a>
    </form>
</div></div>
@endsection
