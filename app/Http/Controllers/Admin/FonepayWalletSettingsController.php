<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Fonepay\FonepayPortal;
use App\Support\Fonepay\FonepayWalletState;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

class FonepayWalletSettingsController extends Controller
{
    private const KEY = 'wallet_fonepay_credentials';
    private const ENABLED = 'wallet_fonepay_enabled';

    public function edit(): View
    {
        $configured = DB::table('platform_settings')->where('key', self::KEY)->exists();
        $enabledValue = DB::table('platform_settings')->where('key', self::ENABLED)->value('value');
        $enabled = $enabledValue !== null && json_decode((string) $enabledValue, true) === true;
        $storageDir = storage_path('app/private/fonepay-wallet');
        FonepayWalletState::restore($storageDir);
        $warmed = FonepayWalletState::isReady($storageDir);

        return view('admin.fonepay-wallet', compact('configured', 'enabled', 'warmed'));
    }

    public function activate(): RedirectResponse
    {
        abort_unless(DB::table('platform_settings')->where('key', self::KEY)->exists(), 422);
        $storageDir = storage_path('app/private/fonepay-wallet');
        FonepayWalletState::restore($storageDir);
        if (! FonepayWalletState::isReady($storageDir)) {
            return back()->withErrors(['activation' => 'Fonepay sign-in is not ready. Save and verify the central Fonepay Biz credentials again before activation.']);
        }

        DB::table('platform_settings')->updateOrInsert(['key' => self::ENABLED], ['value' => json_encode(true, JSON_THROW_ON_ERROR), 'updated_at' => now(), 'created_at' => now()]);

        return back()->with('status', 'Central Fonepay wallet loading activated. Monitor the first small-value transactions closely.');
    }

    public function save(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $encrypted = Crypt::encryptString(json_encode([
            'username' => trim($data['username']),
            'password' => $data['password'],
        ], JSON_THROW_ON_ERROR));

        DB::table('platform_settings')->updateOrInsert(
            ['key' => self::KEY],
            ['value' => json_encode($encrypted, JSON_THROW_ON_ERROR), 'updated_at' => now(), 'created_at' => now()],
        );

        DB::table('platform_settings')->updateOrInsert(['key' => self::ENABLED], ['value' => json_encode(false, JSON_THROW_ON_ERROR), 'updated_at' => now(), 'created_at' => now()]);

        // A new credential must never reuse an old account's token/cookie files.
        $storageDir = storage_path('app/private/fonepay-wallet');
        FonepayWalletState::forget($storageDir);

        try {
            $portal = new FonepayPortal(trim($data['username']), $data['password'], null, $storageDir);
            $portal->warm();
            FonepayWalletState::persist($storageDir);

            if (! FonepayWalletState::isReady($storageDir)) {
                throw new \RuntimeException('Fonepay session did not return a usable merchant and terminal.');
            }

            return back()->with('status', 'Credentials saved encrypted and Fonepay session pre-warmed. Wallet loading remains off until you complete the small-value test and activate it.');
        } catch (Throwable $e) {
            report($e);

            return back()
                ->with('status', 'Credentials were saved encrypted, but the Fonepay session could not be pre-warmed. Wallet loading remains off.')
                ->withErrors(['username' => 'Check the FoneBiz login, merchant hierarchy and relay connection, then save again.']);
        } finally {
            try {
                FonepayWalletState::persist($storageDir);
            } catch (Throwable $stateError) {
                report($stateError);
            }
        }
    }
}
