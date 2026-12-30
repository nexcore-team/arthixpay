<?php

namespace App\Http\Controllers\Dashboard;

use App\Models\WalletTopUp;
use App\Support\Fonepay\FonepayPortal;
use App\Support\Fonepay\FonepayWalletState;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class WalletTopUpController extends DashboardController
{
    public function create(Request $request): View
    {
        $topup = WalletTopUp::query()->where('business_id', $this->business($request)->id)
            ->where('status', 'pending')->where('expires_at', '>', now())->latest()->firstOrFail();

        return view('app.wallet-topup', compact('topup'));
    }

    /**
     * Prepare the central Fonepay session in the background while the merchant
     * fills in the wallet top-up amount. No QR/payment is created by this route.
     */
    public function warm(Request $request): JsonResponse
    {
        $setting = DB::table('platform_settings')->where('key', 'wallet_fonepay_credentials')->value('value');
        $enabledValue = DB::table('platform_settings')->where('key', 'wallet_fonepay_enabled')->value('value');
        if (! $setting || json_decode((string) $enabledValue, true) !== true) {
            return response()->json(['ready' => false, 'message' => 'Central Fonepay wallet loading is not active.'], 409);
        }

        $storageDir = storage_path('app/private/fonepay-wallet');
        try {
            FonepayWalletState::restore($storageDir);
            $wasReady = FonepayWalletState::isReady($storageDir);

            $encrypted = json_decode((string) $setting, true, 512, JSON_THROW_ON_ERROR);
            $credentials = json_decode(Crypt::decryptString($encrypted), true, 512, JSON_THROW_ON_ERROR);
            $portal = new FonepayPortal(
                $credentials['username'],
                $credentials['password'],
                $credentials['merchant_id'] ?? null,
                $storageDir
            );
            // Refresh a session before it gets close to expiry. A warm session
            // means QR creation only needs the single dynamic-QR provider request.
            $portal->warm();
            FonepayWalletState::persist($storageDir);

            if (! FonepayWalletState::isReady($storageDir)) {
                return response()->json(['ready' => false, 'message' => 'Fonepay session is not ready yet.'], 503);
            }

            return response()->json(['ready' => true, 'cached' => $wasReady]);
        } catch (Throwable $e) {
            report($e);

            return response()->json(['ready' => false, 'message' => 'Fonepay could not be prepared. Check the central FoneBiz account and relay.'], 503);
        } finally {
            try {
                FonepayWalletState::persist($storageDir);
            } catch (Throwable $stateError) {
                report($stateError);
            }
        }
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $business = $this->business($request);
        $data = $request->validate(['amount' => ['required', 'numeric', 'min:10', 'max:100000']]);
        $setting = DB::table('platform_settings')->where('key', 'wallet_fonepay_credentials')->value('value');
        $enabledValue = DB::table('platform_settings')->where('key', 'wallet_fonepay_enabled')->value('value');
        $enabled = $enabledValue !== null && json_decode((string) $enabledValue, true) === true;
        if (! $setting || ! $enabled) {
            $message = 'Instant wallet loading is not ready yet. A platform admin must configure and activate the central Fonepay Biz account first.';
            return $request->expectsJson()
                ? response()->json(['message' => $message], 409)
                : back()->withErrors(['amount' => $message]);
        }

        $storageDir = storage_path('app/private/fonepay-wallet');
        try {
            FonepayWalletState::restore($storageDir);
            $encrypted = json_decode((string) $setting, true, 512, JSON_THROW_ON_ERROR);
            $credentials = json_decode(Crypt::decryptString($encrypted), true, 512, JSON_THROW_ON_ERROR);
            $reference = 'APXW'.strtoupper(bin2hex(random_bytes(8)));
            $amountPaisa = (int) round((float) $data['amount'] * 100);
            $portal = new FonepayPortal(
                $credentials['username'], $credentials['password'], $credentials['merchant_id'] ?? null,
                $storageDir
            );
            $qr = $portal->createDynamicQr($amountPaisa / 100, $reference, $reference);
            $topup = WalletTopUp::query()->create([
                'business_id' => $business->id, 'reference' => $reference, 'amount' => $amountPaisa,
                'qr_payload' => $qr['qr'], 'expires_at' => now()->addMinutes(10),
            ]);
        } catch (Throwable $e) {
            report($e);
            $message = 'Fonepay QR could not be created. Please try again or contact support.';

            return $request->expectsJson()
                ? response()->json(['message' => $message], 502)
                : back()->withErrors(['amount' => $message]);
        } finally {
            // The session is encrypted in Neon so a different Vercel instance can
            // reuse the sign-in instead of making the customer wait for login again.
            try {
                FonepayWalletState::persist($storageDir);
            } catch (Throwable $stateError) {
                report($stateError);
            }
        }

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'pending',
                'reference' => $topup->reference,
                'amount' => $topup->amount / 100,
                'qr' => $topup->qr_payload,
                'expires_at' => $topup->expires_at->toIso8601String(),
                'status_url' => route('app.wallet.topup.status', $topup->reference),
            ], 201);
        }

        return redirect()->route('app.wallet.topup.show', $topup->reference);
    }

    public function show(Request $request, string $reference): View
    {
        $topup = WalletTopUp::query()->where('business_id', $this->business($request)->id)
            ->where('reference', $reference)->firstOrFail();

        return view('app.wallet-topup', compact('topup'));
    }

    public function status(Request $request, string $reference): JsonResponse
    {
        $business = $this->business($request);
        $topup = WalletTopUp::query()
            ->where('business_id', $business->id)
            ->where('reference', $reference)
            ->firstOrFail();

        if ($topup->status !== 'pending') {
            return response()->json(['status' => $topup->status]);
        }
        if ($topup->expires_at->isPast()) {
            $topup->update(['status' => 'expired']);
            return response()->json(['status' => 'expired']);
        }

        // Claim the verification slot atomically. Parallel browser requests or
        // multiple Vercel instances cannot all hit Fonepay for the same QR.
        $claimed = WalletTopUp::query()
            ->where('id', $topup->id)
            ->where('status', 'pending')
            ->where(function ($query) {
                $query->whereNull('last_checked_at')
                    ->orWhere('last_checked_at', '<=', now()->subSeconds(2));
            })
            ->update(['last_checked_at' => now()]);

        if (! $claimed) {
            return response()->json(['status' => 'pending', 'retry_after' => 2]);
        }

        $setting = DB::table('platform_settings')->where('key', 'wallet_fonepay_credentials')->value('value');
        $enabledValue = DB::table('platform_settings')->where('key', 'wallet_fonepay_enabled')->value('value');
        if (! $setting || json_decode((string) $enabledValue, true) !== true) {
            return response()->json(['status' => 'pending']);
        }

        $storageDir = storage_path('app/private/fonepay-wallet');
        try {
            FonepayWalletState::restore($storageDir);
            $encrypted = json_decode((string) $setting, true, 512, JSON_THROW_ON_ERROR);
            $credentials = json_decode(Crypt::decryptString($encrypted), true, 512, JSON_THROW_ON_ERROR);
            $portal = new FonepayPortal(
                $credentials['username'],
                $credentials['password'],
                $credentials['merchant_id'] ?? null,
                $storageDir
            );
            $match = $portal->verifyPayment(
                $topup->reference,
                $topup->amount / 100,
                $topup->created_at->timezone('Asia/Kathmandu')->format('Y-m-d'),
                null,
                [],
                true
            );

            if (! $match || empty($match['transactionId'])) {
                return response()->json(['status' => 'pending']);
            }

            DB::transaction(function () use ($topup, $business, $match) {
                $locked = WalletTopUp::query()->lockForUpdate()->findOrFail($topup->id);
                if ($locked->status !== 'pending') {
                    return;
                }

                $locked->update([
                    'status' => 'paid',
                    'provider_transaction_id' => (string) $match['transactionId'],
                    'paid_at' => now(),
                ]);
                $business->post('top_up', 'Fonepay wallet load '.$locked->reference, $locked->amount, 'completed', 'fonepay');
            });

            return response()->json(['status' => 'paid']);
        } catch (Throwable $e) {
            report($e);

            return response()->json(['status' => 'pending', 'retry_after' => 3]);
        } finally {
            try {
                FonepayWalletState::persist($storageDir);
            } catch (Throwable $stateError) {
                report($stateError);
            }
        }
    }

}
