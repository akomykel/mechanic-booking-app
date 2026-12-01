<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#4f46e5">
    <title>@yield('title', 'Dashboard') · Mechanic Booking</title>

    {{-- apply the saved (or the device's) light/dark theme before the page paints --}}
    <script>
        (function () {
            try {
                var t = localStorage.getItem('theme') || (window.matchMedia && matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
                document.documentElement.setAttribute('data-bs-theme', t);
            } catch (e) {}
        })();
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/app.css') }}" rel="stylesheet">
</head>
<body>
@php
    $u = auth()->user();
    $isSuper = $u->hasRole('super_admin');
    $unread = $u->unreadNotifications()->count();
    $initials = strtoupper(mb_substr($u->firstname, 0, 1) . mb_substr($u->lastname, 0, 1));

    $canBookings = $u->hasPermission('bookings.view_all', 'bookings.view_open', 'bookings.view_own', 'bookings.view_assigned');
    $bookingsLabel = $u->hasPermission('bookings.view_all') ? 'Booking Management'
        : ($u->hasPermission('bookings.view_open', 'bookings.view_assigned') ? 'Job Requests' : 'My Requests');

    // [section => [ [icon, label, url, active?, visible?, badge?] ... ]]
    $menu = [
        'Main' => [
            ['speedometer2', 'Dashboard', route('dashboard'), request()->routeIs('dashboard'), true, null],
            ['plus-circle', 'Booking Request Form', route('bookings.create'), request()->routeIs('bookings.create'),
                $u->hasPermission('bookings.create', 'bookings.create_for_others'), null],
            ['journal-check', $bookingsLabel, route('bookings.index'), request()->routeIs('bookings.*') && !request()->routeIs('bookings.create'), $canBookings, null],
            ['car-front', 'My Vehicles', route('vehicles.index'), request()->routeIs('vehicles.*'), !$isSuper && $u->hasPermission('vehicles.own'), null],
            ['calendar-x', 'My Days Off', route('days-off.index'), request()->routeIs('days-off.*'), !$isSuper && $u->hasPermission('days_off.manage'), null],
        ],
        'Administration' => [
            ['people', 'User Management', route('users.index'), request()->routeIs('users.*'), $u->hasPermission('users.manage'), null],
            ['shield-lock', 'User Types', route('user-types.index'), request()->routeIs('user-types.*'), $u->hasPermission('user_types.manage'), null],
        ],
        'Account' => [
            ['bell', 'Notifications', route('notifications.index'), request()->routeIs('notifications.*'), true, $unread],
            ['person-gear', 'Profile / Settings', route('profile.edit'), request()->routeIs('profile.*'), true, null],
        ],
    ];
@endphp

<div class="sidebar-backdrop" id="sidebarBackdrop"></div>

<aside class="sidebar" id="sidebar" aria-label="Main menu">
    <a class="brand" href="{{ route('dashboard') }}">
        <span class="brand-logo"><i class="bi bi-wrench-adjustable-circle-fill"></i></span>
        <span>Mechanic Booking</span>
    </a>

    <nav class="side-scroll">
        @foreach($menu as $section => $items)
            @php $visible = array_filter($items, fn ($i) => $i[4]); @endphp
            @if(count($visible))
                <div class="side-heading">{{ $section }}</div>
                @foreach($visible as [$icon, $label, $url, $active, $show, $badge])
                    <a href="{{ $url }}" class="side-link {{ $active ? 'active' : '' }}">
                        <i class="bi bi-{{ $icon }}"></i>
                        <span>{{ $label }}</span>
                        @if($badge)<span class="badge bg-danger">{{ $badge }}</span>@endif
                    </a>
                @endforeach
            @endif
        @endforeach
    </nav>

    <div class="side-user">
        <div class="avatar">{{ $initials }}</div>
        <div class="overflow-hidden">
            <div class="name">{{ $u->firstname }} {{ $u->lastname }}</div>
            <div class="role">{{ $u->role_label }}</div>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="logout" title="Log out" aria-label="Log out"><i class="bi bi-box-arrow-right"></i></button>
        </form>
    </div>
</aside>

<div class="app-main">
    <header class="topbar">
        <button class="icon-btn d-lg-none" type="button" data-sidebar-toggle aria-label="Open menu"><i class="bi bi-list"></i></button>
        <h1 class="topbar-title">@yield('title', 'Dashboard')</h1>

        <button class="icon-btn" type="button" id="themeToggle" aria-label="Switch light / dark mode" title="Light / dark mode"><i class="bi bi-moon-stars"></i></button>
        <a class="icon-btn" href="{{ route('notifications.index') }}" aria-label="Notifications" title="Notifications">
            <i class="bi bi-bell"></i>
            @if($unread > 0)<span class="dot">{{ $unread > 9 ? '9+' : $unread }}</span>@endif
        </a>
    </header>

    <main class="app-content">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show d-flex align-items-start gap-2" role="alert">
                <i class="bi bi-check-circle-fill"></i><div class="flex-grow-1">{{ session('success') }}</div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show d-flex align-items-start gap-2" role="alert">
                <i class="bi bi-exclamation-triangle-fill"></i><div class="flex-grow-1">{{ session('error') }}</div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger d-flex align-items-start gap-2" role="alert">
                <i class="bi bi-exclamation-octagon-fill"></i>
                <ul class="mb-0 ps-3">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif

        @yield('content')
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('js/app.js') }}"></script>
</body>
</html>
