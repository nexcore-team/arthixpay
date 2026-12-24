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
    css.textContent +=
      '.arthixpay-pay{width:100%;margin-top:14px;min-height:50px;border:0;border-radius:12px;background:#2554ff;color:#fff;font:inherit;font-weight:700;cursor:pointer}' +
      '.arthixpay-bank-overlay{position:fixed;inset:0;background:#10172a77;z-index:2147483000;display:none}' +
      '.arthixpay-bank-sheet{position:fixed;left:0;right:0;bottom:0;max-height:86vh;overflow:auto;background:#fff;border-radius:22px 22px 0 0;padding:20px;z-index:2147483001;color:#10172a;font-family:Figtree,system-ui,sans-serif;transform:translateY(105%);transition:transform .2s}' +
      '.arthixpay-bank-open .arthixpay-bank-overlay{display:block}.arthixpay-bank-open .arthixpay-bank-sheet{transform:none}' +
      '.arthixpay-bank-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:14px}.arthixpay-bank-head h2{font-size:20px;margin:0}' +
      '.arthixpay-bank-close{border:0;border-radius:50%;width:38px;height:38px;background:#f1f4f8;font-size:22px}' +
      '.arthixpay-bank-search{width:100%;height:44px;padding:0 12px;border:1px solid #e5eaf0;border-radius:12px;font:inherit}' +
      '.arthixpay-bank-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px;margin-top:10px}' +
      '.arthixpay-bank-item{border:1px solid #e5eaf0;border-radius:12px;background:#fff;padding:9px 3px;display:flex;flex-direction:column;align-items:center;gap:6px;font:inherit;min-width:0}' +
      '.arthixpay-bank-item img,.arthixpay-bank-fallback{width:40px;height:40px;border-radius:10px;object-fit:cover;background:#f1f4f8}' +
      '.arthixpay-bank-fallback{display:grid;place-items:center;font-weight:700;color:#2554ff}' +
      '.arthixpay-bank-item span:last-child{font-size:11px;font-weight:650;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:100%}' +
      '.arthixpay-bank-label{font-size:12px;font-weight:700;color:#64748b;margin:16px 0 6px}';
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

  var BANK_UA = navigator.userAgent || '';
  var BANK_ANDROID = /Android/i.test(BANK_UA);
  var BANK_IOS = /iPhone|iPad|iPod/i.test(BANK_UA) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
  function addBankChooser(card, qrBox, info, ref, onStatus) {
    var apps = info.apps || [];
    if ((!BANK_ANDROID && !BANK_IOS) || !apps.length || !info.qr_text || !qrBox) return;
    var old = document.getElementById('arthixpay-bank-root');
    if (old) old.parentNode.removeChild(old);
    var trigger = el('button', 'arthixpay-pay', 'Pay with your bank app');
    trigger.type = 'button';
    card.insertBefore(trigger, qrBox);
    var root = el('div'); root.id = 'arthixpay-bank-root';
    var overlay = el('div', 'arthixpay-bank-overlay');
    var sheet = el('section', 'arthixpay-bank-sheet');
    sheet.setAttribute('role', 'dialog'); sheet.setAttribute('aria-modal', 'true');
    var head = el('div', 'arthixpay-bank-head');
    head.appendChild(el('h2', null, 'Choose your bank'));
    var close = el('button', 'arthixpay-bank-close', '×'); close.type = 'button';
    head.appendChild(close);
    var search = el('input', 'arthixpay-bank-search'); search.type = 'search';
    search.placeholder = 'Search your bank or wallet'; search.setAttribute('aria-label', search.placeholder);
    var deepLabel = el('p', 'arthixpay-bank-label', 'Opens with the amount ready');
    var deepGrid = el('div', 'arthixpay-bank-grid');
    var scanLabel = el('p', 'arthixpay-bank-label', 'Wallets and other apps · save QR and scan');
    var scanGrid = el('div', 'arthixpay-bank-grid');
    sheet.appendChild(head); sheet.appendChild(search); sheet.appendChild(deepLabel);
    sheet.appendChild(deepGrid); sheet.appendChild(scanLabel); sheet.appendChild(scanGrid);
    root.appendChild(overlay); root.appendChild(sheet); document.body.appendChild(root);
    function closeSheet() { document.documentElement.classList.remove('arthixpay-bank-open'); }
    trigger.onclick = function () { document.documentElement.classList.add('arthixpay-bank-open'); };
    overlay.onclick = closeSheet; close.onclick = closeSheet;
    function storeUrl(a) {
      if (BANK_IOS && a.ios) return 'https://apps.apple.com/app/id' + a.ios;
      return a.android ? 'https://play.google.com/store/apps/details?id=' + encodeURIComponent(a.android) : '';
    }
    function openApp(a, url) {
      if (BANK_ANDROID) { window.location.href = url; return; }
      var left = false, onHide = function () { if (document.hidden) left = true; };
      document.addEventListener('visibilitychange', onHide);
      window.location.href = url;
      setTimeout(function () {
        document.removeEventListener('visibilitychange', onHide);
        if (!left && !document.hidden) window.alert(a.name + ' did not open. Is the app installed?');
      }, 1400);
    }
    function launch(a) {
      closeSheet();
      var fallback = ';S.browser_fallback_url=' + encodeURIComponent(storeUrl(a)), url = '';
      if (a.applink) {
        url = BANK_ANDROID && a.android
          ? 'intent://' + a.applink.replace(/^https:\/\//, '') + '#Intent;scheme=https;package=' + a.android + fallback + ';end'
          : a.applink;
      } else if (a.scheme) {
        var host = a.kind === 'deep' ? 'payment' : '';
        var payload = a.kind === 'deep' ? '/?qrPayload=' + encodeURIComponent(info.qr_text) : '';
        url = BANK_ANDROID && a.android
          ? 'intent://' + host + payload + '#Intent;scheme=' + a.scheme + ';package=' + a.android + fallback + ';end'
          : a.scheme + '://' + host + payload;
      }
      if (onStatus) onStatus('Finish the payment in ' + a.name + ', then return here.');
      if (a.kind === 'scan') {
        var canvas = qrBox.querySelector('canvas'), img = qrBox.querySelector('img'), data = canvas ? canvas.toDataURL('image/png') : (img ? img.src : '');
        if (!data) { window.alert('QR is still loading. Please try again.'); return; }
        var link = document.createElement('a'); link.href = data; link.download = 'ARTHIXPAY-QR-' + ref + '.png';
        document.body.appendChild(link); link.click(); link.parentNode.removeChild(link);
        if (url) setTimeout(function () { openApp(a, url); }, 700);
        return;
      }
      if (url) openApp(a, url);
    }
    var buttons = [];
    apps.forEach(function (a) {
      var b = el('button', 'arthixpay-bank-item'); b.type = 'button';
      if (a.logo) { var img = document.createElement('img'); img.src = a.logo; img.alt = ''; img.loading = 'lazy'; b.appendChild(img); }
      else b.appendChild(el('span', 'arthixpay-bank-fallback', (a.name || '?').charAt(0)));
      b.appendChild(el('span', null, a.name)); b.dataset.name = ((a.name || '') + ' ' + (a.app || '')).toLowerCase();
      b.onclick = function () { launch(a); };
      (a.kind === 'deep' ? deepGrid : scanGrid).appendChild(b); buttons.push(b);
    });
    search.oninput = function () {
      var q = search.value.trim().toLowerCase();
      buttons.forEach(function (b) { b.hidden = q !== '' && b.dataset.name.indexOf(q) < 0; });
    };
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
        addBankChooser(card, document.getElementById('arthixpay-qr-' + ref), info, ref, function (msg) {
          var status = document.getElementById('arthixpay-state-' + ref);
          if (status) status.textContent = msg;
        });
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

    function poll() {
      fetch(base + '/pay/' + ref + '/status', { headers: { Accept: 'application/json' }, cache: 'no-store' })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          if (d.status === 'paid') { refresh(); finish('paid', d); return; }
          if (d.status === 'expired' || d.status === 'failed') { refresh(); finish(d.status, d); return; }
          setTimeout(poll, 4000);
        })
        .catch(function () { setTimeout(poll, 5000); });
    }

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
        else if (info.status === 'pending') setTimeout(poll, 4000);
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
