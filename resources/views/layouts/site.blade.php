<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('site.name').' · Rooms for rent in Riyadh')</title>
    <meta name="description" content="@yield('description', 'Find vacant rooms, bed spaces and flats in Riyadh. Checked regularly, no sign-up needed.')">
    @stack('meta')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/site.css') }}?v={{ @filemtime(public_path('css/site.css')) }}">
</head>
<body>
<header class="site-header">
    <div class="wrap header-row">
        <a href="{{ route('home') }}" class="brand">{{ config('site.name') }}</a>
        <nav class="header-nav">
            <a class="nav-link" href="{{ route('rooms.index') }}">Browse rooms</a>
            <span class="muted small header-place">Riyadh · KSA</span>
            @if($listRoomUrl = \App\Support\ListRoomLink::url())
                <a class="btn btn-primary btn-small" href="{{ $listRoomUrl }}" target="_blank" rel="noopener nofollow">List your room</a>
            @endif
        </nav>
    </div>
</header>

<main class="wrap">
    @yield('content')
</main>

<footer class="site-footer">
    <div class="wrap muted small">
        <div>© {{ date('Y') }} {{ config('site.name') }} · Riyadh, Saudi Arabia</div>
        @if($listRoomUrl = \App\Support\ListRoomLink::url())
            <div class="footer-links">Have a room to rent out? <a href="{{ $listRoomUrl }}" target="_blank" rel="noopener nofollow">Message us on WhatsApp</a></div>
        @endif
    </div>
</footer>

@stack('after')
<script src="{{ asset('js/site.js') }}?v={{ @filemtime(public_path('js/site.js')) }}" defer></script>
</body>
</html>