{{-- Moving strip of Fonepay and bank apps. Provider list is configured in config/arthixpay.php. --}}
@php($providers = config('arthixpay.providers', []))
@if ($providers !== [])
<div class="provider-strip" role="region" aria-labelledby="provider-title">
    <p class="provider-title" id="provider-title">Fonepay QR and bank apps</p>
    <div class="provider-window" tabindex="0" role="group" aria-label="List of Fonepay and bank apps">
        <div class="provider-track">
            {{-- The list is printed twice so the movement has no gap. Screen readers get it once. --}}
            @foreach (['false', 'true'] as $isCopy)
                <ul aria-hidden="{{ $isCopy }}">
                    @foreach ($providers as $provider)
                        <li>
                            <img src="{{ asset('img/providers/'.$provider['logo'].'.webp') }}" width="54" height="54" alt="" decoding="async">
                            <span>{{ $provider['name'] }}</span>
                        </li>
                    @endforeach
                </ul>
            @endforeach
        </div>
    </div>
</div>
@endif
