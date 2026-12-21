{{-- Logo tile for a payment channel. Needs: channel. Optional: big (shows three bank logos for bank payments). --}}
@php $logos = ['fonepay' => ['fonepay'], 'dynamic_qr' => ['fonebizz'], 'esewa' => ['esewa'], 'khalti' => ['khalti'], 'bank' => ($big ?? false) ? ['nabil', 'nicasia', 'globalime'] : null]; @endphp
<i class="app-tile @if (count($logos[$channel] ?? []) > 1) is-stack @endif" aria-hidden="true">
    @if (isset($logos[$channel]))
        @foreach ($logos[$channel] as $logo)
            <img src="{{ asset('img/providers/'.$logo.'.webp') }}" width="64" height="64" alt="">
        @endforeach
    @else
        <x-icon name="bank" />
    @endif
</i>
