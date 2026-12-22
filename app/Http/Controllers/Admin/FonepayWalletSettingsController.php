<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class FonepayWalletSettingsController extends Controller
{
    private const KEY = 'wallet_fonepay_credentials';
    private const ENABLED = 'wallet_fonepay_enabled';

    public function edit(): View
    {
        $configured = DB::table('platform_settings')->where('key', self::KEY)->exists();
        $enabledValue = DB::table('platform_settings')->where('key', self::ENABLED)->value('value');
        $enabled = $enabledValue !== null && json_decode((string) $enabledValue, true) === true;

        return view('admin.fonepay-wallet', compact('configured', 'enabled'));
    }

    public function activate(): RedirectResponse
    {
        abort_unless(DB::table('platform_settings')->where('key', self::KEY)->exists(), 422);
        DB::table('platform_settings')->updateOrInsert(['key' => self::ENABLED], ['value' => json_encode(true, JSON_THROW_ON_ERROR), 'updated_at' => now(), 'created_at' => now()]);

        return back()->with('status', 'Central Fonepay wallet loading activated by admin. Monitor the first transactions closely.');
    }

    public function save(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
            'merchant_id' => ['nullable', 'string', 'max:100'],
        ]);

        $encrypted = Crypt::encryptString(json_encode([
            'username' => trim($data['username']),
            'password' => $data['password'],
            'merchant_id' => trim((string) ($data['merchant_id'] ?? '')) ?: null,
        ], JSON_THROW_ON_ERROR));

        DB::table('platform_settings')->updateOrInsert(
            ['key' => self::KEY],
            ['value' => json_encode($encrypted, JSON_THROW_ON_ERROR), 'updated_at' => now(), 'created_at' => now()],
        );

        DB::table('platform_settings')->updateOrInsert(['key' => self::ENABLED], ['value' => json_encode(false, JSON_THROW_ON_ERROR), 'updated_at' => now(), 'created_at' => now()]);

        return back()->with('status', 'Credentials saved encrypted. Wallet loading is off until explicitly activated after testing.');
    }
}
