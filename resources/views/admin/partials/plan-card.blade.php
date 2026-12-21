{{-- One plan change request. Needs: b --}}
@php
    $plans = collect(\App\Support\Plans::all())->keyBy('id');
    $owner = $b->members->first();
@endphp
<li class="adm-item">
    <div>
        <a class="adm-name" href="{{ route('admin.client', $b) }}">{{ $b->name }}</a>
        <small>{{ $plans[$b->plan]['name'] ?? $b->plan }} → <b>{{ $plans[$b->requested_plan]['name'] ?? $b->requested_plan }}</b>
            @if (($plans[$b->requested_plan]['monthly'] ?? 0) > 0) (Rs {{ number_format($plans[$b->requested_plan]['monthly']) }}/month from the wallet) @endif</small>
        <small>{{ $owner?->email }}</small>
    </div>
    <form class="adm-actions" method="post" action="{{ route('admin.plan', $b) }}">
        @csrf
        <button class="app-button is-main" name="action" value="approve">Approve</button>
        <button class="app-button" name="action" value="dismiss">Dismiss</button>
    </form>
</li>
