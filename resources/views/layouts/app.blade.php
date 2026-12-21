<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'ARTHIXPAY')</title>
    <meta name="description" content="@yield('description', 'Payment infrastructure and API integration for businesses in Nepal.')">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="ARTHIXPAY">
    <meta property="og:title" content="@yield('title', 'ARTHIXPAY')">
    <meta property="og:description" content="@yield('description', 'Payment infrastructure and API integration for businesses in Nepal.')">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta name="theme-color" content="#F7F9FC">
    <link rel="icon" href="{{ asset('img/favicon.svg') }}" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&amp;family=Dancing+Script:wght@600&amp;family=JetBrains+Mono:wght@400;500&amp;display=swap">
    <link rel="preload" href="{{ asset('fonts/big-shoulders-bold.woff') }}" as="font" type="font/woff" crossorigin>
    <link rel="stylesheet" href="{{ asset('css/site.css') }}?v={{ filemtime(public_path('css/site.css')) }}">
    <script src="{{ asset('js/site.js') }}?v={{ filemtime(public_path('js/site.js')) }}" defer></script>
</head>
<body>
    <a class="skip" href="#main">Skip to content</a>
    @include('partials.header')
    <main id="main">
        @yield('content')
    </main>
    @include('partials.footer')
    @include('partials.whatsapp')
</body>
</html>
