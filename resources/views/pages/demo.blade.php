@extends('layouts.app')

@section('title', 'Live demo | ARTHIXPAY')
@section('description', 'Try a ARTHIXPAY checkout in test mode. No real money moves.')

@section('content')
<section class="demo-page">
    <div class="wrap">
        <div class="demo-head">
            <h1>Live demo</h1>
            <p>This is what your customer sees at checkout. Choose how the payment ends and see what your server gets.</p>
        </div>

        {{-- Everything here runs in the browser (see public/js/site.js). It does not call the API or any payment provider. --}}
        <div class="demo" data-demo data-state="waiting">
            <section class="demo-order" aria-label="Order">
                <p class="demo-shop">Pay Demo Shop <span class="demo-mode">Test mode</span></p>
                <div class="demo-amount">
                    <span aria-hidden="true">Rs</span>
                    <input id="demo-amount" type="text" inputmode="numeric" maxlength="7" value="1,250" autocomplete="off" aria-label="Amount in rupees" aria-describedby="demo-amount-help">
                </div>
                <p class="demo-help" id="demo-amount-help">You can change the amount.</p>
                <dl>
                    <div><dt>For</dt><dd>Demo: Annual plan</dd></div>
                    <div><dt>Order</dt><dd><code data-demo-order>DEMO-1042</code></dd></div>
                    <div><dt>Payment</dt><dd><code data-demo-payment>pay_test_1042</code></dd></div>
                </dl>
                <div class="demo-hook">
                    <p>Shop’s server: <span data-demo-step>payment created</span></p>
                    <pre tabindex="0" aria-label="Message to the shop’s server"><code data-demo-hook>{
  "id": "pay_test_1042",
  "status": "pending",
  "amount": 1250,
  "currency": "NPR",
  "order_id": "DEMO-1042"
}</code></pre>
                </div>
                <button class="demo-cancel" type="button" data-demo-end="cancelled"><x-icon name="arrow" />Cancel and return to the shop</button>
            </section>

            <section class="demo-pay" aria-label="Payment">
                <div class="demo-wait" data-demo-wait>
                    <p class="demo-status" role="status"><span data-demo-status>Waiting for your payment</span></p>
                    <div class="demo-qr">
                        <span>Test</span>
                        <div class="qr-frame"><svg viewBox="0 0 33 33" role="img" aria-label="Test QR code. It is not a real payment." shape-rendering="crispEdges">@include('partials.sample-qr')</svg></div>
                    </div>
                    <div class="demo-time"><i data-demo-bar></i></div>
                    <p class="demo-valid">QR valid for <span data-demo-left>15:00</span></p>
                    <ol>
                        <li><span><b>Open</b> your bank or wallet app</span></li>
                        <li><span><b>Scan</b> this QR</span></li>
                        <li><span><b>Pay</b> <span data-demo-sum>Rs 1,250.00</span>, then wait here</span></li>
                    </ol>
                    <div class="demo-test">
                        <p>Test mode: pretend to be the customer</p>
                        <div>
                            <button type="button" data-demo-end="paid">Simulate paid</button>
                            <button type="button" data-demo-end="failed">Fail</button>
                            <button type="button" data-demo-end="review">Wrong amount</button>
                        </div>
                    </div>
                </div>
                <div class="demo-party" data-demo-party aria-hidden="true"></div>
                <div class="demo-result" data-demo-result hidden>
                    <i><x-icon name="check" /><x-icon name="alert" /></i>
                    <p class="demo-cheer">Congratulations!</p>
                    <h2 tabindex="-1" data-demo-title></h2>
                    <p data-demo-text></p>
                    <button class="button button-primary" type="button" data-demo-again>Start a new payment</button>
                </div>
            </section>
        </div>
        <noscript><p class="demo-foot">Turn on JavaScript to use the demo.</p></noscript>
        <p class="demo-foot">This is a simulation. No real payment is made and nothing you enter is sent. <a href="{{ route('docs') }}">Read the API docs</a></p>
    </div>
</section>
@endsection
