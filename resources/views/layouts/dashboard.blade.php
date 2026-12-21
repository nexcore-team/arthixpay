@php
    $menu = [
        ['dashboard', 'Dashboard', 'grid'],
        ['app.keys', 'API Credentials', 'key'],
        ['app.gateways', 'Payment Gateway', 'bank'],
        ['app.wallet', 'Wallet Ledger', 'wallet'],
        ['app.transactions', 'Transactions', 'swap'],
        ['app.subscription', 'Subscription and Fees', 'receipt'],
        ['app.team', 'Team Management', 'users'],
        ['app.verification', 'Business Verification', 'shield'],
        ['app.docs', 'Developer Documentation', 'book'],
        ['app.services', 'Explore Services', 'compass'],
    ];
    $states = ['none' => 'Not verified', 'review' => 'In review', 'approved' => 'Verified', 'rejected' => 'Needs a change'];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>@yield('title') | ARTHIXPAY</title>
    <meta name="robots" content="noindex">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#F8F7FF">
    <link rel="icon" href="{{ asset('img/favicon.svg') }}" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&amp;family=JetBrains+Mono:wght@400;500&amp;display=swap">
    <link rel="stylesheet" href="{{ asset('css/site.css') }}?v={{ filemtime(public_path('css/site.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/tabbar.css') }}?v={{ filemtime(public_path('css/tabbar.css')) }}">
    <script src="{{ asset('js/site.js') }}?v={{ filemtime(public_path('js/site.js')) }}" defer></script>
    <script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}" defer></script>
</head>
<body>
<div class="app">
    <a class="skip" href="#main">Skip to content</a>

    <div class="app-bar">
        <a class="app-logo" href="{{ route('dashboard') }}" aria-label="ARTHIXPAY dashboard"><span><img src="{{ asset('img/logo.svg') }}" width="26" height="26" alt=""></span>ARTHIXPAY</a>
        <button type="button" data-menu aria-expanded="false"><x-icon name="menu" /><span>Menu</span></button>
    </div>

    <aside class="app-side">
        <a class="app-logo" href="{{ route('dashboard') }}" aria-label="ARTHIXPAY dashboard"><span><img src="{{ asset('img/logo.svg') }}" width="26" height="26" alt=""></span>ARTHIXPAY</a>
        <nav aria-label="Dashboard">
            @foreach ($menu as $item)
                <a href="{{ route($item[0]) }}" @if (request()->routeIs($item[0])) aria-current="page" @endif><x-icon :name="$item[2]" />{{ $item[1] }}</a>
            @endforeach
        </nav>
        <div class="app-side-foot">
            <nav aria-label="Account">
                <a href="{{ route('app.profile') }}" @if (request()->routeIs('app.profile')) aria-current="page" @endif><x-icon name="user" />Profile Settings</a>
                @if (auth()->user()?->isPlatformAdmin())
                    <a href="{{ route('admin.overview') }}"><x-icon name="shield" />Admin panel</a>
                @endif
            </nav>
            <form method="post" action="{{ route('logout') }}" data-signout>
                @csrf
                <button type="submit"><x-icon name="logout" />Sign Out</button>
            </form>
        </div>
    </aside>

    <div class="app-page">
        <header class="app-top">
            <div>
                <h1>@yield('title')</h1>
                <p>@yield('lead')</p>
            </div>
            <a class="app-who" href="{{ route('app.verification') }}">
                <i aria-hidden="true">{{ \App\Support\Format::initials($business->name) }}</i>
                <span><b>{{ $business->name }}</b><small class="is-{{ $business->verification }}">{{ $states[$business->verification] }}</small></span>
            </a>
        </header>

        <main id="main">
            @if (session('status'))
                <p class="app-flash" role="status"><x-icon name="check" />{{ session('status') }}</p>
            @endif
            @if ($business->balance() <= 0)
                <p class="app-flash is-bad" role="alert"><x-icon name="alert" /><span><b>Please Refill Your ARTHIXPAY Wallet To Generate QR.</b> Your wallet is empty, so no QR can be made and your customers see this message at checkout. <a href="{{ route('app.wallet') }}">Add money to your wallet</a></span></p>
            @endif
            @yield('content')
        </main>
    </div>
</div>
@include('app.partials.tabbar')
@include('partials.whatsapp')
</body>
</html>
