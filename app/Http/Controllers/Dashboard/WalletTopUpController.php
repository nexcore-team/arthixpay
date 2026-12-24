<?php

namespace App\Http\Controllers\Dashboard;

use App\Models\WalletTopUp;
use App\Support\Fonepay\FonepayPortal;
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

    public function store(Request $request): RedirectResponse
    {
        $business = $this->business($request);
        $data = $request->validate(['amount' => ['required', 'numeric', 'min:10', 'max:100000']]);
        $setting = DB::table('platform_settings')->where('key', 'wallet_fonepay_credentials')->value('value');
        $enabledValue = DB::table('platform_settings')->where('key', 'wallet_fonepay_enabled')->value('value');
        $enabled = $enabledValue !== null && json_decode((string) $enabledValue, true) === true;
        abort_unless($setting && $enabled, 503, 'Instant wallet loading is not active yet.');

        try {
            $encrypted = json_decode((string) $setting, true, 512, JSON_THROW_ON_ERROR);
            $credentials = json_decode(Crypt::decryptString($encrypted), true, 512, JSON_THROW_ON_ERROR);
            $reference = 'APXW'.strtoupper(bin2hex(random_bytes(8)));
            $amountPaisa = (int) round((float) $data['amount'] * 100);
            $portal = new FonepayPortal(
                $credentials['username'], $credentials['password'], $credentials['merchant_id'] ?? null,
                storage_path('app/private/fonepay-wallet')
            );
            $qr = $portal->createDynamicQr($amountPaisa / 100, $reference, $reference);
            $topup = WalletTopUp::query()->create([
                'business_id' => $business->id, 'reference' => $reference, 'amount' => $amountPaisa,
                'qr_payload' => $qr['qr'], 'expires_at' => now()->addMinutes(10),
            ]);
        } catch (Throwable $e) {
            report($e);
            return back()->withErrors(['amount' => 'Fonepay QR could not be created. Please try again or contact support.']);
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
        $topup = WalletTopUp::query()->where('business_id', $business->id)->where('reference', $reference)->firstOrFail();
        if ($topup->status !== 'pending') {
            return response()->json(['status' => $topup->status]);
        }
        $setting = DB::table('platform_settings')->where('key', 'wallet_fonepay_credentials')->value('value');
        if (! $setting || json_decode((string) DB::table('platform_settings')->where('key', 'wallet_fonepay_enabled')->value('value'), true) !== true) return response()->json(['status' => 'pending']);
        try {
            $encrypted = json_decode((string) $setting, true, 512, JSON_THROW_ON_ERROR);
            $credentials = json_decode(Crypt::decryptString($encrypted), true, 512, JSON_THROW_ON_ERROR);
            $portal = new FonepayPortal($credentials['username'], $credentials['password'], $credentials['merchant_id'] ?? null, storage_path('app/private/fonepay-wallet'));
            $match = $portal->verifyPayment($topup->reference, $topup->amount / 100, $topup->created_at->timezone('Asia/Kathmandu')->format('Y-m-d'));
            if (! $match || empty($match['transactionId'])) {
                // Expire only after Fonepay has answered, so a payment made just before the deadline is not lost.
                if (! $topup->expires_at->isPast()) return response()->json(['status' => 'pending']);
                WalletTopUp::query()->whereKey($topup->id)->where('status', 'pending')->update(['status' => 'expired']);
                return response()->json(['status' => 'expired']);
            }

            DB::transaction(function () use ($topup, $business, $match) {
                $locked = WalletTopUp::query()->lockForUpdate()->findOrFail($topup->id);
                if ($locked->status !== 'pending') return;
                $locked->update(['status' => 'paid', 'provider_transaction_id' => (string) $match['transactionId'], 'paid_at' => now()]);
                $business->post('top_up', 'Fonepay wallet load '.$locked->reference, $locked->amount, 'completed', 'fonepay');
            });
            return response()->json(['status' => 'paid']);
        } catch (Throwable $e) {
            report($e);
            return response()->json(['status' => 'pending']);
        }
    }
}
