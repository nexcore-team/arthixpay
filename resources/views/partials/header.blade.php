<header class="site-header">
    <div class="wrap header-row">
        @include('partials.logo')

        <button class="menu-button" type="button" aria-expanded="false" aria-controls="site-nav">
            <x-icon name="menu" />
            <span>Menu</span>
        </button>

        <nav class="site-nav" id="site-nav" aria-label="Main">
            <div class="nav-links">
                <a href="{{ route('home') }}#product">Product</a>
                <a href="{{ route('home') }}#developers">Developers</a>
                <a href="{{ route('home') }}#solutions">Solutions</a>
                <a href="{{ route('demo') }}" @if (request()->routeIs('demo')) aria-current="page" @endif>Live Demo<i class="nav-live" aria-hidden="true"></i></a>
                <a href="{{ route('home') }}#pricing">Pricing</a>
                <a href="{{ route('faq') }}" @if (request()->routeIs('faq')) aria-current="page" @endif>FAQ</a>
                <a href="{{ route('docs') }}" @if (request()->routeIs('docs')) aria-current="page" @endif>Docs</a>
            </div>
            <div class="nav-actions">
                <a href="{{ route('contact') }}" @if (request()->routeIs('contact')) aria-current="page" @endif>Contact</a>
                @auth
                    <a class="button button-primary button-small" href="{{ route('dashboard') }}">Dashboard</a>
                @else
                    <a href="{{ route('login') }}">Sign in</a>
                    <a class="button button-primary button-small" href="{{ route('register') }}">Sign up</a>
                @endauth
            </div>
        </nav>
    </div>
</header>
