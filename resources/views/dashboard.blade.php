@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
@php
    // label => [icon, colour]
    $look = [
        'Total Users' => ['people', 'indigo'], 'Mechanics' => ['wrench-adjustable', 'sky'], 'Clients' => ['person-badge', 'emerald'],
        'Total Bookings' => ['journal-check', 'violet'], 'Pending Bookings' => ['hourglass-split', 'amber'],
        'Open Requests' => ['inbox', 'indigo'], 'Urgent Open' => ['exclamation-triangle', 'rose'], 'In My Queue' => ['list-ol', 'sky'],
        'Need Scheduling' => ['calendar-event', 'amber'], 'My Jobs' => ['tools', 'violet'], 'In Progress' => ['gear', 'sky'],
        'Completed Jobs' => ['check2-circle', 'emerald'], 'My Requests' => ['card-list', 'indigo'], 'Pending' => ['hourglass-split', 'amber'],
        'Completed' => ['check2-circle', 'emerald'], 'My Vehicles' => ['car-front', 'violet'],
    ];

    $links = [];
    if ($user->hasPermission('bookings.create', 'bookings.create_for_others')) {
        $links[] = ['plus-circle', 'New Booking Request', route('bookings.create')];
    }
    if ($user->hasPermission('bookings.view_all', 'bookings.view_open', 'bookings.view_own', 'bookings.view_assigned')) {
        $links[] = ['journal-check', $user->hasPermission('bookings.view_open') ? 'View Open Requests' : 'Bookings', route('bookings.index')];
    }
    if (!$user->hasRole('super_admin') && $user->hasPermission('vehicles.own')) {
        $links[] = ['car-front', 'My Vehicles', route('vehicles.index')];
    }
    if (!$user->hasRole('super_admin') && $user->hasPermission('days_off.manage')) {
        $links[] = ['calendar-x', 'My Days Off', route('days-off.index')];
    }
    if ($user->hasPermission('users.manage')) {
        $links[] = ['people', 'User Management', route('users.index')];
    }
    if ($user->hasPermission('user_types.manage')) {
        $links[] = ['shield-lock', 'User Types', route('user-types.index')];
    }
    $links[] = ['person-gear', 'Profile / Settings', route('profile.edit')];
@endphp

<section class="page-hero">
    <div>
        <h2>Welcome back, {{ $user->firstname }} 👋</h2>
        <p>{{ $user->role_label }} · {{ now()->format('l, F j') }}</p>
    </div>

    @if($rating)
        <div class="rating-chip">
            <small class="d-block opacity-75">Your rating</small>
            @if($rating['count'])
                <span class="fs-5 fw-bold"><i class="bi bi-star-fill text-warning"></i> {{ number_format($rating['avg'], 1) }}</span>
                <small class="opacity-75">/ 5 · {{ $rating['count'] }} {{ \Illuminate\Support\Str::plural('rating', $rating['count']) }}</small>
            @else
                <small>No ratings yet</small>
            @endif
        </div>
    @endif
</section>

@if(count($stats))
    <div class="row g-3 mb-4">
        @foreach($stats as $label => $value)
            @php [$icon, $tone] = $look[$label] ?? ['bar-chart', 'indigo']; @endphp
            <div class="col-6 col-md-4 col-xl-3">
                <div class="stat-card">
                    <div class="stat-icon tone-{{ $tone }}"><i class="bi bi-{{ $icon }}"></i></div>
                    <div>
                        <div class="stat-value">{{ $value }}</div>
                        <div class="stat-label">{{ $label }}</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endif

<h6 class="text-uppercase text-secondary small fw-semibold mb-3" style="letter-spacing: .08em">Quick actions</h6>
<div class="row g-3">
    @foreach($links as [$icon, $label, $url])
        <div class="col-12 col-sm-6 col-xl-4">
            <a href="{{ $url }}" class="quick-link">
                <i class="bi bi-{{ $icon }}"></i><span>{{ $label }}</span><i class="bi bi-arrow-right go"></i>
            </a>
        </div>
    @endforeach
</div>
@endsection
