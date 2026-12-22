<?php

namespace App\\Http\\Controllers\\Admin;

use App\\Http\\Controllers\\Controller;
use Illuminate\\Http\\RedirectResponse;
use Illuminate\\Http\\Request;
use Illuminate\\Support\\Facades\\Crypt;
use Illuminate\\Support\\Facades\\DB;
use Illuminate\\View\\View;

class FonepayWalletSettingsController extends Controller
{
    private const KEY = 'wallet_fonepay_credentials';

    public function edit(): View
    {
        $configured = DB::table('platform_settings')->where('key', self::KEY)->exists();

        return view('admin.fonepay-wallet', compact('configured'));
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
            ['value' => $encrypted, 'updated_at' => now(), 'created_at' => now()],
        );

        return back()->with('status', 'Central Fonepay Biz credentials saved encrypted. Wallet top-ups are not live until verified.');
    }
}
