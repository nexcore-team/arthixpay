@php
    $menu = [
        ['admin.overview', 'Overview', 'grid'],
        ['admin.approvals', 'Needs attention', 'bell'],
        ['admin.clients', 'Clients', 'store'],
        ['admin.providers', 'Providers', 'bank'],
        ['admin.plans', 'Plans & pricing', 'receipt'],
        ['admin.users', 'Users', 'users'],
    ];
    $attention = \App\Models\Business::query()->where('verification', 'review')->count()
        + \App\Models\Business::query()->whereNotNull('requested_plan')->count();
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') | ARTHIXPAY Admin</title>
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#081522">
    <link rel="icon" href="{{ asset('img/favicon.svg') }}" type="image/svg+xml">
    <link rel="preload" href="{{ asset('fonts/figtree.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset('fonts/bricolage.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('css/site.css') }}?v={{ filemtime(public_path('css/site.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/ui.css') }}?v={{ filemtime(public_path('css/ui.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/liquid-glass.css') }}?v={{ filemtime(public_path('css/liquid-glass.css')) }}">
    <script src="{{ asset('js/site.js') }}?v={{ filemtime(public_path('js/site.js')) }}" defer></script>
    <script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}" defer></script>
</head>
<body class="is-admin">
<div class="app">
    <a class="skip" href="#main">Skip to content</a>

    <div class="app-bar">
        <a class="app-logo" href="{{ route('admin.overview') }}"><span><img src="{{ asset('img/logo.svg') }}" width="26" height="26" alt=""></span>ARTHIXPAY Admin</a>
        <button type="button" data-menu aria-expanded="false"><x-icon name="menu" /><span>Menu</span></button>
    </div>

    <aside class="app-side">
        <a class="app-logo" href="{{ route('admin.overview') }}"><span><img src="{{ asset('img/logo.svg') }}" width="26" height="26" alt=""></span>ARTHIXPAY Admin</a>
        <nav aria-label="Admin">
            @foreach ($menu as $item)
                <a href="{{ route($item[0]) }}" @if (request()->routeIs($item[0].'*')) aria-current="page" @endif><x-icon :name="$item[2]" />{{ $item[1] }}
                    @if ($item[0] === 'admin.approvals' && $attention > 0)<b class="adm-count" aria-label="{{ $attention }} waiting">{{ $attention }}</b>@endif
                </a>
            @endforeach
        </nav>
        <div class="app-side-foot">
            <nav aria-label="Account">
                <a href="{{ route('dashboard') }}"><x-icon name="arrow" />My dashboard</a>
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
            <div class="adm-who" aria-label="Verified ARTHIXPAY platform administrator">
                <x-icon name="shield" />
                <span class="adm-who-copy">
                    <b>Verified platform admin</b>
                    <small title="{{ auth()->user()->email }}">{{ auth()->user()->email }}</small>
                </span>
                <span class="adm-who-state"><x-icon name="check" />Verified</span>
            </div>
        </header>

        <main id="main">
            @if (session('status'))
                <p class="app-flash" role="status"><x-icon name="check" />{{ session('status') }}</p>
            @endif
            @if ($errors->any())
                <p class="app-flash is-bad" role="alert"><x-icon name="alert" />{{ $errors->first() }}</p>
            @endif
            @yield('content')
        </main>
    </div>
</div>
</body>
</html>
