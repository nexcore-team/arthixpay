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
    <meta name="theme-color" content="#F4F7F4">
    <link rel="icon" href="{{ asset('img/favicon.svg') }}" type="image/svg+xml">
    <link rel="preload" href="{{ asset('fonts/figtree.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset('fonts/bricolage.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ \App\Support\Assets::url('css/site.css') }}">
    <link rel="stylesheet" href="{{ \App\Support\Assets::url('css/ui.css') }}">
    <link rel="stylesheet" href="{{ \App\Support\Assets::url('css/liquid-glass.css') }}">
    <script src="{{ \App\Support\Assets::url('js/site.js') }}" defer></script>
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
