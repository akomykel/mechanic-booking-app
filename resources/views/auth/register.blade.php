@extends('layouts.auth')
@section('title', 'Create account')
@section('card-class', 'wide')
@section('content')
    <h2 class="mb-1">Create your account</h2>
    <p class="text-secondary mb-4">Register as a client to request a mechanic.</p>

    @if($errors->any())
        <div class="alert alert-danger d-flex gap-2">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <ul class="mb-0 ps-3">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ route('register') }}">
        @csrf
        <div class="card mb-3"><div class="card-body">
            <h6 class="mb-3"><i class="bi bi-person me-1"></i> About you</h6>
            <div class="row">
                <div class="col-md-6 mb-3"><label class="form-label">Lastname</label>
                    <input name="lastname" value="{{ old('lastname') }}" class="form-control" required></div>
                <div class="col-md-6 mb-3"><label class="form-label">Firstname</label>
                    <input name="firstname" value="{{ old('firstname') }}" class="form-control" required></div>
            </div>
            <div class="mb-3"><label class="form-label">Contact Number</label>
                <input name="contact_number" value="{{ old('contact_number') }}" class="form-control" inputmode="tel" required></div>
            <div class="mb-3"><label class="form-label">Email</label>
                <input type="email" name="email" value="{{ old('email') }}" class="form-control" required></div>
            <div class="row">
                <div class="col-md-6 mb-1"><label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" required autocomplete="new-password"></div>
                <div class="col-md-6 mb-1"><label class="form-label">Confirm Password</label>
                    <input type="password" name="password_confirmation" class="form-control" required autocomplete="new-password"></div>
            </div>
        </div></div>

        <div class="card mb-3"><div class="card-body">
            @include('partials.address-fields')
        </div></div>

        <div class="card mb-4"><div class="card-body">
            <h6 class="mb-1"><i class="bi bi-car-front me-1"></i> Your vehicle</h6>
            <p class="text-secondary small">You can add more vehicles later under "My Vehicles".</p>
            @include('vehicles._fields')
        </div></div>

        <button class="btn btn-primary w-100 py-2">Create account</button>
    </form>

    <p class="text-center text-secondary mt-4 mb-0">Already registered? <a href="{{ route('login') }}" class="fw-semibold">Log in</a></p>
@endsection
