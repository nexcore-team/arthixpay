<div class="code-window" data-tabs>
    <div class="code-bar">
        <div role="tablist" aria-label="Code language">
            <button type="button" role="tab" id="tab-curl" aria-controls="code-curl" aria-selected="true">cURL</button>
            <button type="button" role="tab" id="tab-php" aria-controls="code-php" aria-selected="false" tabindex="-1">Laravel</button>
            <button type="button" role="tab" id="tab-node" aria-controls="code-node" aria-selected="false" tabindex="-1">Node.js</button>
        </div>
        <button class="copy" type="button" data-copy>Copy</button>
    </div>
    <div role="tabpanel" id="code-curl" aria-labelledby="tab-curl" tabindex="0">
<pre><code data-highlight># create a payment
curl {{ config('arthixpay.api_base') }}/payments \
  -H "Authorization: Bearer $ARTHIXPAY_KEY" \
  -H "Idempotency-Key: order-1042" \
  -H "Content-Type: application/json" \
  -d '{
    "amount": 1250,
    "currency": "NPR",
    "order_id": "1042",
    "remarks": "ORDER1042",
    "customer": "Sita Sharma",
    "return_url": "https://yourshop.example/orders/1042"
  }'

# then send the customer to checkout_url</code></pre>
    </div>
    <div role="tabpanel" id="code-php" aria-labelledby="tab-php" tabindex="0" hidden>
<pre><code data-highlight>// create a payment
$payment = Http::withToken(config('services.arthixpay.key'))
    ->withHeaders(['Idempotency-Key' => 'order-1042'])
    ->post('{{ config('arthixpay.api_base') }}/payments', [
        'amount' => 1250,
        'currency' => 'NPR',
        'order_id' => '1042',
        'remarks' => 'ORDER1042',
        'customer' => 'Sita Sharma',
        'return_url' => route('orders.show', 1042),
    ])
    ->throw()
    ->json();

// send the customer to the payment page
return redirect()->away($payment['checkout_url']);</code></pre>
    </div>
    <div role="tabpanel" id="code-node" aria-labelledby="tab-node" tabindex="0" hidden>
<pre><code data-highlight>// create a payment
const response = await fetch('{{ config('arthixpay.api_base') }}/payments', {
  method: 'POST',
  headers: {
    'Authorization': `Bearer ${process.env.ARTHIXPAY_KEY}`,
    'Idempotency-Key': 'order-1042',
    'Content-Type': 'application/json',
  },
  body: JSON.stringify({
    amount: 1250,
    currency: 'NPR',
    order_id: '1042',
    remarks: 'ORDER1042',
    customer: 'Sita Sharma',
    return_url: 'https://yourshop.example/orders/1042',
  }),
});

// then send the customer to checkout_url
const { checkout_url } = await response.json();</code></pre>
    </div>
</div>
