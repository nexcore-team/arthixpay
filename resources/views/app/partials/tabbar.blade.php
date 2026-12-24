{{-- Bottom navigation for phones only (hidden above 700px by css/tabbar.css). Plain links, no JavaScript needed. --}}
@php
    $tabs = [
        ['dashboard', 'Home', 'grid', ['dashboard']],
        ['app.transactions', 'Payments', 'swap', ['app.transactions', 'app.payment-links', 'app.payment-links.create']],
        ['app.gateways', 'Gateway', 'bank', ['app.gateways']],
        ['app.keys', 'Developer', 'code', ['app.keys', 'app.docs']],
        ['app.profile', 'Profile', 'user', ['app.profile', 'app.team', 'app.verification']],
    ];
@endphp
<nav class="tabbar" aria-label="Quick navigation">
    @foreach ($tabs as $tab)
        @php $on = request()->routeIs(...$tab[3]); @endphp
        <a href="{{ route($tab[0]) }}" @if ($on) aria-current="page" @endif>
            <span class="tabbar-icon"><x-icon :name="$tab[2]" /></span>
            <span class="tabbar-label">{{ $tab[1] }}</span>
        </a>
    @endforeach
</nav>
<script>
    // Very low-end phones get a solid bar instead of the blur, so scrolling stays smooth.
    (function () {
        var n = navigator, m = n.deviceMemory, c = n.hardwareConcurrency;
        if ((m && m <= 2) || (c && c <= 4 && m && m <= 3) || (n.connection && n.connection.saveData)) {
            document.documentElement.classList.add('tabbar-lite');
        }
    })();
</script>
