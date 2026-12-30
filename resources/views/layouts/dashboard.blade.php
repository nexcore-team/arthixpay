@php
    $dashboardMode = (string) request()->query('mode', 'live');
    if (! in_array($dashboardMode, ['live', 'test'], true)) {
        $dashboardMode = 'live';
    }
    $nextDashboardMode = $dashboardMode === 'test' ? 'live' : 'test';
    $menu = [
        'Payments' => [
            'icon' => 'swap',
            'items' => [
                ['app.payment-links', 'Payment Links', 'link'],
                ['app.transactions', 'Transactions', 'swap'],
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
    <meta name="theme-color" content="#EAF0EC">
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
    <link rel="stylesheet" href="{{ \App\Support\Assets::url('css/ui.css') }}">
    <link rel="stylesheet" href="{{ \App\Support\Assets::url('css/liquid-glass.css') }}">
    <script src="{{ \App\Support\Assets::url('js/site.js') }}" defer></script>
    <script src="{{ \App\Support\Assets::url('js/app.js') }}" defer></script>
</head>
<body>
<div class="app">
    <a class="skip" href="#main">Skip to content</a>

    <div class="app-mobile-mode {{ $dashboardMode === 'test' ? 'is-test' : 'is-live' }}" aria-label="Payment mode">
        <span class="app-mobile-mode-badge">{{ $dashboardMode === 'live' ? 'LIVE' : 'TEST' }}</span>
        <span class="app-mobile-mode-copy"><strong>{{ $dashboardMode === 'live' ? 'Live mode' : 'Test mode' }}</strong><small>{{ $dashboardMode === 'live' ? 'Real payment activity' : 'Simulated payments only' }}</small></span>
        <a class="app-mobile-mode-action" href="{{ route('dashboard', ['mode' => $nextDashboardMode]) }}">{{ $dashboardMode === 'live' ? 'Go test' : 'Go live' }}</a>
    </div>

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

        <div class="app-drawer-actions">
            <a class="app-drawer-new-link" href="{{ route('app.payment-links') }}#pl-create"><x-icon name="plus" />New payment link</a>
            <a class="app-drawer-wallet" href="{{ route('app.wallet') }}"><x-icon name="wallet" /><span><small>Wallet balance</small><b>{{ \App\Support\Format::rupees($business->balance(), false) }}</b></span><x-icon name="arrow" /></a>
        </div>

        <nav class="side-groups" aria-label="Dashboard navigation">
            <p class="side-section-heading">WORKSPACE</p>
            <form class="side-mode-form" method="get" action="{{ route('dashboard') }}">
                @if (request()->filled('range'))<input type="hidden" name="range" value="{{ request()->query('range') }}">@endif
                @if (request()->filled('from'))<input type="hidden" name="from" value="{{ request()->query('from') }}">@endif
                @if (request()->filled('to'))<input type="hidden" name="to" value="{{ request()->query('to') }}">@endif
                <input type="hidden" name="mode" value="{{ $nextDashboardMode }}">
                <button class="side-mode-toggle" type="submit" role="switch" aria-checked="{{ $dashboardMode === 'test' ? 'true' : 'false' }}" aria-label="Test mode {{ $dashboardMode === 'test' ? 'on' : 'off' }}" title="Switch to {{ $nextDashboardMode }} mode">
                    <i class="side-ico"><x-icon name="flask" /></i>
                    <span class="side-mode-label">Test mode</span>
                    <span class="side-switch-track" aria-hidden="true"><span></span></span>
                </button>
            </form>
            <a class="side-direct" href="{{ route('dashboard', ['mode' => $dashboardMode]) }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif>
                <i class="side-ico"><x-icon name="grid" /></i><span>Overview</span>
            </a>
            <a class="side-direct" href="{{ route('app.wallet', ['mode' => $dashboardMode]) }}" @if (request()->routeIs('app.wallet*')) aria-current="page" @endif>
                <i class="side-ico"><x-icon name="wallet" /></i><span>Wallet</span>
            </a>
            <a class="side-direct" href="{{ route('app.gateways', ['mode' => $dashboardMode]) }}" @if (request()->routeIs('app.gateways*')) aria-current="page" @endif>
                <i class="side-ico"><x-icon name="bank" /></i><span>Gateway</span>
            </a>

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
                            <a href="{{ route($item[0], ['mode' => $dashboardMode]) }}" @if (request()->routeIs($item[0].'*')) aria-current="page" @endif>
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
    <button class="app-drawer-backdrop" type="button" data-menu-close aria-label="Close navigation"></button>

    <div class="app-page">
        <header class="app-top">
            <div class="app-top-heading"><h1>@yield('title')</h1><p>@yield('lead')</p></div>
            <div class="app-top-tools">
                <div class="app-top-left">
                    <button class="app-mobile-menu-button" type="button" data-menu aria-expanded="false" aria-label="Open navigation" title="Open navigation"><x-icon name="menu" /></button>
                    <form class="app-top-search" method="get" action="{{ route('app.transactions') }}" role="search">
                        <label class="app-top-search-trigger" for="app-global-search"><x-icon name="search" /></label>
                        <input id="app-global-search" type="search" name="q" placeholder="Search payments..." aria-label="Search payments"><kbd>Ctrl K</kbd>
                    </form>
                </div>
                <div class="app-top-right">
                    <a class="app-top-new-link" href="{{ route('app.payment-links') }}#pl-create"><x-icon name="plus" /><span>New payment link</span></a>
                    <button class="app-top-icon-button" type="button" data-theme-toggle aria-pressed="false" aria-label="Switch to dark theme" title="Switch theme"><x-icon name="moon" /><x-icon name="sun" /></button>
                    <a class="app-top-icon-button" href="{{ route('app.docs') }}" aria-label="Help and documentation" title="Help"><x-icon name="book" /></a>
                    <a class="app-top-icon-button app-notification-button" href="{{ route('app.transactions', ['status' => 'review']) }}" aria-label="{{ $notificationCount }} payments need review" title="Payments needing review"><x-icon name="bell" />@if ($notificationCount > 0)<span>{{ $notificationCount > 99 ? '99+' : $notificationCount }}</span>@endif</a>
                    <a class="app-top-icon-button app-settings-button" href="{{ route('app.profile') }}" aria-label="Settings" title="Settings"><x-icon name="settings" /></a>
                    <a class="app-wallet-chip" href="{{ route('app.wallet') }}" title="Wallet balance"><x-icon name="wallet" /><span>Wallet</span><b>{{ \App\Support\Format::rupees($business->balance(), false) }}</b></a>
                    <details class="app-top-dropdown app-avatar-dropdown">
                        <summary aria-label="Open account menu for {{ auth()->user()->name }}"><i>{{ \App\Support\Format::initials(auth()->user()->name) }}</i></summary>
                        <div class="app-top-dropdown-panel">
                            <a href="{{ route('app.profile') }}"><x-icon name="user" />Profile settings</a>
                            <a href="{{ route('app.wallet') }}"><x-icon name="wallet" />Wallet ledger</a>
                            <form method="post" action="{{ route('logout') }}" data-signout>@csrf<button type="submit"><x-icon name="logout" />Sign out</button></form>
                        </div>
                    </details>
                </div>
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
@include('partials.whatsapp')
</body>
</html>
