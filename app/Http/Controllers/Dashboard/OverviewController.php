<?php

namespace App\Http\Controllers\Dashboard;

use App\Support\PaymentStats;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OverviewController extends DashboardController
{
    public function index(Request $request): View
    {
        $business = $this->business($request);

        return view('app.dashboard', [
            'stats' => new PaymentStats(
                $business->transactions()
                    ->where('created_at', '>=', now()->subDays(PaymentStats::DAYS * 2))
                    ->select(['id', 'amount', 'status', 'channel', 'created_at'])
                    ->lazyById(),
                now(),
            ),
            'recent' => $business->transactions()->latest('created_at')->latest('id')->limit(6)->get(),
            'balance' => $business->balance(),
            'apiKeyCount' => $business->apiKeys()->count(),
            'setup' => [
                ['Verify your business', 'Needed before you can take live payments', 'app.verification', $business->verification === 'approved'],
                ['Connect a payment gateway', 'Choose how your customers pay', 'app.gateways', $business->gateways()->where('enabled', true)->exists()],
                ['Create an API key', 'Your server uses it to create payments', 'app.keys', $business->apiKeys()->exists()],
                ['Add your webhook address', 'We send payment results to it', 'app.keys', $business->webhook_url !== null],
            ],
        ]);
    }

    public function docs(): View
    {
        return view('app.docs');
    }

    public function services(): View
    {
        return view('app.services', [
            'channels' => config('arthixpay.channels'),
            'tools' => config('arthixpay.tools'),
        ]);
    }
}
