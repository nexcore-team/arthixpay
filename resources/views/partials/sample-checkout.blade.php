{{-- A working sample: the amount drives both the QR and the API request. See public/js/site.js. --}}
<div class="sample" data-sample data-state="pending">
    <div class="sample-top">
        <div class="sample-order">
            <p class="label">Sample order 1042</p>
            <label class="visually-hidden" for="sample-amount">Amount in rupees</label>
            <div class="sample-amount">
                <span aria-hidden="true">Rs</span>
                <input id="sample-amount" type="text" inputmode="numeric" maxlength="6" value="1250" autocomplete="off" aria-describedby="sample-help">
            </div>
            <p id="sample-help">Change the amount. The QR and the request change with it.</p>
            <button class="button button-outline button-small" type="button" data-sample-toggle>Pause sample</button>
        </div>
        <div class="sample-qr">
            <div class="qr-frame"><svg viewBox="0 0 33 33" role="img" aria-label="Sample QR code. It is not a real payment." shape-rendering="crispEdges">@include('partials.sample-qr')</svg></div>
            <p>Sample QR, not payable</p>
        </div>
    </div>
    <div class="sample-code">
        <p><span class="c-comment"># you send</span></p>
        <p><span class="c-accent">POST</span> /v1/payments</p>
        <p>{ <span class="c-string">"amount"</span>: <b data-sample-amount>1250</b>, <span class="c-string">"order_id"</span>: <span class="c-string">"1042"</span> }</p>
        <p class="sample-gap"><span class="c-comment"># you get</span></p>
        <p>{ <span class="c-string">"order_id"</span>: <span class="c-string">"1042"</span>, <span class="c-string">"status"</span>: <b class="sample-status" data-sample-status>"pending"</b> }</p>
    </div>
</div>
