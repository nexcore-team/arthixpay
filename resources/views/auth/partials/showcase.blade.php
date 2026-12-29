{{-- The dark side panel. The dashboard is a drawing with sample figures: no real data is loaded. --}}
@php
    $rows = [
        ['icon' => 'qr', 'logo' => 'img/providers/fonepay.webp', 'title' => 'Order 1042', 'detail' => 'Fonepay QR, just now', 'amount' => '2,499', 'settled' => false],
        ['icon' => 'bank', 'title' => 'Invoice 318', 'detail' => 'Bank transfer, 6 min ago', 'amount' => '8,750', 'settled' => true],
        ['icon' => 'phone', 'logo' => 'img/providers/fonebizz.webp', 'title' => 'Order 1041', 'detail' => 'Fonebizz, 14 min ago', 'amount' => '640', 'settled' => true],
    ];
    $providers = ['fonepay' => 'Fonepay', 'dynamic_qr' => 'FonePay Biz', 'bank' => 'Bank Transfer', 'esewa' => 'eSewa', 'khalti' => 'Khalti'];
    $features = [
        ['Unified Payment API', 'Integrate supported payment providers through one API.'],
        ['Centralized Transactions', 'Monitor and manage payments from one dashboard.'],
        ['Hosted Checkout', 'Generate secure checkout experiences for your customers.'],
        ['Developer Friendly', 'Real-time webhooks, API credentials, and sandbox testing.'],
    ];
@endphp
<aside class="show" aria-label="About ARTHIXPAY">
    <div class="show-inner">
        <p class="show-eyebrow">Payments infrastructure for Nepal</p>
        <h2><span>One powerful API.</span> <span>Every payment.</span> <span>One integration.</span></h2>
        <p class="show-lead">Connect, manage, and scale your payment infrastructure through one unified API built for Nepal.</p>

        <div class="show-stage" role="img" aria-label="Drawing of the payments dashboard with sample figures">
            <div class="dash" aria-hidden="true">
                <div class="dash-head"><span class="dash-live">Payment activity</span><span class="dash-tag">Managed dashboard</span></div>
                <div class="dash-total">
                    <div><span>Today’s volume</span><strong>NPR 36,240</strong></div>
                    <svg viewBox="0 0 200 56" preserveAspectRatio="none"><path class="dash-area" d="M0 46C18 44 24 36 42 38S66 46 84 34s26-6 42-10 22 4 38-8 24-8 36-10V56H0Z"/><path class="dash-line" d="M0 46C18 44 24 36 42 38S66 46 84 34s26-6 42-10 22 4 38-8 24-8 36-10"/></svg>
                </div>
                <div class="dash-providers">
                    @foreach ($providers as $key => $name)
                        @php $status = config('arthixpay.channels.'.$key.'.status'); @endphp
                        <span class="{{ $status === 'live' ? 'is-live' : '' }}">{{ $name }} <b>{{ ucfirst($status) }}</b></span>
                    @endforeach
                </div>
                <div class="dash-rows">
                    @foreach ($rows as $row)
                        <div class="dash-row">
                            @if (isset($row['logo']))
                                <i><img src="{{ asset($row['logo']) }}" alt=""></i>
                            @else
                                <i><x-icon :name="$row['icon']" /></i>
                            @endif
                            <div><b>{{ $row['title'] }}</b><span>{{ $row['detail'] }}</span></div>
                            <div class="dash-sum"><b>Rs. {{ $row['amount'] }}</b><span class="{{ $row['settled'] ? 'is-settled' : 'is-settling' }}">{{ $row['settled'] ? 'Settled' : 'Settling' }}</span></div>
                        </div>
                    @endforeach
                </div>
            </div>
            {{-- The same three payments appear here one after another. --}}
            @foreach ($rows as $row)
                <div class="show-paid" aria-hidden="true"><i><x-icon name="check" /></i><div><b>Payment received</b><span>Rs. {{ $row['amount'] }} · Payment successful</span></div></div>
            @endforeach
            <div class="show-hook" aria-hidden="true"><span>payment.succeeded</span> → webhook <b>200 · signed</b></div>
        </div>

        <ul class="show-features">
            @foreach ($features as $feature)
                <li><i><x-icon name="check" /></i><div><b>{{ $feature[0] }}</b><span>{{ $feature[1] }}</span></div></li>
            @endforeach
        </ul>
    </div>
</aside>
