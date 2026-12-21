@extends('layouts.admin')

@section('title', $client->name)
@section('lead', 'Client '.$client->code.' · joined '.\App\Support\Format::date($client->created_at, 'j M Y'))

@section('content')
@php
    $plans = collect($plans)->keyBy('id');
    $docs = $client->documents ?? [];
    $channels = ['fonepay' => 'Fonepay (planned official API)', 'dynamic_qr' => 'Fonepay dynamic QR'];
@endphp

<p class="adm-back"><a href="{{ route('admin.clients') }}">← All clients</a></p>
@if ($client->isSuspended())
    <p class="app-flash is-bad" role="status"><x-icon name="alert" />This account is suspended. Reason: {{ $client->suspension_reason }}</p>
@endif

<dl class="app-strip adm-strip">
    <div><dt>Verification</dt><dd class="adm-dd-state">@include('admin.partials.verification', ['value' => $client->verification])</dd></div>
    <div><dt>Current plan</dt><dd class="adm-dd-small">{{ $plans[$client->plan]['name'] ?? $client->plan }} @if ($client->requested_plan)<small>asked for {{ $plans[$client->requested_plan]['name'] ?? $client->requested_plan }}</small>@endif</dd></div>
    <div><dt>Payments created</dt><dd>{{ $payments['created'] }} <small>{{ $payments['test'] }} test</small></dd></div>
    <div><dt>Paid volume</dt><dd>{{ \App\Support\Format::rupees($payments['paid_sum'], false) }}</dd></div>
</dl>

<section class="app-panel" aria-labelledby="pay-title">
    <header><h2 id="pay-title">Payments by status</h2><span>@if ($payments['last']) Last one {{ \Illuminate\Support\Carbon::parse($payments['last'])->diffForHumans() }} @else None yet @endif</span></header>
    <ul class="adm-counts">
        <li><b>{{ $payments['created'] }}</b><span>Created</span></li>
        <li class="is-good"><b>{{ $payments['paid'] }}</b><span>Completed</span></li>
        <li class="is-wait"><b>{{ $payments['pending'] }}</b><span>Pending</span></li>
        <li class="is-wait"><b>{{ $payments['review'] }}</b><span>In review</span></li>
        <li class="is-bad"><b>{{ $payments['failed'] }}</b><span>Failed</span></li>
        <li><b>{{ $payments['expired'] }}</b><span>Expired</span></li>
    </ul>
</section>

<div class="app-split is-even">
    <section class="app-panel" id="review" aria-labelledby="biz-title">
        <header><h2 id="biz-title">Business details</h2>
            <span>@if ($client->submitted_at) Sent {{ \App\Support\Format::date($client->submitted_at, 'j M Y, g:i a') }} @else Not sent yet @endif</span>
        </header>
        <dl class="adm-facts">
            <div><dt>Legal name</dt><dd>{{ $client->legal_name ?? '—' }}</dd></div>
            <div><dt>Business type</dt><dd>{{ $client->business_type ?? '—' }}</dd></div>
            <div><dt>Registration number</dt><dd class="adm-mono">{{ $client->registration_number ?? '—' }}</dd></div>
            <div><dt>PAN/VAT number</dt><dd class="adm-mono">{{ $client->pan_number ?? '—' }}</dd></div>
            <div><dt>Address</dt><dd>{{ $client->address ?? '—' }}</dd></div>
            <div><dt>Phone</dt><dd>@if ($client->phone)<a href="tel:{{ $client->phone }}">{{ $client->phone }}</a>@else — @endif</dd></div>
            <div><dt>Display name</dt><dd>{{ $client->name }}</dd></div>
            <div><dt>About</dt><dd>{{ $client->description ?? '—' }}</dd></div>
            <div><dt>Webhook URL</dt><dd class="adm-mono">{{ $client->webhook_url ?? 'Not set' }}</dd></div>
        </dl>

        <h3 class="adm-sub">Documents</h3>
        <ul class="adm-docs">
            @foreach ($documents as $key => $label)
                <li>
                    <x-icon name="file" />
                    <span>{{ $label }}</span>
                    @if (! empty($docs[$key]))
                        <a class="app-button" href="{{ route('admin.document', [$client, $key]) }}" target="_blank" rel="noopener">Open</a>
                    @else
                        <em>Not uploaded</em>
                    @endif
                </li>
            @endforeach
        </ul>

        @if ($client->verification_note)
            <p class="app-flash is-note"><x-icon name="chat" />Last note to the client: {{ $client->verification_note }}</p>
        @endif

        @if ($client->submitted_at)
            <form class="adm-decide" method="post" action="{{ route('admin.verify', $client) }}">
                @csrf
                <label for="note">Note to the owner <small>(needed when you send it back; emailed to them)</small></label>
                <textarea id="note" name="note" rows="3" maxlength="500" placeholder="For example: The PAN certificate is not readable. Please upload a clearer photo.">{{ old('note') }}</textarea>
                <div class="adm-actions">
                    <button class="app-button is-main" name="result" value="approved" @disabled($client->verification === 'approved')>Approve business</button>
                    <button class="app-button is-danger" name="result" value="rejected">Send back for changes</button>
                </div>
                <small class="adm-hint">Approving lets this business create live API keys and take real payments. Check that the documents match the details first.</small>
            </form>
        @endif
    </section>

    <div class="adm-stack">
        <section class="app-panel" aria-labelledby="wallet-title">
            <header><h2 id="wallet-title">Wallet</h2>
                @if ($canGenerate)<span class="app-state is-paid">Can make QRs</span>@else<span class="app-state is-failed">QRs blocked</span>@endif
            </header>
            <form class="adm-form" method="post" action="{{ route('admin.wallet', $client) }}">
                @csrf
                <p class="adm-balance">{{ \App\Support\Format::rupees($balance) }} <small>current balance</small></p>
                @unless ($canGenerate)
                    <small class="adm-hint is-bad">QRs are blocked for this client right now. Their customers see the message instead of a QR.</small>
                @endunless
                <label for="wallet-amount">Amount (Rs)</label>
                <input id="wallet-amount" name="amount" type="number" step="0.01" min="0.01" max="1000000" placeholder="1000" required>
                <label for="wallet-note">Note</label>
                <input id="wallet-note" name="note" maxlength="120" placeholder="For example: eSewa ref 8F3K2, or refund for order 1042" required>
                <div class="adm-actions">
                    <button class="app-button is-main" name="action" value="add">Add to wallet</button>
                    <button class="app-button is-danger" name="action" value="remove">Remove from wallet</button>
                </div>
                <small class="adm-hint">Both are recorded in the client's wallet ledger with your note.</small>
            </form>
        </section>

        <section class="app-panel" aria-labelledby="plan-title">
            <header><h2 id="plan-title">Subscription</h2><a href="{{ route('admin.plans') }}">Edit plan prices</a></header>
            <form class="adm-form" method="post" action="{{ route('admin.set-plan', $client) }}">
                @csrf
                <label for="plan">Plan</label>
                <select id="plan" name="plan">
                    @foreach ($plans as $p)
                        <option value="{{ $p['id'] }}" @selected($p['id'] === $client->plan)>{{ $p['name'] }} · {{ $p['price'] }}{{ $p['id'] === $client->plan ? ' (current)' : '' }}</option>
                    @endforeach
                </select>
                <label class="adm-check"><input type="checkbox" name="charge" value="1"> Charge the first month to their wallet now</label>
                <button class="app-button is-main" type="submit">Change plan</button>
                @if ((int) ($plans[$client->plan]['monthly'] ?? 0) > 0)
                    <small class="adm-hint">@if ($client->plan_renews_at)Paid until {{ \App\Support\Format::date($client->plan_renews_at, 'j M Y') }}. Next Rs {{ number_format($plans[$client->plan]['monthly']) }} is taken from the wallet then.@else Not paid yet. The first QR request charges Rs {{ number_format($plans[$client->plan]['monthly']) }} from the wallet.@endif</small>
                @endif
                @if ($client->requested_plan)
                    <small class="adm-hint">They asked for {{ $plans[$client->requested_plan]['name'] ?? $client->requested_plan }}. Changing the plan here clears that request.</small>
                @endif
            </form>
            @if ((int) ($plans[$client->plan]['monthly'] ?? 0) > 0)
                <form class="adm-form adm-inline" method="post" action="{{ route('admin.extend', $client) }}">
                    @csrf
                    <label for="extend-count">Extend for free</label>
                    <div class="adm-row">
                        <input id="extend-count" name="count" type="number" min="1" max="36" value="1" required>
                        <select name="unit" aria-label="Days or months"><option value="months">months</option><option value="days">days</option></select>
                        <button class="app-button" type="submit">Extend</button>
                    </div>
                    <small class="adm-hint">Moves the next charge date later. Nothing is charged.</small>
                </form>
            @endif
        </section>

        <section class="app-panel" aria-labelledby="team-title">
            <header><h2 id="team-title">Team</h2><span>{{ $client->members->count() }} {{ \Illuminate\Support\Str::plural('user', $client->members->count()) }}</span></header>
            <ul class="adm-list">
                @foreach ($client->members as $m)
                    <li class="adm-item">
                        <div><span class="adm-name">{{ $m->name }}</span><small>{{ $m->email }} · {{ ucfirst($m->role) }} · {{ $m->email_verified_at ? 'email confirmed' : 'email not confirmed' }}</small></div>
                    </li>
                @endforeach
            </ul>
        </section>

        <section class="app-panel" aria-labelledby="gw-title">
            <header><h2 id="gw-title">Payment gateway</h2></header>
            @if ($client->gateways->isEmpty())
                <div class="app-empty"><x-icon name="bank" /><h3>Not connected</h3><p>This client has not connected Fonepay yet.</p></div>
            @else
                <ul class="adm-list">
                    @foreach ($client->gateways as $g)
                        <li class="adm-item">
                            <div><span class="adm-name">{{ $g->merchant_name ?? ($channels[$g->channel] ?? ucfirst($g->channel)) }}</span>
                                <small>{{ $channels[$g->channel] ?? ucfirst($g->channel) }}@if ($g->merchant_ref) · merchant ID {{ $g->merchant_ref }}@endif @if ($g->merchant_city) · {{ $g->merchant_city }}@endif</small>
                                <small>{{ $g->enabled ? 'Turned on' : 'Turned off' }}@if ($g->verified_at) · checked {{ $g->verified_at->diffForHumans() }}@endif @if ($g->verify_note) · {{ $g->verify_note }}@endif</small></div>
                            @php $gs = ['verified' => ['Connected', 'is-paid'], 'failed' => ['Not connected', 'is-failed'], 'pending' => ['Pending', 'is-pending']][$g->status] ?? [$g->status, '']; @endphp
                            <span class="app-state {{ $gs[1] }}">{{ $gs[0] }}</span>
                        </li>
                    @endforeach
                </ul>
                <p class="adm-hint adm-pad">This preview does not collect provider login passwords.</p>
            @endif
        </section>

        <section class="app-panel" aria-labelledby="key-title">
            <header><h2 id="key-title">API credentials</h2><span>{{ $client->apiKeys->where('mode', 'live')->count() }} live · {{ $client->apiKeys->where('mode', 'test')->count() }} test</span></header>
            @if ($client->apiKeys->isEmpty())
                <div class="app-empty"><x-icon name="key" /><h3>No keys yet</h3><p>The client has not made an API key.</p></div>
            @else
                <ul class="adm-list">
                    @foreach ($client->apiKeys as $k)
                        <li class="adm-item">
                            <div><span class="adm-name">{{ $k->name }}</span><small class="adm-mono">npk_{{ $k->mode }}_…{{ $k->last_four }}</small><small>Made {{ \App\Support\Format::date($k->created_at, 'j M Y') }} · {{ $k->last_used_at ? 'last used '.$k->last_used_at->diffForHumans() : 'never used' }}</small></div>
                            <span class="app-mode @if ($k->mode === 'live') is-live @endif">{{ ucfirst($k->mode) }}</span>
                        </li>
                    @endforeach
                </ul>
                <p class="adm-hint adm-pad">Only the last 4 characters are kept. Full keys are stored as one-way hashes, so nobody (admins included) can read them back. A lost key has to be replaced by the client.</p>
            @endif
        </section>

        <section class="app-panel adm-danger" aria-labelledby="ban-title">
            <header><h2 id="ban-title">Account access</h2>
                @if ($client->isSuspended())<span class="app-state is-failed">Suspended</span>@else<span class="app-state is-paid">Active</span>@endif
            </header>
            <form class="adm-form" method="post" action="{{ route('admin.suspend', $client) }}">
                @csrf
                @if ($client->isSuspended())
                    <p class="adm-hint">Suspended {{ $client->suspended_at->diffForHumans() }}. Reason: {{ $client->suspension_reason }}</p>
                    <button class="app-button is-main" name="action" value="restore">Restore account</button>
                @else
                    <label for="ban-reason">Reason <small>(only admins see it)</small></label>
                    <textarea id="ban-reason" name="reason" rows="2" maxlength="300" placeholder="For example: fraud reports from customers"></textarea>
                    <button class="app-button is-danger" name="action" value="suspend">Suspend account</button>
                    <small class="adm-hint">Their team is signed out and can't sign in, API keys stop working, and no QRs can be made. Nothing is deleted. You can restore it any time.</small>
                @endif
            </form>
        </section>
    </div>
</div>

@endsection
