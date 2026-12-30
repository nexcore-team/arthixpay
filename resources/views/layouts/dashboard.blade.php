@php
    $standalone = [
        ['dashboard', 'Dashboard', 'grid'],
        ['app.wallet', 'Wallet Ledger', 'wallet'],
    ];
    $menu = [
        'Payments' => [
            'icon' => 'swap',
            'items' => [
                ['app.payment-links', 'Payment Links', 'link'],
                ['app.transactions', 'Transactions', 'swap'],
                ['app.gateways', 'Payment Gateway', 'bank'],
            ],
        ],
        'Developers' => [
            'icon' => 'key',
            'items' => [
                ['app.keys', 'API Credentials', 'key'],
                ['app.webhook.logs', 'Webhook Log', 'webhook'],
                ['app.docs', 'Developer Documentation', 'book'],
            ],
        ],
        'Services' => [
            'icon' => 'receipt',
            'items' => [
                ['app.subscription', 'Subscription and Fees', 'receipt'],
                ['app.team', 'Team Management', 'users'],
                ['app.verification', 'Business Verification', 'shield'],
                ['app.services', 'Explore Services', 'compass'],
            ],
        ],
        'Account' => [
            'icon' => 'user',
            'items' => [
                ['app.profile', 'Profile Settings', 'user'],
            ],
        ],
    ];
    if (auth()->user()?->isPlatformAdmin()) {
        $menu['Account']['items'][] = ['admin.overview', 'Admin panel', 'shield'];
    }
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
    <meta name="theme-color" content="#F4F7F4">
    <link rel="icon" href="{{ asset('img/favicon.svg') }}" type="image/svg+xml">
    <link rel="preload" href="{{ asset('fonts/figtree.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset('fonts/bricolage.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ \App\Support\Assets::url('css/site.css') }}">
    <link rel="stylesheet" href="{{ \App\Support\Assets::url('css/app.css') }}">
    <link rel="stylesheet" href="{{ \App\Support\Assets::url('css/tabbar.css') }}">
    <link rel="stylesheet" href="{{ \App\Support\Assets::url('css/ui.css') }}">
    <link rel="stylesheet" href="{{ \App\Support\Assets::url('css/liquid-glass.css') }}">
    <script src="{{ \App\Support\Assets::url('js/site.js') }}" defer></script>
    <script src="{{ \App\Support\Assets::url('js/app.js') }}" defer></script>
</head>
<body>
<div class="app">
    <a class="skip" href="#main">Skip to content</a>

    <div class="app-bar">
        <a class="app-logo" href="{{ route('dashboard') }}" aria-label="ARTHIXPAY dashboard"><img src="{{ asset('img/logo.svg') }}" width="34" height="34" alt=""><b>ARTHIX<em>PAY</em></b></a>
        <button type="button" data-menu aria-expanded="false"><x-icon name="menu" /><span>Menu</span></button>
    </div>

    <aside class="app-side">
        <a class="app-logo" href="{{ route('dashboard') }}" aria-label="ARTHIXPAY dashboard"><img src="{{ asset('img/logo.svg') }}" width="34" height="34" alt=""><b>ARTHIX<em>PAY</em></b></a>
        <nav class="side-groups" aria-label="Dashboard navigation">
            @foreach ($standalone as $item)
                <a class="side-direct" href="{{ route($item[0]) }}" @if (request()->routeIs($item[0])) aria-current="page" @endif>
                    <i class="side-ico"><x-icon :name="$item[2]" /></i><span>{{ $item[1] }}</span>
                </a>
            @endforeach
            @foreach ($menu as $group => $config)
                @php
                    $groupId = 'side-group-'.\Illuminate\Support\Str::slug($group);
                    $groupActive = collect($config['items'])->contains(fn ($item) => request()->routeIs($item[0].'*'));
                @endphp
                <section class="side-accordion {{ $groupActive ? 'is-open' : '' }}">
                    <button type="button" class="side-group-toggle" data-side-accordion data-panel="{{ $groupId }}" aria-expanded="{{ $groupActive ? 'true' : 'false' }}">
                        <i class="side-ico"><x-icon :name="$config['icon']" /></i>
                        <span>{{ $group }}</span>
                        <span class="side-chevron"><x-icon name="arrow" /></span>
                    </button>
                    <div class="side-submenu" id="{{ $groupId }}" aria-hidden="{{ $groupActive ? 'false' : 'true' }}" @if (! $groupActive) inert @endif>
                        @foreach ($config['items'] as $item)
                            <a href="{{ route($item[0]) }}" @if (request()->routeIs($item[0].'*')) aria-current="page" @endif>
                                <i class="side-sub-dot"></i><span>{{ $item[1] }}</span>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endforeach
        </nav>
        <div class="app-side-foot">
            <form method="post" action="{{ route('logout') }}" data-signout>
                @csrf
                <button type="submit"><i class="side-ico"><x-icon name="logout" /></i><span>Sign Out</span></button>
            </form>
        </div>
    </aside>

    <div class="app-page">
        <header class="app-top">
            <div>
                <h1>@yield('title')</h1>
                <p>@yield('lead')</p>
            </div>
            <div class="app-top-end">
            <a class="app-wallet-chip" href="{{ route('app.wallet') }}" title="Wallet balance"><x-icon name="wallet" /><span>Wallet</span><b>{{ \App\Support\Format::rupees($business->balance(), false) }}</b></a>
            <a class="app-who" href="{{ route('app.verification') }}">
                <i aria-hidden="true">{{ \App\Support\Format::initials($business->name) }}</i>
                <span><b>{{ $business->name }}</b><small class="is-{{ $business->verification }}">{{ $states[$business->verification] }}</small></span>
            </a>
            </div>
        </header>

        <main id="main">
            @if (session('status'))
                <p class="app-flash" role="status"><x-icon name="check" />{{ session('status') }}</p>
            @endif
            @if ($errors->any())
                <p class="app-flash is-bad" role="alert"><x-icon name="alert" /><span>{{ $errors->first() }}</span></p>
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
