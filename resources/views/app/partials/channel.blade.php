{{-- Logo tile for a payment channel. Needs: channel. Optional: big (shows three bank logos for bank payments). --}}
@php $logos = ['fonepay' => ['fonepay'], 'dynamic_qr' => ['fonebizz'], 'esewa' => ['esewa'], 'khalti' => ['khalti'], 'bank' => ($big ?? false) ? ['nabil', 'nicasia', 'globalime'] : null]; @endphp
<i class="app-tile @if (count($logos[$channel] ?? []) > 1) is-stack @endif" aria-hidden="true">
    @if (isset($logos[$channel]))
        @foreach ($logos[$channel] as $logo)
            <img src="{{ asset('img/providers/'.$logo.'.webp') }}" width="64" height="64" alt="">
        @endforeach
    @elseif ($channel === 'bank')
        <svg viewBox="0 0 48 48" width="28" height="28" fill="none" aria-hidden="true">
            <path d="M5 17.5 24 7l19 10.5v3H5v-3Z" fill="#167D75"/>
            <path d="M9 23h4v14H9zm13 0h4v14h-4zm13 0h4v14h-4z" fill="#123C4A"/>
            <path d="M6 39h36v3H6z" fill="#167D75"/>
        </svg>
    @else
        <x-icon name="bank" />
    @endif
</i>
