@extends('layouts.app')
@section('title', 'Edit User')
@section('content')
<h3 class="mb-3">Edit User</h3>
<div class="card shadow-sm" style="max-width: 720px;"><div class="card-body">
    <form method="POST" action="{{ route('users.update', $user) }}">
        @csrf @method('PUT')
        @include('users._form')
        <button class="btn btn-primary">Update</button>
        <a href="{{ route('users.index') }}" class="btn btn-secondary">Cancel</a>
    </form>
</div></div>
@endsection
