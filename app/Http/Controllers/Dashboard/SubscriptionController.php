<?php

namespace App\Http\Controllers\Dashboard;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SubscriptionController extends DashboardController
{
    public function index(Request $request): View
    {
        $business = $this->business($request);

        return view('app.subscription', [
            'plans' => \App\Support\Plans::all(),
            'collected' => (int) $business->transactions()
                ->where('status', 'paid')
                ->where('created_at', '>=', now()->startOfMonth())
                ->sum('amount'),
            'charges' => $business->ledger()->where('status', 'completed')->whereIn('type', ['fee', 'plan'])->latest('id')->limit(8)->get(),
        ]);
    }

    /** Saves the request. The plan itself is changed with "php artisan business:plan". */
    public function update(Request $request): RedirectResponse
    {
        $this->authorizeArea($request, 'subscription');
        $business = $this->business($request);

        $data = $request->validate([
            'plan' => ['required', Rule::in(\App\Support\Plans::ids()), Rule::notIn([$business->plan])],
        ]);

        $business->update(['requested_plan' => $data['plan']]);

        return redirect()->route('app.subscription')->with('status', 'We have your request. Your plan stays the same until we confirm the change.');
    }
}
