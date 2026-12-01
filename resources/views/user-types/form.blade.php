@extends('layouts.app')
@section('title', $userType ? 'Edit User Type' : 'Add User Type')
@section('content')
@php
    $isSuper = $userType && $userType->slug === 'super_admin';
    $checked = old('permissions', $selected);
@endphp
<h3 class="mb-3">{{ $userType ? 'Edit User Type' : 'Add User Type' }}</h3>

<form method="POST" action="{{ $userType ? route('user-types.update', $userType) : route('user-types.store') }}">
    @csrf
    @if($userType) @method('PUT') @endif

    <div class="row g-3">
        <div class="col-lg-5">
            <div class="card shadow-sm"><div class="card-body">
                <div class="mb-3"><label class="form-label">Name</label>
                    <input name="name" value="{{ old('name', $userType?->name) }}" class="form-control" required></div>

                @if($userType)
                    <div class="mb-3"><label class="form-label">Code</label>
                        <input class="form-control" value="{{ $userType->slug }}" readonly>
                        <div class="form-text">Generated automatically and cannot be changed.</div></div>
                @endif

                <div class="mb-3"><label class="form-label">Description</label>
                    <input name="description" value="{{ old('description', $userType?->description) }}" class="form-control"></div>

                <div class="mb-3"><label class="form-label">Status</label>
                    <select name="status" class="form-select" @disabled($isSuper) required>
                        @foreach(\App\Models\UserType::STATUSES as $st)
                            <option value="{{ $st }}" @selected(old('status', $userType?->status ?? 'active') === $st)>{{ ucfirst($st) }}</option>
                        @endforeach
                    </select>
                    @if($isSuper)
                        <input type="hidden" name="status" value="active">
                        <div class="form-text">The Super Admin type must always stay Active.</div>
                    @else
                        <div class="form-text">Users of an Inactive type cannot log in.</div>
                    @endif
                </div>

                <button class="btn btn-primary">{{ $userType ? 'Update' : 'Save' }}</button>
                <a href="{{ route('user-types.index') }}" class="btn btn-secondary">Cancel</a>
            </div></div>
        </div>

        <div class="col-lg-7">
            <div class="card shadow-sm"><div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-bold">Access &amp; Restrictions</span>
                @unless($isSuper)
                    <span>
                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="document.querySelectorAll('.perm').forEach(c => c.checked = true)">Select all</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="document.querySelectorAll('.perm').forEach(c => c.checked = false)">Clear all</button>
                    </span>
                @endunless
            </div>
            <div class="card-body">
                @if($isSuper)
                    <div class="alert alert-dark py-2 small">The Super Admin always has full access, so this cannot be restricted.</div>
                @else
                    <p class="text-muted small">Tick what this user type is <strong>allowed</strong> to do. Anything left unticked is <strong>restricted</strong>.
                        Everybody can always use the Dashboard and their own Profile.</p>
                @endif

                @foreach($groups as $group => $items)
                    <h6 class="mt-3">{{ $group }}</h6>
                    @foreach($items as $key => $label)
                        <div class="form-check">
                            <input class="form-check-input perm" type="checkbox" name="permissions[]" value="{{ $key }}" id="p_{{ $key }}"
                                @checked($isSuper || in_array($key, $checked ?? [])) @disabled($isSuper)>
                            <label class="form-check-label" for="p_{{ $key }}">{{ $label }}</label>
                        </div>
                    @endforeach
                @endforeach

                @unless($isSuper)
                    <hr>
                    <p class="text-muted small mb-0"><strong>Tips:</strong>
                        To let a type <em>see</em> bookings, tick one of the "View ..." options.
                        A type that can log in but has nothing ticked sees only the Dashboard and Profile.
                        Users with "User Management" can only manage types that have no User Management / User Types access.</p>
                @endunless
            </div></div>
        </div>
    </div>
</form>
@endsection
