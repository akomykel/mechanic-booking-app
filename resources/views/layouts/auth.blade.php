<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#4f46e5">
    <title>@yield('title') · Mechanic Booking</title>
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
    
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<div class="auth-wrap">
    <section class="auth-hero">
        <span class="brand-logo"><i class="bi bi-wrench-adjustable-circle-fill"></i></span>
        <h1>Book a trusted mechanic,<br>without the waiting around.</h1>
        <ul class="list-unstyled fs-6 mb-0">
            <li><i class="bi bi-geo-alt-fill me-2"></i>Find the mechanic nearest to youuuuu</li>
            <li><i class="bi bi-calendar2-check-fill me-2"></i>See the day and time before they arrive</li>
            <li><i class="bi bi-bell-fill me-2"></i>Get notified at every step</li>
            <li><i class="bi bi-star-fill me-2"></i>Rate the service when it's done</li>
        </ul>
    </section>

    <section class="auth-panel">
        <div class="auth-card @yield('card-class')">
            <a class="brand d-lg-none px-0 mb-3 text-body" href="{{ route('login') }}">
                <span class="brand-logo"><i class="bi bi-wrench-adjustable-circle-fill"></i></span><span>Mechanic Booking</span>
            </a>
            @yield('content')
        </div>
    </section>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
