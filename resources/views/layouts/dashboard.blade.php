@php
    $standalone = [
        ['dashboard', 'Dashboard', 'grid'],
    ];
    $menu = [
        'Payments' => [
            'icon' => 'swap',
            'items' => [
                ['app.payment-links', 'Payment Links', 'link'],
                ['app.transactions', 'Transactions', 'swap'],
                ['app.gateways', 'Payment Gateway', 'bank'],
                ['app.wallet', 'Wallet Ledger', 'wallet'],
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
        'Business' => [
            'icon' => 'briefcase',
            'items' => [
                ['app.subscription', 'Subscription and Fees', 'receipt'],
                ['app.team', 'Team Management', 'users'],
                ['app.verification', 'Business Verification', 'shield'],
                ['app.services', 'Explore Services', 'compass'],
            ],
        ],
    ];
    $states = ['none' => 'Not verified', 'review' => 'In review', 'approved' => 'Verified', 'rejected' => 'Needs a change'];
    $notificationCount = isset($notificationCount)
        ? (int) $notificationCount
        : $business->transactions()->where('status', 'review')->count();
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>@yield('title') | ARTHIXPAY</title>
    <meta name="robots" content="noindex">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#F4F7F2">
    <link rel="icon" href="{{ asset('img/favicon.svg') }}" type="image/svg+xml">
    <link rel="preload" href="{{ asset('fonts/figtree.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset('fonts/bricolage.woff2') }}" as="font" type="font/woff2" crossorigin>
    <script>
        try {
            if (localStorage.getItem('arthixpay-dashboard-theme') === 'dark') {
                document.documentElement.dataset.dashboardTheme = 'dark';
            }
        } catch (_) {}
    </script>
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

        <a class="app-project-switch" href="{{ route('app.profile') }}" aria-label="Current project: {{ $business->name }}. Open project settings.">
            <span class="app-project-mark"><x-icon name="briefcase" /></span>
            <span class="app-project-copy"><small>CURRENT PROJECT</small><b>{{ $business->name }}</b><em>{{ $business->code }}</em></span>
            <x-icon name="arrow" />
        </a>

        <nav class="side-groups" aria-label="Dashboard navigation">
            <p class="side-section-heading">WORKSPACE</p>
            @foreach ($standalone as $item)
                <a class="side-direct" href="{{ route($item[0]) }}" @if (request()->routeIs($item[0])) aria-current="page" @endif>
                    <i class="side-ico"><x-icon :name="$item[2]" /></i><span>{{ $item[1] }}</span>
                </a>
            @endforeach

            <p class="side-section-heading">OPERATIONS</p>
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

            @if (auth()->user()?->isPlatformAdmin())
                <a class="side-direct side-admin-link" href="{{ route('admin.overview') }}"><i class="side-ico"><x-icon name="shield" /></i><span>Admin panel</span></a>
            @endif
        </nav>

        <div class="app-side-foot">
            <a class="app-sidebar-user" href="{{ route('app.profile') }}">
                <i>{{ \App\Support\Format::initials(auth()->user()->name) }}</i>
                <span><b>{{ auth()->user()->name }}</b><small>{{ auth()->user()->email }}</small></span>
                <x-icon name="arrow" />
            </a>
            <form method="post" action="{{ route('logout') }}" data-signout>
                @csrf
                <button type="submit"><i class="side-ico"><x-icon name="logout" /></i><span>Sign Out</span></button>
            </form>
        </div>
    </aside>

    <div class="app-page">
        <header class="app-top">
            <div class="app-top-heading">
                <h1>@yield('title')</h1>
                <p>@yield('lead')</p>
            </div>
            <div class="app-top-tools">
                <form class="app-top-search" method="get" action="{{ route('app.transactions') }}" role="search">
                    <x-icon name="search" />
                    <input id="app-global-search" type="search" name="q" placeholder="Search payments..." aria-label="Search payments">
                    <kbd>Ctrl K</kbd>
                </form>
                <a class="app-top-new-link" href="{{ route('app.payment-links') }}#pl-create"><x-icon name="plus" /><span>New payment link</span></a>
                <button class="app-top-icon-button" type="button" data-theme-toggle aria-pressed="false" aria-label="Switch to dark theme" title="Switch theme"><x-icon name="moon" /><x-icon name="sun" /></button>
                <details class="app-top-dropdown app-grid-dropdown">
                    <summary aria-label="Open app shortcuts" title="Quick links"><x-icon name="grid" /></summary>
                    <div class="app-top-dropdown-panel">
                        <b>Quick links</b>
                        <a href="{{ route('app.payment-links') }}"><x-icon name="link" />Payment links</a>
                        <a href="{{ route('app.transactions') }}"><x-icon name="swap" />Transactions</a>
                        <a href="{{ route('app.gateways') }}"><x-icon name="bank" />Payment gateway</a>
                        <a href="{{ route('app.keys') }}"><x-icon name="key" />API credentials</a>
                    </div>
                </details>
                <a class="app-top-icon-button" href="{{ route('app.docs') }}" aria-label="Help and documentation" title="Help"><x-icon name="book" /></a>
                <a class="app-top-icon-button app-notification-button" href="{{ route('app.transactions', ['status' => 'review']) }}" aria-label="{{ $notificationCount }} payments need review" title="Payments needing review">
                    <x-icon name="bell" />
                    @if ($notificationCount > 0)<span>{{ $notificationCount > 99 ? '99+' : $notificationCount }}</span>@endif
                </a>
                <a class="app-top-icon-button" href="{{ route('app.profile') }}" aria-label="Settings" title="Settings"><x-icon name="settings" /></a>
                <a class="app-wallet-chip" href="{{ route('app.wallet') }}" title="Wallet balance"><x-icon name="wallet" /><span>Wallet</span><b>{{ \App\Support\Format::rupees($business->balance(), false) }}</b></a>
                <details class="app-top-dropdown app-avatar-dropdown">
                    <summary aria-label="Open account menu">
                        <i>{{ \App\Support\Format::initials(auth()->user()->name) }}</i>
                        <span><b>{{ auth()->user()->name }}</b><small>{{ $business->name }}</small></span>
                        <x-icon name="arrow" />
                    </summary>
                    <div class="app-top-dropdown-panel">
                        <a href="{{ route('app.profile') }}"><x-icon name="user" />Profile settings</a>
                        <a href="{{ route('app.wallet') }}"><x-icon name="wallet" />Wallet ledger</a>
                        <form method="post" action="{{ route('logout') }}" data-signout>@csrf<button type="submit"><x-icon name="logout" />Sign out</button></form>
                    </div>
                </details>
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
