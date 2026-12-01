@extends('layouts.auth')
@section('title', 'Log in')
@section('content')
    <h2 class="mb-1">Welcome back</h2>
    <p class="text-secondary mb-4">Log in to manage your bookings.</p>

    @if($errors->any())
        <div class="alert alert-danger d-flex gap-2"><i class="bi bi-exclamation-triangle-fill"></i><div>{{ $errors->first() }}</div></div>
    @endif

    <form method="POST" action="{{ route('login') }}">
        @csrf
        <div class="mb-3">
            <label class="form-label">Email</label>
            <div class="input-icon">
                <i class="bi bi-envelope"></i>
                <input type="email" name="email" value="{{ old('email') }}" class="form-control" placeholder="you@example.com" required autofocus autocomplete="email">
            </div>
        </div>
        <div class="mb-3">
            <label class="form-label">Password</label>
            <div class="input-icon">
                <i class="bi bi-lock"></i>
                <input type="password" name="password" class="form-control" placeholder="Your password" required autocomplete="current-password">
            </div>
        </div>
        <div class="form-check mb-4">
            <input type="checkbox" name="remember" class="form-check-input" id="remember">
            <label class="form-check-label" for="remember">Keep me logged in</label>
        </div>
        <button class="btn btn-primary w-100 py-2">Log in</button>
    </form>

    <p class="text-center text-secondary mt-4 mb-0">New here? <a href="{{ route('register') }}" class="fw-semibold">Create a client account</a></p>
@endsection
