<dialog class="app-dialog app-receipt" data-receipt-dialog aria-label="Payment details">
    <button class="app-close" type="button" data-close aria-label="Close"><x-icon name="plus" /></button>
    <div class="receipt-top">
        @include('app.partials.rosette')
        <p data-fill="state"></p>
        <strong data-fill="amount"></strong>
        <span data-fill="customer"></span>
    </div>
    <dl>
        <div><dt>Payment</dt><dd><code data-fill="reference"></code></dd></div>
        <div><dt>Order</dt><dd data-fill="order"></dd></div>
        <div><dt>Paid with</dt><dd data-fill="channel"></dd></div>
        <div><dt>Created</dt><dd data-fill="time"></dd></div>
    </dl>
    <button class="app-button" type="button" data-copy-from="reference"><x-icon name="copy" /><span>Copy payment number</span></button>
</dialog>
