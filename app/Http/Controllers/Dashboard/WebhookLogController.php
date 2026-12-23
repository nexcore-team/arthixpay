<?php

namespace App\Http\Controllers\Dashboard;

use App\Support\Webhook;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Shows a business its webhook delivery attempts and lets it resend failed ones.
 *
 * This is the webhook-retry / webhook-log feature found on platforms such as
 * apinepal.com: every attempt is stored, retried automatically with backoff,
 * and can be re-sent by hand from the dashboard.
 */
class WebhookLogController extends DashboardController
{
    public function index(Request $request): View
    {
        $business = $this->business($request);

        $attempts = $business->webhookAttempts()
            ->with('transaction')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $stats = [
            'pending' => $business->webhookAttempts()->where('status', 'pending')->count(),
            'sent' => $business->webhookAttempts()->where('status', 'sent')->count(),
            'failed' => $business->webhookAttempts()->where('status', 'failed')->count(),
            'due' => $business->webhookAttempts()->due()->retriable()->count(),
        ];

        return view('app.webhook-logs', [
            'attempts' => $attempts,
            'stats' => $stats,
        ]);
    }

    public function resend(Request $request, int $attempt): RedirectResponse
    {
        $this->authorizeArea($request, 'keys');

        $record = $this->business($request)->webhookAttempts()->findOrFail($attempt);

        $ok = Webhook::resend($record);

        if ($ok) {
            return back()->with('status', 'Webhook re-sent and delivered.');
        }

        return back()->withErrors(['resend' => 'Could not deliver the webhook yet. It will be retried automatically.']);
    }
}
