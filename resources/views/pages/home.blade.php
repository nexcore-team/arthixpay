@extends('layouts.app')

@section('title', 'ARTHIXPAY | Payment infrastructure for Nepal')
@section('description', 'Connect your website or app to QR, wallet and bank payments in Nepal with one API, a hosted checkout and webhooks.')

@section('content')
<section class="hero">
    <div class="wrap hero-grid">
        <div>
            <h1>Payments without the complexity.</h1>
            <p class="lead">ARTHIXPAY is building one integration layer for websites and apps that need QR, wallet and bank payments in Nepal.</p>
            <div class="button-row">
                @if (auth()->check())
                    <a class="button button-primary" href="{{ route('dashboard') }}">Open Dashboard</a>
                @else
                    <a class="button button-primary" href="{{ route('register') }}">Sign up</a>
                @endif
                <a class="button button-outline" href="{{ route('docs') }}">Read the API docs</a>
            </div>
            @if ($anythingLive)
                <p class="hero-note">New features are added step by step. Each one is labelled with its current status.</p>
            @else
                <p class="hero-note">We are building towards launch. Each feature is labelled with its current status.</p>
            @endif
        </div>
        @include('partials.sample-checkout')
    </div>
    <div class="wrap">
        <div class="channel-strip">
            <p class="label">Payment channels</p>
            <ul>
                @foreach ($channels as $channel)
                    <li class="is-{{ $channel['status'] }}">
                        <x-icon :name="$channel['icon']" />
                        <span>{{ $channel['name'] }}</span>
                        <small>{{ ucfirst($channel['status']) }}</small>
                    </li>
                @endforeach
            </ul>
        </div>
        @include('partials.provider-strip')
    </div>
</section>

<section class="section section-white" id="product">
    <div class="wrap">
        <div class="section-head">
            <div>
                <h2>One integration. Multiple payment channels.</h2>
            </div>
            <p class="lead">Each provider works in its own way. ARTHIXPAY is being built to give your team one request format, one set of statuses and one place to look.</p>
        </div>
        <div class="grid-3">
            <article class="card">
                <span class="icon-tile"><x-icon name="qr" /></span>
                <h3>Dynamic QR payments</h3>
                <p>Each order gets its own QR with the amount included, so the customer does not type it.</p>
                <x-status :value="$channels['dynamic_qr']['status']" />
            </article>
            <article class="card">
                <span class="icon-tile"><x-icon name="window" /></span>
                <h3>Hosted &amp; custom checkout</h3>
                <p>Send the customer to a payment page that we host, or show the QR on a page you design yourself.</p>
                <x-status :value="$tools['checkout']['status']" />
            </article>
            <article class="card">
                <span class="icon-tile"><x-icon name="code" /></span>
                <h3>REST API</h3>
                <p>Planned JSON endpoints for creating and checking payments from any language or framework.</p>
                <x-status :value="$tools['rest_api']['status']" />
            </article>
            <article class="card">
                <span class="icon-tile"><x-icon name="webhook" /></span>
                <h3>Webhooks</h3>
                <p>Signed payment notifications are planned so your server can update orders safely.</p>
                <x-status :value="$tools['webhooks']['status']" />
            </article>
            <article class="card">
                <span class="icon-tile"><x-icon name="list" /></span>
                <h3>Merchant dashboard</h3>
                <p>Review test records and manage your account from one workspace.</p>
                <x-status :value="$tools['dashboard']['status']" />
            </article>
            <article class="card">
                <span class="icon-tile"><x-icon name="wallet" /></span>
                <h3>Wallets and banks</h3>
                <p>eSewa, Khalti and bank payments use the same request as QR. You do not rebuild your checkout.</p>
                <a class="text-link" href="#channels">See the status of each channel</a>
            </article>
        </div>
    </div>
</section>

<section class="section" id="how-it-works">
    <div class="wrap">
        <div class="section-head">
            <div>
                <p class="label">How it works</p>
                <h2>Integrate. Collect. Confirm.</h2>
            </div>
            <p class="lead">The same three steps for a small shop, a school or a large platform.</p>
        </div>
        <ol class="steps">
            <li>
                <span class="step-number" aria-hidden="true">1</span>
                <h3>Integrate</h3>
                <p>Get test keys, connect your website or app, and try sample payments before you use real money.</p>
            </li>
            <li>
                <span class="step-number" aria-hidden="true">2</span>
                <h3>Collect</h3>
                <p>Create a payment for the order. Your customer scans the QR or picks a wallet or bank.</p>
            </li>
            <li>
                <span class="step-number" aria-hidden="true">3</span>
                <h3>Confirm</h3>
                <p>When provider integrations launch, payment status will be confirmed server-side and shared with your app.</p>
            </li>
        </ol>
    </div>
</section>

<section class="section section-white" id="verification">
    <div class="wrap">
        <div class="section-head">
            <div>
                <p class="label">Payment verification</p>
                <h2>A screenshot is not a payment.</h2>
            </div>
            <p class="lead">An order should move only when the payment is confirmed. These are the rules that ARTHIXPAY is designed around.</p>
        </div>
        <div class="grid-2">
            <article class="rule">
                <span class="icon-tile"><x-icon name="server" /></span>
                <div>
                    <h3>Ask the provider</h3>
                    <p>The result comes from the payment provider, not from the customer’s phone or browser.</p>
                </div>
            </article>
            <article class="rule">
                <span class="icon-tile"><x-icon name="equal" /></span>
                <div>
                    <h3>Match the amount</h3>
                    <p>The amount paid is compared with the amount you asked for. A difference is marked for review.</p>
                </div>
            </article>
            <article class="rule">
                <span class="icon-tile"><x-icon name="tag" /></span>
                <div>
                    <h3>Match the order</h3>
                    <p>Each payment carries your own order number, so you know which order it belongs to.</p>
                </div>
            </article>
            <article class="rule">
                <span class="icon-tile"><x-icon name="clock" /></span>
                <div>
                    <h3>Stay pending until sure</h3>
                    <p>If there is no clear answer yet, the payment stays pending. It is not guessed as paid.</p>
                </div>
            </article>
        </div>
    </div>
</section>

<section class="section section-dark" id="developers">
    <div class="wrap dev-grid">
        <div>
            <p class="label">Developers</p>
            <h2>Plain JSON. Clear answers.</h2>
            <ul class="ticks">
                <li><x-icon name="check" />Standard HTTP requests, no special library</li>
                <li><x-icon name="check" />Separate keys for test and live payments</li>
                <li><x-icon name="check" />Safe to retry with an idempotency key</li>
                <li><x-icon name="check" />The same statuses for every channel</li>
            </ul>
            <div class="button-row">
                <a class="button button-primary" href="{{ route('docs') }}">Read the API docs</a>
                <a class="button button-ghost" href="{{ route('contact', ['topic' => 'access']) }}">Request test keys</a>
            </div>
            @if (config('arthixpay.docs_draft'))
                <p class="dev-note">These examples are a draft. Names and fields can still change.</p>
            @endif
        </div>
        @include('partials.code-tabs')
    </div>
</section>

<section class="section" id="solutions">
    <div class="wrap">
        <div class="section-head">
            <div>
                <p class="label">Solutions</p>
                <h2>Built for how businesses get paid.</h2>
            </div>
            <p class="lead">A fee, a booking, a bill or an online order. The payment changes, the integration does not.</p>
        </div>
        <div class="grid-3">
            @foreach ($useCases as $useCase)
                <article class="card" id="{{ Str::slug($useCase['name']) }}">
                    <span class="icon-tile"><x-icon :name="$useCase['icon']" /></span>
                    <h3>{{ $useCase['name'] }}</h3>
                    <p>{{ $useCase['text'] }}</p>
                </article>
            @endforeach
        </div>
    </div>
</section>

<section class="section section-white" id="channels">
    <div class="wrap">
        <div class="section-head">
            <div>
                <p class="label">Channels and tools</p>
                <h2>See what is ready.</h2>
            </div>
            <p class="lead">Each payment channel shows its status today. We mark one live only when businesses can use it.</p>
        </div>
        <h3 class="group-title">How your customers pay</h3>
        <ul class="tiles tiles-3">
            @foreach ($channels as $item)
                <li>
                    @if (isset($item['logo']))
                        <span class="icon-tile icon-tile-logo"><img src="{{ asset('img/providers/'.$item['logo'].'.webp') }}" width="40" height="40" alt=""></span>
                    @else
                        <span class="icon-tile"><x-icon :name="$item['icon']" /></span>
                    @endif
                    <div>
                        <b>{{ $item['name'] }}</b>
                        <p>{{ $item['text'] }}</p>
                    </div>
                    <x-status :value="$item['status']" />
                </li>
            @endforeach
        </ul>
        <h3 class="group-title">How your business connects</h3>
        <ul class="tiles tiles-2">
            @foreach ($tools as $item)
                <li>
                    <span class="icon-tile"><x-icon :name="$item['icon']" /></span>
                    <div>
                        <b>{{ $item['name'] }}</b>
                        <p>{{ $item['text'] }}</p>
                    </div>
                </li>
            @endforeach
        </ul>
    </div>
</section>

<section class="section" id="pricing">
    <div class="wrap">
        <div class="section-head">
            <div>
                <p class="label">Pricing</p>
                <h2>Test first. Pay when you go live.</h2>
            </div>
            <p class="lead">Building and testing is free. Choose a plan when you are ready to take live payments.</p>
        </div>
        <div class="plans">
            @foreach ($plans as $plan)
                <article class="card plan {{ $plan['featured'] ? 'plan-featured' : '' }}">
                    <h3 class="label">{{ $plan['name'] }}</h3>
                    <p class="price">{{ $plan['price'] }}</p>
                    <p class="price-unit">{{ $plan['unit'] }}</p>
                    <ul>
                        @foreach ($plan['features'] as $feature)
                            <li>{{ $feature }}</li>
                        @endforeach
                    </ul>
                    <a class="button {{ $plan['featured'] ? 'button-primary' : 'button-outline' }}" href="{{ auth()->check() ? route('dashboard') : route('register') }}">{{ auth()->check() ? 'Open Dashboard' : $plan['button'] }}</a>
                </article>
            @endforeach
        </div>
        <p class="fine-print">All prices are fully fixed and cannot be changed on request.</p>
    </div>
</section>

<section class="section section-white section-last" id="questions">
    <div class="wrap">
        <p class="label">Questions</p>
        <h2>Before you start.</h2>
        <div class="faq">
            @foreach ($faqs as $faq)
                <details>
                    <summary>{{ $faq['question'] }}</summary>
                    <p>{{ $faq['answer'] }}</p>
                </details>
            @endforeach
        </div>
    </div>
</section>

@include('partials.cta')
@endsection
