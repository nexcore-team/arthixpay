@extends('layouts.dashboard')

@section('title', 'Instant Wallet Load')
@section('lead', 'Scan the Fonepay QR. Your wallet is credited after Fonepay confirms the payment.')

@section('content')
<section class="app-panel" aria-labelledby="topup-title">
    <header><h2 id="topup-title">Fonepay Biz payment</h2><span class="app-state is-pending" id="topup-status">{{ ucfirst($topup->status) }}</span></header>
    <p><b>Amount:</b> {{ \App\Support\Format::rupees($topup->amount) }}</p>
    <p><b>Reference:</b> <code>{{ $topup->reference }}</code></p>
    @if ($topup->status === 'pending' && $topup->expires_at->isFuture())
        <div id="topup-qr" style="width:260px;max-width:100%;margin:1.5rem auto"></div>
        <p class="adm-hint" style="text-align:center">Open your bank app or Fonepay app and scan this QR. Keep this page open while we verify your payment.</p>
        <p id="topup-message" role="status" style="text-align:center">Waiting for payment confirmation…</p>
        <script src="{{ asset('js/qrcode.min.js') }}" defer></script>
        <script>
        document.addEventListener('DOMContentLoaded', function () {
            const qrTarget = document.getElementById('topup-qr');
            const statusUrl = @json(route('app.wallet.topup.status', $topup->reference));
            const status = document.getElementById('topup-status');
            const message = document.getElementById('topup-message');
            if (window.QRCode) {
                try {
                    new QRCode(qrTarget, {text: @json($topup->qr_payload), width: 250, height: 250, correctLevel: QRCode.CorrectLevel.M});
                } catch (error) {
                    message.textContent = 'The QR could not be displayed. Refresh this page or contact support.';
                    message.setAttribute('role', 'alert');
                }
            } else {
                message.textContent = 'The QR display did not load. Refresh this page or contact support.';
                message.setAttribute('role', 'alert');
            }
            const poll = async () => {
                try {
                    const response = await fetch(statusUrl, {headers: {'Accept': 'application/json'}});
                    const result = await response.json();
                    if (result.status === 'paid') {
                        status.textContent = 'Paid'; status.className = 'app-state is-paid';
                        message.textContent = 'Payment verified. Your wallet has been credited.';
                        return;
                    }
                    if (result.status === 'expired') {
                        status.textContent = 'Expired'; status.className = 'app-state is-failed';
                        message.textContent = 'This QR has expired. Return to Wallet Ledger to create another.';
                        return;
                    }
                } catch (e) { /* retry on transient network errors */ }
                window.setTimeout(poll, 5000);
            };
            window.setTimeout(poll, 1500);
        });
        </script>
    @elseif ($topup->status === 'paid')
        <p class="app-flash" role="status">Payment verified and wallet credited.</p>
    @else
        <p class="app-flash is-bad" role="status">This payment request is no longer active.</p>
    @endif
    <p><a class="app-button" href="{{ route('app.wallet') }}">Back to Wallet Ledger</a></p>
</section>
@endsection
