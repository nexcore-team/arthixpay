@php
    $menu = [
        ['label' => 'OVERVIEW', 'items' => [
            ['dashboard', 'Dashboard', 'grid'],
        ]],
        ['label' => 'PAYMENTS', 'items' => [
            ['app.transactions', 'Transactions', 'swap'],
            ['app.wallet', 'Wallet Ledger', 'wallet'],
            ['app.gateways', 'Payment Gateway', 'bank'],
        ]],
        ['label' => 'DEVELOPERS', 'items' => [
            ['app.keys', 'API Credentials', 'key'],
            ['app.docs', 'Developer Documentation', 'book'],
            ['app.services', 'Explore Services', 'compass'],
        ]],
        ['label' => 'BUSINESS', 'items' => [
            ['app.verification', 'Business Verification', 'shield'],
            ['app.subscription', 'Subscription and Fees', 'receipt'],
            ['app.team', 'Team Management', 'users'],
        ]],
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
    <meta name="theme-color" content="#211B3B">
    <link rel="icon" href="{{ asset('img/favicon.svg') }}" type="image/svg+xml">
    <link rel="preload" href="{{ asset('fonts/big-shoulders-bold.woff') }}" as="font" type="font/woff" crossorigin>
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
            @foreach ($menu as $group)
                <div class="app-nav-group">
                    <p class="app-nav-label">{{ $group['label'] }}</p>
                    @foreach ($group['items'] as $item)
                        <a href="{{ route($item[0]) }}" @if (request()->routeIs($item[0])) aria-current="page" @endif><x-icon :name="$item[2]" />{{ $item[1] }}</a>
                    @endforeach
                </div>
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
            @if (isset($balance) ? $balance <= 0 : $business->balance() <= 0)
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
