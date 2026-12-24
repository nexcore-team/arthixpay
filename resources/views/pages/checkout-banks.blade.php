@php
    $pending = $tx->status === 'pending' && ! ($walletError ?? null);
    $deep = array_values(array_filter($apps, fn ($a) => $a['kind'] === 'deep'));
    $scan = array_values(array_filter($apps, fn ($a) => $a['kind'] !== 'deep'));
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#10172A">
    <title>Pay {{ $business->name }} · Rs {{ $amount }}</title>
    @if ($pending)<link rel="preload" as="script" href="{{ asset('js/qrcode.min.js') }}">@endif
    <style>
        *{box-sizing:border-box}body{margin:0;background:#f5f7fb;color:#10172a;font:15px/1.5 Figtree,system-ui,sans-serif}
        .top{background:#fff;border-bottom:1px solid #e5eaf0;padding:16px 20px;display:flex;align-items:center;gap:12px}
        .mark{width:38px;height:38px;border-radius:12px;background:#2554ff;color:#fff;display:grid;place-items:center;font-weight:800}
        .top strong{font-size:17px;flex:1}.tag{font-size:12px;background:#e9efff;color:#1b45d9;padding:4px 9px;border-radius:20px}
        .wrap{max-width:480px;margin:28px auto;padding:0 16px}.card{background:#fff;border:1px solid #e5eaf0;border-radius:20px;padding:24px;box-shadow:0 10px 35px #10172a0a;text-align:center}
        .muted{color:#64748b;font-size:13px}.amount{font-size:38px;font-weight:800;letter-spacing:-1px;margin:8px 0}
        .btn{width:100%;min-height:52px;border:0;border-radius:13px;background:#2554ff;color:#fff;font:inherit;font-weight:700;cursor:pointer;margin-top:12px}
        .btn.secondary{background:#fff;color:#10172a;border:1px solid #e5eaf0}.qr{margin:18px auto 8px;padding:12px;border:1px solid #e5eaf0;border-radius:14px;width:max-content;max-width:100%}
        .qr canvas,.qr img{max-width:100%;height:auto}.status{margin-top:16px;background:#fff7df;color:#8a5a00;padding:12px;border-radius:12px;font-weight:600}
        .error{background:#fdecec;color:#b42318;padding:14px;border-radius:12px}.success{background:#e9efff;color:#1b45d9;padding:14px;border-radius:12px}
        .foot{font-size:12px;color:#64748b;margin-top:22px}.sheet-bg{position:fixed;inset:0;background:#10172a77;display:none;z-index:50}
        .sheet{position:fixed;left:0;right:0;bottom:0;max-height:86vh;overflow:auto;background:#fff;border-radius:22px 22px 0 0;padding:20px;transform:translateY(105%);transition:transform .2s;z-index:51}
        body.open .sheet-bg{display:block}body.open .sheet{transform:none}.sheet-head{display:flex;justify-content:space-between;align-items:center}
        .sheet-head h2{font-size:20px;margin:0 0 14px}.close{border:0;background:#f1f4f8;border-radius:50%;width:38px;height:38px;font-size:22px}
        #bank-search{width:100%;height:46px;border:1px solid #e5eaf0;border-radius:12px;padding:0 13px;font:inherit;margin-bottom:12px}
        .section{font-size:13px;font-weight:700;color:#64748b;margin:16px 0 9px}.grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:9px}
        .bank{border:1px solid #e5eaf0;background:#fff;border-radius:13px;padding:10px 4px;display:flex;align-items:center;flex-direction:column;gap:7px;min-width:0;font:inherit;cursor:pointer}
        .bank img,.logo-fallback{width:42px;height:42px;border-radius:11px;object-fit:cover;background:#f1f4f8}
        .logo-fallback{display:grid;place-items:center;font-weight:800;color:#2554ff}.bank span:last-child{font-size:11px;font-weight:650;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:100%}
        @media(min-width:820px){.wrap{margin-top:50px}.sheet-bg,.sheet{display:none!important}.btn.mobile{display:none}.qr{display:block!important}}
    </style>
</head>
<body>
<header class="top"><div class="mark">{{ strtoupper(mb_substr($business->name, 0, 1)) }}</div><strong>{{ $business->name }}</strong>@if ($tx->mode === 'test')<span class="tag">Test mode</span>@endif</header>
<main class="wrap"><section class="card">
    <p class="muted">Order {{ $tx->order_id }}@if ($tx->remarks) · {{ $tx->remarks }}@endif</p>
    <div class="amount">Rs. {{ $amount }}</div>
    @if ($pending && isset($expiresAt) && $expiresAt)<p class="muted" id="expiry" data-ends="{{ $expiresAt->getTimestamp() }}">QR expires in <b>--:--</b></p>@endif
    @if ($tx->status === 'pending' && ($walletError ?? null))
        <div class="error" role="alert">{{ $walletError }}</div>
    @elseif ($pending)
        <button class="btn mobile" id="open-banks" type="button">Pay with your bank app</button>
        <button class="btn secondary" id="toggle-qr" type="button">Hide QR</button>
        <div class="qr" id="qr"><div id="qr-code"></div></div>
        <p class="muted">Scan with any Fonepay-enabled bank or wallet app.</p>
        <div class="status" id="status">Waiting for payment…</div>
        @if ($tx->mode === 'test')
            <form method="POST" action="{{ route('checkout.simulate', $tx->reference) }}">@csrf<button class="btn secondary" type="submit">Simulate payment (test only)</button></form>
        @endif
    @elseif ($tx->status === 'paid')
        <div class="success">Payment received successfully.</div>
        @if ($tx->return_url)<p class="muted">Returning to the store…</p>@endif
    @else
        <div class="error">This payment has expired or cannot be completed. Please create a new payment.</div>
    @endif
    <p class="foot">Secured by <strong>ARTHIXPAY</strong> · Fonepay QR</p>
</section></main>
@if ($pending)
<div class="sheet-bg" id="sheet-bg"></div>
<section class="sheet" id="bank-sheet" role="dialog" aria-modal="true" aria-labelledby="bank-title">
    <div class="sheet-head"><h2 id="bank-title">Choose your bank</h2><button class="close" id="close-banks" type="button" aria-label="Close">×</button></div>
    <input id="bank-search" type="search" placeholder="Search your bank or wallet" autocomplete="off">
    <p class="section">Opens with amount ready</p>
    <div class="grid" id="deep-apps">
    @foreach ($deep as $app)
        <button class="bank" type="button" data-app="{{ $app['id'] }}" data-name="{{ strtolower($app['name'].' '.$app['app']) }}">
            @if (!empty($app['logo']) && is_file(public_path('img/providers/'.$app['logo'].'.webp')))<img src="{{ asset('img/providers/'.$app['logo'].'.webp') }}" alt="" loading="lazy">@else<span class="logo-fallback">{{ mb_substr($app['name'],0,1) }}</span>@endif
            <span>{{ $app['name'] }}</span>
        </button>
    @endforeach
    </div>
    <p class="section">Wallets and other apps · Save QR and scan from photos</p>
    <div class="grid" id="scan-apps">
    @foreach ($scan as $app)
        <button class="bank" type="button" data-app="{{ $app['id'] }}" data-name="{{ strtolower($app['name'].' '.$app['app']) }}">
            @if (!empty($app['logo']) && is_file(public_path('img/providers/'.$app['logo'].'.webp')))<img src="{{ asset('img/providers/'.$app['logo'].'.webp') }}" alt="" loading="lazy">@else<span class="logo-fallback">{{ mb_substr($app['name'],0,1) }}</span>@endif
            <span>{{ $app['name'] }}</span>
        </button>
    @endforeach
    </div>
</section>
<script src="{{ asset('js/qrcode.min.js') }}"></script>
<script>
(function(){
    var apps=@json($apps), qrText=@json($tx->qr_text), ref=@json($tx->reference), amount=@json($amount), shop=@json($business->name);
    var statusUrl=@json(route('checkout.status',$tx->reference)), returnUrl=@json($tx->return_url), mode=@json($tx->mode);
    var byId={}; apps.forEach(function(a){byId[a.id]=a;});
    var $=function(id){return document.getElementById(id);};
    if(window.QRCode && qrText) new QRCode($('qr-code'),{text:qrText,width:220,height:220,correctLevel:QRCode.CorrectLevel.M});
    $('open-banks').addEventListener('click',function(){document.body.classList.add('open');});
    $('close-banks').addEventListener('click',function(){document.body.classList.remove('open');});
    $('sheet-bg').addEventListener('click',function(){document.body.classList.remove('open');});
    $('toggle-qr').addEventListener('click',function(){var q=$('qr');q.hidden=!q.hidden;this.textContent=q.hidden?'Show QR to scan':'Hide QR';});
    $('bank-search').addEventListener('input',function(){var q=this.value.trim().toLowerCase();document.querySelectorAll('.bank').forEach(function(b){b.hidden=q!==''&&b.dataset.name.indexOf(q)<0;});});
    function storeUrl(a){return isIOS&&a.ios?'https://apps.apple.com/app/id'+a.ios:(a.android?'https://play.google.com/store/apps/details?id='+encodeURIComponent(a.android):'');}
    var ua=navigator.userAgent||'',isAndroid=/Android/i.test(ua),isIOS=/iPhone|iPad|iPod/i.test(ua)||(navigator.platform==='MacIntel'&&navigator.maxTouchPoints>1);
    function openApp(a,url){if(isAndroid){location.href=url;return;}var hidden=false,fn=function(){if(document.hidden)hidden=true;};document.addEventListener('visibilitychange',fn);location.href=url;setTimeout(function(){document.removeEventListener('visibilitychange',fn);if(!hidden&&!document.hidden)alert(a.name+' did not open. Is the app installed?');},1400);}
    function launch(a){
        document.body.classList.remove('open');
        var fallback=';S.browser_fallback_url='+encodeURIComponent(storeUrl(a)),url='';
        if(a.applink){url=isAndroid&&a.android?'intent://'+a.applink.replace(/^https:\\/\\//,'')+'#Intent;scheme=https;package='+a.android+fallback+';end':a.applink;}
        else if(a.scheme){var host=a.kind==='deep'?'payment':'',payload=a.kind==='deep'?'/?qrPayload='+encodeURIComponent(qrText):'';url=isAndroid&&a.android?'intent://'+host+payload+'#Intent;scheme='+a.scheme+';package='+a.android+fallback+';end':a.scheme+'://'+host+payload;}
        if(a.kind==='scan'){
            var canvas=$('qr-code').querySelector('canvas'),img=$('qr-code').querySelector('img'),data=canvas?canvas.toDataURL('image/png'):(img?img.src:'');
            if(data){var link=document.createElement('a');link.href=data;link.download='ARTHIXPAY-QR-'+ref+'.png';document.body.appendChild(link);link.click();link.remove();}
            if(!url){alert('QR saved. Open '+a.name+' and scan it from your photos.');return;}
            setTimeout(function(){openApp(a,url);},700);return;
        }
        if(url)openApp(a,url);
    }
    document.querySelectorAll('.bank').forEach(function(b){b.addEventListener('click',function(){var a=byId[b.dataset.app];if(a)launch(a);});});
    function poll(){fetch(statusUrl,{headers:{Accept:'application/json'},cache:'no-store'}).then(function(r){return r.json();}).then(function(d){if(d.status==='paid'){location.href=d.return_url||returnUrl||location.href;return;}if(d.status==='expired'||d.status==='failed'){location.reload();return;}setTimeout(poll,4000);}).catch(function(){setTimeout(poll,6000);});}
    setTimeout(poll,4000);document.addEventListener('visibilitychange',function(){if(!document.hidden)poll();});
    var expiry=$('expiry');if(expiry){var ends=Number(expiry.dataset.ends)*1000;function tick(){var left=Math.max(0,Math.round((ends-Date.now())/1000));expiry.querySelector('b').textContent=Math.floor(left/60)+':'+String(left%60).padStart(2,'0');if(left)setTimeout(tick,1000);}tick();}
    if(mode==='test'){} 
})();
</script>
@endif
@if ($tx->status === 'paid' && $tx->return_url)<script>setTimeout(function(){location.href=@json($tx->return_url);},1800);</script>@endif
</body>
</html>