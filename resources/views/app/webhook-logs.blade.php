@extends('layouts.dashboard')

@section('title', 'Webhook log')
@section('lead', 'Every payment result we send to your server, and whether it arrived.')

@section('content')
@php
    $may = auth()->user()?->mayManage('keys');
    $statusLabel = [
        'pending' => 'Waiting',
        'sent' => 'Delivered',
        'failed' => 'Failed',
    ];
    $statusColor = [
        'pending' => '#7a4f00',
        'sent' => '#146c34',
        'failed' => '#b42318',
    ];
@endphp

<section class="app-panel" aria-label="Webhook log">
    <header>
        <div>
            <h2>Webhook log</h2>
            <p>We POST a signed message to your webhook address whenever a payment is paid, failed or expired. Failed deliveries are retried automatically (1, 2, 4, 8, 16 … minutes, up to five times).</p>
        </div>
        <div>
            @if ($stats['due'] > 0)
                <span class="app-chip is-warn">{{ $stats['due'] }} retry{{ $stats['due'] !== 1 ? 's' : '' }} due</span>
            @endif
        </div>
    </header>

    <div class="app-row">
        <div class="app-stat"><b>{{ $stats['sent'] }}</b><span>Delivered</span></div>
        <div class="app-stat"><b>{{ $stats['failed'] }}</b><span>Failed</span></div>
        <div class="app-stat"><b>{{ $stats['pending'] }}</b><span>Pending</span></div>
    </div>

    @if ($attempts->count() > 0)
        <table class="app-table" aria-label="Webhook attempts">
            <thead>
                <tr>
                    <th>Event</th>
                    <th>Payment</th>
                    <th>Status</th>
                    <th>Attempt</th>
                    <th>HTTP</th>
                    <th>Next try</th>
                    <th>Created</th>
                    <th class="app-table-act">Action</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($attempts as $row)
                    <tr>
                        <td>
                            <code>{{ $row->event_id }}</code>
                            <div class="app-small">{{ \App\Support\Format::date($row->created_at) }}</div>
                        </td>
                        <td>
                            @if ($row->transaction)
                                <b>{{ \App\Support\Format::rupees($row->transaction->amount, false) }}</b>
                                <div class="app-small">{{ $row->transaction->reference }}</div>
                            @else
                                <span class="app-muted">—</span>
                            @endif
                        </td>
                        <td>
                            <span class="app-badge" style="color: {{ $statusColor[$row->status] ?? '#475569' }}">{{ $statusLabel[$row->status] ?? $row->status }}</span>
                        </td>
                        <td>{{ $row->attempt }} / {{ $row->max_attempts }}</td>
                        <td>{{ $row->http_status ?? '—' }}</td>
                        <td>
                            @if ($row->status === 'pending' && $row->next_attempt_at)
                                {{ \App\Support\Format::date($row->next_attempt_at, 'j M, g:i a') }}
                            @else
                                <span class="app-muted">—</span>
                            @endif
                        </td>
                        <td class="app-small app-muted">{{ \App\Support\Format::date($row->created_at) }}</td>
                        <td class="app-table-act">
                            @if ($may && $row->status !== 'sent' && !$row->isExhausted())
                                <form method="post" action="{{ route('app.webhook.resend', $row->id) }}" data-confirm="Resend this webhook to your server?" data-confirm-button="Resend">
                                    @csrf
                                    <button type="submit" class="app-icon-button" aria-label="Resend webhook {{ $row->id }}"><x-icon name="refresh" /></button>
                                </form>
                            @elseif ($row->isExhausted())
                                <span class="app-icon-button is-muted" aria-label="No retries left"><x-icon name="alert" /></span>
                            @else
                                <span class="app-icon-button is-muted" aria-label="Already delivered"><x-icon name="check" /></span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        {{ $attempts->links() }}
    @else
        <div class="app-empty"><x-icon name="webhook" /><h3>No webhook attempts yet</h3><p>Once a payment finishes, its delivery attempt appears here.</p></div>
    @endif

    @if ($may && $stats['failed'] > 0)
        <div class="app-hint"><x-icon name="alert" /><span>Some deliveries failed. They are retried automatically, or use the resend button beside each attempt.</span></div>
    @endif
</section>

<section class="app-panel app-safe" aria-label="Webhook help">
    <header><h2>How webhooks work</h2></header>
    <ul>
        <li>The message is signed with your webhook secret and sent in the <code>X-ARTHIXPAY-Signature</code> header.</li>
        <li>Reply with <code>200 OK</code> so we mark it delivered and stop retrying.</li>
        <li>Set your address under <a href="{{ route('app.keys') }}">API credentials</a>.</li>
        <li><a href="{{ route('app.docs') }}#webhooks">Read the webhook guide</a>.</li>
    </ul>
</section>
@endsection
