/*
 * ARTHIXPAY embedded checkout.
 *
 * On your own page:
 *   <div id="pay"></div>
 *   <script src="https://arthixpay.onrender.com/checkout.js"></script>
 *   <script>
 *     ARTHIXPAY.mount('#pay', {
 *       payment: 'ORD...',            // the payment id your server got from POST /api/v1/payments
 *       onPaid:    function (p) { window.location = '/thank-you'; },
 *       onExpired: function () { alert('This payment expired, please try again.'); }
 *     });
 *   </script>
 *
 * If creating the payment failed (for example the store's ARTHIXPAY wallet is empty), show the
 * error to the customer with the API's own message:
 *   ARTHIXPAY.showError('#pay', apiResponse);   // or a plain message string
 *
 * Your SECRET API key is never used here - the browser only needs the payment id.
 */
(function () {
  'use strict';

  var CURRENT = document.currentScript;
  var DEFAULT_BASE = (function () {
    try { return new URL(CURRENT.src).origin; } catch (e) { return ''; }
  })();

  function injectStyles() {
    if (document.getElementById('arthixpay-css')) return;
    var css = document.createElement('style');
    css.id = 'arthixpay-css';
    css.textContent =
      '.arthixpay-card{font-family:Figtree,system-ui,-apple-system,sans-serif;max-width:380px;margin:0 auto;background:#fff;border:1px solid #E5EAF0;border-radius:16px;padding:24px;text-align:center;color:#0b1b3f;box-shadow:0 8px 30px rgba(16,23,42,.06)}' +
      '.arthixpay-m{font-size:13px;color:#64748B}.arthixpay-a{font-size:30px;font-weight:700;letter-spacing:-.02em;margin:2px 0}' +
      '.arthixpay-o{font-size:12px;color:#64748B}.arthixpay-qr{display:inline-block;background:#fff;border:1px solid #E5EAF0;border-radius:12px;padding:14px;margin:18px auto 8px;line-height:0}' +
      '.arthixpay-h{font-size:13px;color:#64748B}.arthixpay-s{margin-top:14px;padding:10px;border-radius:10px;font-weight:600;font-size:13px;background:#fef7e0;color:#a16207}' +
      '.arthixpay-s.ok{background:#e9efff;color:#1b45d9}.arthixpay-s.off{background:#f1f5f9;color:#64748B}' +
      '.arthixpay-sim{margin-top:12px;width:100%;padding:10px;border:1px dashed #E5EAF0;background:#fff;border-radius:10px;color:#64748B;font:inherit;font-weight:600;cursor:pointer}' +
      '.arthixpay-sim:hover{border-color:#2554ff;color:#2554ff}.arthixpay-b{margin-top:16px;font-size:11px;color:#64748B}.arthixpay-b b{color:#2554ff}' +
      '.arthixpay-big{font-size:44px;line-height:1}' +
      '.arthixpay-s.err{background:#fdecec;color:#b42318;font-size:14px;line-height:1.4;padding:14px}';
    document.head.appendChild(css);
  }

  // The QR library is served from the same place as this file (no third-party CDN).
  var SELF = (document.currentScript && document.currentScript.src)
    ? document.currentScript.src.replace(/checkout\.js.*$/, '')
    : 'https://arthixpay.onrender.com/';

  // The QR library is fetched once, as early as possible, and shared by every mount.
  var qrWaiting = [];
  var qrState = window.QRCode ? 'ready' : 'idle';
  function preloadQr() {
    if (qrState !== 'idle') return;
    qrState = 'loading';
    var s = document.createElement('script');
    s.src = SELF + 'js/qrcode.min.js';
    s.async = true;
    s.onload = s.onerror = function () {
      qrState = 'ready';
      var list = qrWaiting; qrWaiting = [];
      for (var i = 0; i < list.length; i++) list[i]();
    };
    document.head.appendChild(s);
  }
  function loadQr(cb) {
    if (window.QRCode || qrState === 'ready') return cb();
    qrWaiting.push(cb);
    preloadQr();
  }
  // Start right away: by the time the payment details arrive, the library is usually ready.
  preloadQr();

  function el(tag, cls, text) {
    var e = document.createElement(tag);
    if (cls) e.className = cls;
    if (text != null) e.textContent = text;
    return e;
  }

  var WALLET_MSG = 'Please Refill Your ARTHIXPAY Wallet To Generate QR';

  // Accepts an API error body, an error object, or a string, and returns the message to show.
  function messageOf(err) {
    if (!err) return WALLET_MSG;
    if (typeof err === 'string') return err;
    if (err.error && typeof err.error === 'object' && err.error.message) return String(err.error.message);
    if (typeof err.error === 'string') return err.error;
    if (err.message) return String(err.message);
    return WALLET_MSG;
  }

  function errorCard(node, message) {
    node.innerHTML = '';
    var c = el('div', 'arthixpay-card');
    c.appendChild(el('div', 'arthixpay-big', '\u26A0\uFE0F'));
    var box = el('div', 'arthixpay-s err', message);
    box.setAttribute('role', 'alert');
    c.appendChild(box);
    var brand = el('div', 'arthixpay-b'); brand.innerHTML = 'Secured by <b>ARTHIXPAY</b>';
    c.appendChild(brand);
    node.appendChild(c);
  }

  /** Show a ARTHIXPAY error (such as the empty-wallet message) where the QR would go. */
  function showError(target, err) {
    var node = typeof target === 'string' ? document.querySelector(target) : target;
    if (!node) { console.error('[ARTHIXPAY] target not found:', target); return; }
    injectStyles();
    errorCard(node, messageOf(err));
  }

  function mount(target, opts) {
    opts = opts || {};
    var node = typeof target === 'string' ? document.querySelector(target) : target;
    if (!node) { console.error('[ARTHIXPAY] mount target not found:', target); return; }
    if (opts.error) { showError(node, opts.error); return; }
    var ref = opts.payment || opts.reference;
    if (!ref) { console.error('[ARTHIXPAY] a "payment" id is required'); return; }
    var base = opts.baseUrl || DEFAULT_BASE;
    if (base.charAt(base.length - 1) === '/') base = base.slice(0, -1);
    injectStyles();

    var state = { done: false };

    function render(info) {
      if (info && info.error) {
        // The ARTHIXPAY server refused to show a QR (for example the store's wallet is empty).
        state.blocked = true;
        errorCard(node, messageOf(info));
        if (typeof opts.onError === 'function') opts.onError({ code: info.error.code, message: messageOf(info) });
        return;
      }
      node.innerHTML = '';
      var card = el('div', 'arthixpay-card');
      card.appendChild(el('div', 'arthixpay-m', 'Pay ' + (info.business_name || '')));
      card.appendChild(el('div', 'arthixpay-a', 'Rs ' + Number(info.amount).toFixed(2)));
      card.appendChild(el('div', 'arthixpay-o', 'Order ' + info.order_id + (info.mode === 'test' ? ' - test mode' : '')));
      if (info.remarks) card.appendChild(el('div', 'arthixpay-o', 'Remarks: ' + info.remarks));

      if (info.status === 'paid') {
        card.appendChild(el('div', 'arthixpay-s ok', 'Payment successful'));
      } else if (info.status === 'expired' || info.status === 'failed') {
        card.appendChild(el('div', 'arthixpay-s off', 'This payment can no longer be completed.'));
      } else {
        var qr = el('div', 'arthixpay-qr'); qr.id = 'arthixpay-qr-' + ref;
        card.appendChild(qr);
        card.appendChild(el('div', 'arthixpay-h', 'Scan with any Fonepay-enabled bank or wallet app.'));
        var s = el('div', 'arthixpay-s', 'Waiting for payment...'); s.id = 'arthixpay-state-' + ref;
        card.appendChild(s);
        if (info.mode === 'test') {
          var b = el('button', 'arthixpay-sim', 'Simulate payment (test only)');
          b.type = 'button';
          b.onclick = function () {
            b.disabled = true;
            fetch(base + '/pay/' + ref + '/simulate', { method: 'POST', headers: { Accept: 'application/json' } })
              .then(function () { poll(); }).catch(function () { b.disabled = false; });
          };
          card.appendChild(b);
        }
      }
      var brand = el('div', 'arthixpay-b'); brand.innerHTML = 'Secured by <b>ARTHIXPAY</b>';
      card.appendChild(brand);
      node.appendChild(card);

      if (info.status === 'pending' && info.qr_text) {
        loadQr(function () {
          var box = document.getElementById('arthixpay-qr-' + ref);
          if (box && window.QRCode) new window.QRCode(box, { text: info.qr_text, width: 210, height: 210, correctLevel: window.QRCode.CorrectLevel.M });
          else if (box) box.textContent = info.qr_text;
        });
      }
    }

    function finish(status, info) {
      if (state.done) return;
      state.done = true;
      if (status === 'paid' && typeof opts.onPaid === 'function') opts.onPaid(info);
      if (status === 'expired' && typeof opts.onExpired === 'function') opts.onExpired(info);
      if ((status === 'failed') && typeof opts.onExpired === 'function') opts.onExpired(info);
    }

    var pollTimer;
    var polling = false;
    function schedulePoll(delay) {
      clearTimeout(pollTimer);
      if (!state.done) pollTimer = setTimeout(poll, delay);
    }
    function poll() {
      if (polling || state.done) return;
      polling = true;
      fetch(base + '/pay/' + ref + '/status', { headers: { Accept: 'application/json' }, cache: 'no-store' })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          if (d.status === 'paid') { refresh(); finish('paid', d); return; }
          if (d.status === 'expired' || d.status === 'failed') { refresh(); finish(d.status, d); return; }
          schedulePoll(4000);
        })
        .catch(function () { schedulePoll(5000); })
        .finally(function () { polling = false; });
    }

    document.addEventListener('visibilitychange', function () {
      if (!document.hidden && !polling && !state.done) { clearTimeout(pollTimer); poll(); }
    });

    function refresh() {
      fetch(base + '/pay/' + ref + '/info', { headers: { Accept: 'application/json' }, cache: 'no-store' })
        .then(function (r) { return r.json(); })
        .then(render)
        .catch(function (e) { if (typeof opts.onError === 'function') opts.onError(e); });
    }

    fetch(base + '/pay/' + ref + '/info', { headers: { Accept: 'application/json' } })
      .then(function (r) { if (!r.ok) throw new Error('payment not found'); return r.json(); })
      .then(function (info) {
        render(info);
        if (state.blocked) return;
        if (info.status === 'paid') finish('paid', info);
        else if (info.status === 'pending') schedulePoll(700);
      })
      .catch(function (e) {
        node.innerHTML = '';
        var c = el('div', 'arthixpay-card');
        c.appendChild(el('div', 'arthixpay-s off', 'Could not load this payment.'));
        node.appendChild(c);
        if (typeof opts.onError === 'function') opts.onError(e);
      });
  }

  window.ARTHIXPAY = window.ARTHIXPAY || {};
  window.ARTHIXPAY.mount = mount;
  window.ARTHIXPAY.showError = showError;
  window.ARTHIXPAY.WALLET_MESSAGE = WALLET_MSG;
})();
