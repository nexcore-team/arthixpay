<?php

namespace App\Http\Controllers\Dashboard;

use App\Models\PaymentLink;
use App\Support\Format;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PaymentLinkController extends DashboardController
{
    public function index(Request $request): View
    {
        return view('app.payment-links', [
            'links' => $this->business($request)->paymentLinks()->withCount(['transactions as paid_count' => fn ($q) => $q->where('status', 'paid')])->latest()->paginate(15),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeArea($request, 'payments');
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'amount_type' => ['required', 'in:fixed,customer'],
            'amount' => ['required_if:amount_type,fixed', 'nullable', 'numeric', 'min:1', 'max:1000000'],
            'minimum_amount' => ['nullable', 'numeric', 'min:1', 'max:1000000'],
            'maximum_amount' => ['nullable', 'numeric', 'min:1', 'max:1000000'],
            'expires_at' => ['nullable', 'date', 'after:now'],
            'redirect_url' => ['nullable', 'url:https', 'max:255'],
            'collect_customer' => ['nullable', 'boolean'],
            'max_payments' => ['nullable', 'integer', 'min:1', 'max:100000'],
        ]);

        if ($data['amount_type'] === 'customer' && ! empty($data['minimum_amount']) && ! empty($data['maximum_amount']) && $data['minimum_amount'] > $data['maximum_amount']) {
            throw ValidationException::withMessages(['maximum_amount' => 'Maximum amount must be greater than or equal to minimum amount.']);
        }

        $id = 'lnk_'.Str::random(24);
        $this->business($request)->paymentLinks()->create([
            'created_by' => $request->user()->id,
            'public_id' => $id,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'amount' => $data['amount_type'] === 'fixed' ? (int) round(((float) $data['amount']) * 100) : null,
            'allow_custom_amount' => $data['amount_type'] === 'customer',
            'minimum_amount' => isset($data['minimum_amount']) ? (int) round(((float) $data['minimum_amount']) * 100) : null,
            'maximum_amount' => isset($data['maximum_amount']) ? (int) round(((float) $data['maximum_amount']) * 100) : null,
            'expires_at' => $data['expires_at'] ?? null,
            'redirect_url' => $data['redirect_url'] ?? null,
            'collect_customer' => $request->boolean('collect_customer'),
            'max_payments' => $data['max_payments'] ?? null,
        ]);

        return redirect()->route('app.payment-links')->with('status', 'Payment link created successfully.');
    }

    public function toggle(Request $request, PaymentLink $paymentLink): RedirectResponse
    {
        $this->authorizeArea($request, 'payments');
        abort_unless($paymentLink->business_id === $this->business($request)->id, 404);
        $paymentLink->update(['status' => $paymentLink->status === 'active' ? 'disabled' : 'active']);

        return back()->with('status', 'Payment link status updated.');
    }

    public function destroy(Request $request, PaymentLink $paymentLink): RedirectResponse
    {
        $this->authorizeArea($request, 'payments');
        abort_unless($paymentLink->business_id === $this->business($request)->id, 404);
        abort_if($paymentLink->transactions()->exists(), 409, 'A link with payment attempts cannot be deleted. Disable it instead.');
        $paymentLink->delete();

        return back()->with('status', 'Payment link deleted.');
    }
}
