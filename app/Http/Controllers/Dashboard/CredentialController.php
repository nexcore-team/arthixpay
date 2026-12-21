<?php

namespace App\Http\Controllers\Dashboard;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CredentialController extends DashboardController
{
    private const MAX_KEYS = 10;

    public function index(Request $request): View
    {
        return view('app.keys', [
            'keys' => $this->business($request)->apiKeys()->latest('id')->get(),
        ]);
    }

    /** The full key is shown once. Only its hash is saved. */
    public function store(Request $request): RedirectResponse
    {
        $this->authorizeArea($request, 'keys');
        $business = $this->business($request);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'mode' => ['required', Rule::in($business->verification === 'approved' ? ['test', 'live'] : ['test'])],
        ], [
            'name.required' => 'Give the key a name.',
            'mode.in' => 'Live keys are available after your business is verified.',
        ]);

        if ($business->apiKeys()->count() >= self::MAX_KEYS) {
            return back()->withErrors(['name' => 'You can have '.self::MAX_KEYS.' keys. Delete one you no longer use.']);
        }

        $key = 'npk_'.$data['mode'].'_'.Str::random(40);

        $business->apiKeys()->create([
            ...$data,
            'last_four' => substr($key, -4),
            'hash' => hash('sha256', $key),
        ]);

        return redirect()->route('app.keys')->with('secret', ['label' => $data['name'], 'value' => $key]);
    }

    public function destroy(Request $request, int $key): RedirectResponse
    {
        $this->authorizeArea($request, 'keys');
        $this->business($request)->apiKeys()->findOrFail($key)->delete();

        return redirect()->route('app.keys')->with('status', 'The key is deleted and no longer works.');
    }

    public function webhook(Request $request): RedirectResponse
    {
        $this->authorizeArea($request, 'keys');

        $data = $request->validate(
            ['webhook_url' => ['required', 'url:https', 'max:255']],
            ['webhook_url.*' => 'Enter a full address that starts with https://'],
        );

        $business = $this->business($request);
        $business->fill($data);
        $redirect = redirect()->route('app.keys')->with('status', 'Your webhook address is saved.');

        if ($business->webhook_secret === null) {
            $secret = $business->webhook_secret = 'whsec_'.Str::random(40);
            $redirect->with('secret', ['label' => 'Webhook signing secret', 'value' => $secret]);
        }

        $business->save();

        return $redirect;
    }

    public function rotate(Request $request): RedirectResponse
    {
        $this->authorizeArea($request, 'keys');

        $secret = 'whsec_'.Str::random(40);
        $this->business($request)->update(['webhook_secret' => $secret]);

        return redirect()->route('app.keys')->with('secret', ['label' => 'Webhook signing secret', 'value' => $secret]);
    }
}
