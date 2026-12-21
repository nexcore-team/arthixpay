<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') | ARTHIXPAY</title>
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#FFFFFF">
    <link rel="icon" href="{{ asset('img/favicon.svg') }}" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&amp;family=JetBrains+Mono:wght@400;500&amp;display=swap">
    <link rel="stylesheet" href="{{ asset('css/site.css') }}?v={{ filemtime(public_path('css/site.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}?v={{ filemtime(public_path('css/auth.css')) }}">
    <script src="{{ asset('js/auth.js') }}?v={{ filemtime(public_path('js/auth.js')) }}" defer></script>
</head>
<body>
    <main id="main">
        <div class="auth">
            <section class="auth-panel">
                <div class="auth-top">@include('partials.logo')</div>
                <div class="auth-box">
                    @yield('content')
                </div>
                <p class="auth-legal"><a href="{{ route('terms') }}">Terms</a><a href="{{ route('privacy') }}">Privacy</a><a href="{{ route('contact') }}">Contact us</a></p>
            </section>
            @include('auth.partials.showcase')
        </div>
    </main>
    @include('partials.whatsapp')
</body>
</html>
