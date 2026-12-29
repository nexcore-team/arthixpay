<?php

namespace App\Http\Controllers\Dashboard;

use App\Models\LedgerEntry;
use App\Support\Csv;
use App\Support\Format;
use App\Support\Fonepay\FonepayWalletState;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WalletController extends DashboardController
{
    public function index(Request $request): View
    {
        $business = $this->business($request);

        $walletCredentialsConfigured = DB::table('platform_settings')->where('key', 'wallet_fonepay_credentials')->exists();
        $walletLoadingEnabled = json_decode((string) DB::table('platform_settings')->where('key', 'wallet_fonepay_enabled')->value('value'), true) === true;
        $walletFonepayReady = $walletCredentialsConfigured && $walletLoadingEnabled;
        $walletFonepaySessionReady = false;

        if ($walletFonepayReady) {
            $storageDir = storage_path('app/private/fonepay-wallet');
            FonepayWalletState::restore($storageDir);
            $walletFonepaySessionReady = FonepayWalletState::isReady($storageDir);
        }

        return view('app.wallet', [
            'walletFonepayReady' => $walletFonepayReady,
            'walletFonepaySessionReady' => $walletFonepaySessionReady,
            'methods' => LedgerEntry::METHODS,
            'entries' => $business->ledger()->latest('id')->paginate(25),
            'balance' => $business->balance(),
            'in' => (int) $business->ledger()->where('status', 'completed')->where('amount', '>', 0)->where('created_at', '>=', now()->subDays(30))->sum('amount'),
            'lifetime' => (int) $business->ledger()->where('status', 'completed')->where('type', 'top_up')->sum('amount'),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $rows = (function () use ($request) {
            foreach ($this->business($request)->ledger()->lazyByIdDesc() as $entry) {
                yield [
                    Format::date($entry->created_at, 'Y-m-d H:i:s'), $entry->type, $entry->description, LedgerEntry::METHODS[$entry->method] ?? $entry->method, $entry->status,
                    number_format($entry->amount / 100, 2, '.', ''), number_format($entry->balance_after / 100, 2, '.', ''),
                ];
            }
        })();

        return Csv::download('wallet-ledger.csv', ['Time (Nepal)', 'Type', 'Description', 'Method', 'Status', 'Amount (NPR)', 'Balance (NPR)'], $rows);
    }
}
