<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\FonepayWalletSettingsController;
use App\Http\Controllers\Auth\EmailCodeController;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\Dashboard\CredentialController;
use App\Http\Controllers\Dashboard\GatewayController;
use App\Http\Controllers\Dashboard\OverviewController;
use App\Http\Controllers\Dashboard\PaymentLinkController as DashboardPaymentLinkController;
use App\Http\Controllers\Dashboard\ProfileController;
use App\Http\Controllers\Dashboard\SubscriptionController;
use App\Http\Controllers\Dashboard\TeamController;
use App\Http\Controllers\Dashboard\TransactionController;
use App\Http\Controllers\Dashboard\VerificationController;
use App\Http\Controllers\Dashboard\WalletController;
use App\Http\Controllers\Dashboard\WalletTopUpController;
use App\Http\Controllers\Dashboard\WebhookLogController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PaymentLinkController;
use App\Http\Middleware\LoadBusiness;
use App\Http\Middleware\PlatformAdmin;
use Illuminate\Support\Facades\Route;

Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/demo', [PageController::class, 'demo'])->name('demo');
Route::get('/faq', [PageController::class, 'faq'])->name('faq');
Route::redirect('/support', '/contact')->name('support');
Route::get('/docs', [PageController::class, 'docs'])->name('docs');
Route::get('/contact', [PageController::class, 'contact'])->name('contact');
Route::post('/contact', [ContactController::class, 'store'])
    ->middleware('throttle:contact')
    ->name('contact.store');
Route::get('/terms', [PageController::class, 'terms'])->name('terms');
Route::get('/privacy', [PageController::class, 'privacy'])->name('privacy');

// Hosted checkout — the page a customer is sent to by checkout_url.
Route::get('/pay/{reference}', [CheckoutController::class, 'show'])->where('reference', '[A-Za-z0-9]+')->name('checkout');
Route::get('/pay/{reference}/info', [CheckoutController::class, 'info'])->where('reference', '[A-Za-z0-9]+')->name('checkout.info');
Route::get('/pay/{reference}/status', [CheckoutController::class, 'status'])->where('reference', '[A-Za-z0-9]+')->name('checkout.status');
Route::post('/pay/{reference}/open', [CheckoutController::class, 'open'])->where('reference', '[A-Za-z0-9]+')->middleware('throttle:30,1')->name('checkout.open');
Route::post('/pay/{reference}/simulate', [CheckoutController::class, 'simulate'])->where('reference', '[A-Za-z0-9]+')->name('checkout.simulate');

// Payment links — a shareable customer page that starts a normal Fonepay checkout.
Route::get('/l/{code}', [PaymentLinkController::class, 'show'])->where('code', '[A-Za-z0-9]+')->name('payment-link.show');
Route::post('/l/{code}', [PaymentLinkController::class, 'pay'])->where('code', '[A-Za-z0-9]+')->middleware('throttle:20,1')->name('payment-link.pay');
Route::post('/l/{code}/warm', [PaymentLinkController::class, 'warm'])->where('code', '[A-Za-z0-9]+')->middleware('throttle:30,1')->name('payment-link.warm');
Route::get('/refunds', [PageController::class, 'refunds'])->name('refunds');
Route::get('/acceptable-use', [PageController::class, 'acceptableUse'])->name('acceptable-use');
Route::get('/security', [PageController::class, 'security'])->name('security');
Route::get('/sitemap.xml', [PageController::class, 'sitemap'])->name('sitemap');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::get('/login/code', [EmailCodeController::class, 'show'])->name('login.code');
    Route::get('/register', [RegisterController::class, 'show'])->name('register');
    Route::get('/forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');

    Route::middleware('throttle:account')->group(function () {
        Route::post('/login', [LoginController::class, 'store'])->name('login.store');
        Route::post('/login/code', [EmailCodeController::class, 'send'])->name('login.code.send');
        Route::post('/login/code/resend', [EmailCodeController::class, 'resend'])->name('login.code.resend');
        Route::post('/login/code/verify', [EmailCodeController::class, 'verify'])->name('login.code.verify');
        Route::post('/register', [RegisterController::class, 'store'])->name('register.store');
        Route::post('/forgot-password', [PasswordResetController::class, 'email'])->name('password.email');
        Route::post('/reset-password', [PasswordResetController::class, 'update'])->name('password.update');
        Route::get('/auth/google', [GoogleController::class, 'redirect'])->name('google');
        Route::get('/auth/google/callback', [GoogleController::class, 'callback'])->name('google.callback');
    });
});

// Short, memorable link to the platform admin panel.
Route::redirect('/operator', '/admin')->name('operator');

// "auth.session" signs out other browsers when the password changes.
Route::middleware(['auth', 'auth.session'])->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    // Platform admin panel for ARTHIXPAY operators (ARTHIXPAY_ADMIN_EMAILS). Others get 404.
    Route::middleware(PlatformAdmin::class)->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [AdminController::class, 'index'])->name('overview');
        Route::get('/approvals', [AdminController::class, 'approvals'])->name('approvals');
        Route::get('/clients', [AdminController::class, 'clients'])->name('clients');
        Route::get('/clients/{business}', [AdminController::class, 'client'])->name('client');
        Route::get('/clients/{business}/documents/{key}', [AdminController::class, 'document'])->whereIn('key', ['registration', 'pan', 'identity'])->name('document');
        Route::post('/clients/{business}/verify', [AdminController::class, 'verify'])->name('verify');
        Route::post('/clients/{business}/plan', [AdminController::class, 'plan'])->name('plan');
        Route::post('/clients/{business}/set-plan', [AdminController::class, 'setPlan'])->name('set-plan');
        Route::post('/clients/{business}/wallet', [AdminController::class, 'wallet'])->name('wallet');
        Route::post('/clients/{business}/extend', [AdminController::class, 'extend'])->name('extend');
        Route::post('/clients/{business}/suspend', [AdminController::class, 'suspend'])->name('suspend');
        Route::get('/plans', [AdminController::class, 'plans'])->name('plans');
        Route::post('/plans', [AdminController::class, 'savePlans'])->name('plans.save');
        Route::get('/providers', [AdminController::class, 'providers'])->name('providers');
        Route::get('/fonepay-wallet', [FonepayWalletSettingsController::class, 'edit'])->name('fonepay-wallet');
        Route::post('/fonepay-wallet', [FonepayWalletSettingsController::class, 'save'])->name('fonepay-wallet.save');
        Route::post('/fonepay-wallet/activate', [FonepayWalletSettingsController::class, 'activate'])->name('fonepay-wallet.activate');
        Route::get('/users', [AdminController::class, 'users'])->name('users');
    });

    Route::middleware(LoadBusiness::class)->prefix('dashboard')->group(function () {
        Route::get('/', [OverviewController::class, 'index'])->name('dashboard');

        Route::name('app.')->group(function () {
            Route::get('/api-credentials', [CredentialController::class, 'index'])->name('keys');
            Route::get('/payment-gateway', [GatewayController::class, 'index'])->name('gateways');
            Route::get('/payment-gateway/fonepay/test-status', [GatewayController::class, 'qrStatus'])->name('gateways.qr.status');
            Route::get('/wallet-ledger', [WalletController::class, 'index'])->name('wallet');
            Route::get('/wallet-ledger/export', [WalletController::class, 'export'])->name('wallet.export');
            Route::post('/wallet-ledger/top-up', [WalletTopUpController::class, 'store'])->name('wallet.topup.store');
            Route::get('/wallet-ledger/top-up/{reference}', [WalletTopUpController::class, 'show'])->where('reference', '[A-Za-z0-9]+')->name('wallet.topup.show');
            Route::get('/wallet-ledger/top-up/{reference}/status', [WalletTopUpController::class, 'status'])->where('reference', '[A-Za-z0-9]+')->name('wallet.topup.status');
            Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions');
            Route::get('/transactions/export', [TransactionController::class, 'export'])->name('transactions.export');
            Route::get('/payment-links', [DashboardPaymentLinkController::class, 'index'])->name('payment-links');
            Route::get('/payment-links/create', [DashboardPaymentLinkController::class, 'create'])->name('payment-links.create');
            Route::get('/subscription', [SubscriptionController::class, 'index'])->name('subscription');
            Route::get('/team', [TeamController::class, 'index'])->name('team');
            Route::get('/verification', [VerificationController::class, 'index'])->name('verification');
            Route::get('/developer-docs', [OverviewController::class, 'docs'])->name('docs');
            Route::get('/profile', [ProfileController::class, 'index'])->name('profile');
            Route::get('/people/{member}/photo', [ProfileController::class, 'showAvatar'])->whereNumber('member')->name('avatar');
            Route::get('/services', [OverviewController::class, 'services'])->name('services');

            Route::middleware('throttle:account')->group(function () {
                Route::post('/api-credentials', [CredentialController::class, 'store'])->name('keys.store');
                Route::delete('/api-credentials/{key}', [CredentialController::class, 'destroy'])->whereNumber('key')->name('keys.destroy');
                Route::post('/payment-links', [DashboardPaymentLinkController::class, 'store'])->name('payment-links.store');
                Route::post('/payment-links/{link}/toggle', [DashboardPaymentLinkController::class, 'toggle'])->whereNumber('link')->name('payment-links.toggle');
                Route::delete('/payment-links/{link}', [DashboardPaymentLinkController::class, 'destroy'])->whereNumber('link')->name('payment-links.destroy');
                Route::put('/webhook', [CredentialController::class, 'webhook'])->name('webhook');
                Route::post('/webhook/secret', [CredentialController::class, 'rotate'])->name('webhook.rotate');
                Route::put('/payment-gateway/{channel}', [GatewayController::class, 'update'])->where('channel', '[a-z_]+')->name('gateways.update');
                Route::post('/payment-gateway/{channel}/toggle', [GatewayController::class, 'toggle'])->where('channel', '[a-z_]+')->name('gateways.toggle');
                Route::post('/payment-gateway/fonepay/test-qr', [GatewayController::class, 'qr'])->name('gateways.qr');
                Route::post('/payment-gateway/fonepay/warm', [GatewayController::class, 'warm'])->name('gateways.warm');
                Route::put('/subscription', [SubscriptionController::class, 'update'])->name('subscription.update');
                Route::post('/team', [TeamController::class, 'invite'])->name('team.invite');
                Route::put('/team/{member}', [TeamController::class, 'role'])->whereNumber('member')->name('team.role');
                Route::delete('/team/{member}', [TeamController::class, 'remove'])->whereNumber('member')->name('team.remove');
                Route::delete('/team/invitations/{invitation}', [TeamController::class, 'cancel'])->whereNumber('invitation')->name('team.cancel');
                Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
                Route::post('/profile/photo', [ProfileController::class, 'avatar'])->name('profile.avatar');
                Route::delete('/profile/photo', [ProfileController::class, 'removeAvatar'])->name('profile.avatar.remove');
                Route::put('/profile/password', [ProfileController::class, 'password'])->name('profile.password');
                Route::post('/verification', [VerificationController::class, 'store'])->name('verification.store');

                Route::get('/webhook-logs', [WebhookLogController::class, 'index'])->name('webhook.logs');
                Route::post('/webhook-logs/{attempt}/resend', [WebhookLogController::class, 'resend'])->whereNumber('attempt')->name('webhook.resend');
            });
        });
    });
});

// TEMP: reachability probe for Fonepay from the deployed container (removed after diagnosis).
Route::get('/__diag/net-7c1f9a3e5b', function (\Illuminate\Http\Request $request) {
    if (! hash_equals('k9f2x7q4m1', (string) $request->query('k'))) {
        abort(404);
    }

    $specs = [
        'lookup' => ['POST', 'https://corporate-kong.fonepay.com/corporate/auth/authentication/email-lookup', '{"emailOrUsername":"probe_invalid_user_for_timing","clientCode":"CORPORATE_USER"}', 15, 20],
        'fonebiz' => ['GET', 'https://fonebiz.fonepay.com/', null, 15, 20],
        'control' => ['GET', 'https://www.google.com/generate_204', null, 5, 8],
    ];
    $mh = curl_multi_init();
    $handles = [];
    foreach ($specs as $name => [$method, $url, $body, $connect, $total]) {
        $ch = curl_init($url);
        $opts = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_CONNECTTIMEOUT => $connect,
            CURLOPT_TIMEOUT => $total,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_HTTPHEADER => ['Accept: application/json, text/plain, */*', 'Content-Type: application/json', 'Origin: https://fonebiz.fonepay.com', 'Referer: https://fonebiz.fonepay.com/'],
        ];
        if ($body !== null) {
            $opts[CURLOPT_POSTFIELDS] = $body;
        }
        curl_setopt_array($ch, $opts);
        curl_multi_add_handle($mh, $ch);
        $handles[$name] = $ch;
    }
    $running = null;
    $t0 = microtime(true);
    do {
        $status = curl_multi_exec($mh, $running);
        if ($running) {
            curl_multi_select($mh, 1.0);
        }
    } while ($running && $status === CURLM_OK && microtime(true) - $t0 < 25);
    $out = [];
    foreach ($handles as $name => $ch) {
        $body = curl_multi_getcontent($ch);
        $out[$name] = [
            'errno' => curl_errno($ch),
            'error' => curl_error($ch),
            'http' => curl_getinfo($ch, CURLINFO_RESPONSE_CODE),
            'primary_ip' => curl_getinfo($ch, CURLINFO_PRIMARY_IP),
            'local_ip' => curl_getinfo($ch, CURLINFO_LOCAL_IP),
            'dns_ms' => round(curl_getinfo($ch, CURLINFO_NAMELOOKUP_TIME) * 1000, 1),
            'connect_ms' => round(curl_getinfo($ch, CURLINFO_CONNECT_TIME) * 1000, 1),
            'tls_ms' => round(curl_getinfo($ch, CURLINFO_APPCONNECT_TIME) * 1000, 1),
            'first_byte_ms' => round(curl_getinfo($ch, CURLINFO_STARTTRANSFER_TIME) * 1000, 1),
            'total_ms' => round(curl_getinfo($ch, CURLINFO_TOTAL_TIME) * 1000, 1),
            'body' => substr((string) $body, 0, 180),
        ];
        curl_multi_remove_handle($mh, $ch);
        curl_close($ch);
    }
    curl_multi_close($mh);

    return response()->json([
        'region' => getenv('VERCEL_REGION') ?: null,
        'php' => PHP_VERSION,
        'curl' => curl_version()['version'] ?? null,
        'dns_v4' => gethostbynamel('corporate-kong.fonepay.com'),
        'probes' => $out,
        'elapsed_ms' => round((microtime(true) - $t0) * 1000, 1),
    ]);
})->middleware('throttle:20,1');
