<?php

namespace App\Http\Controllers\Dashboard;

use App\Models\PaymentLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Payment links in the merchant dashboard: list with All / Active / Inactive
 * and "Other status" filters, create (fixed or customer-entered amount), pause
 * and delete. Customers pay at /l/{code} without any integration.
 */
class PaymentLinkController extends DashboardController
{
    private const STATUSES = ['all', 'active', 'inactive', 'expired', 'exhausted'];

    private const MAX_RUPEES = 1000000;

    public function index(Request $request): View
    {
        $business = $this->business($request);
        $filter = (string) $request->query('status', 'all');
        if (! in_array($filter, self::STATUSES, true)) {
            $filter = 'all';
        }

        $links = $business->paymentLinks()
            ->withCount(['transactions as paid_count' => fn ($query) => $query->where('status', 'paid')])
            ->withSum(['transactions as paid_amount' => fn ($query) => $query->where('status', 'paid')], 'amount')
            ->latest('id')
            ->get();

        $counts = ['all' => $links->count(), 'active' => 0, 'inactive' => 0, 'expired' => 0, 'exhausted' => 0];
        foreach ($links as $link) {
            $counts[$link->status()]++;
        }

        $shown = $filter === 'all'
            ? $links
            : $links->filter(fn (PaymentLink $link) => $link->status() === $filter)->values();

        return view('app.payment-links', [
            'links' => $shown,
            'counts' => $counts,
            'filter' => $filter,
            'may' => (bool) $request->user()->mayManage('gateways'),
            'newLink' => session('new_link'),
        ]);
    }

    public function create(Request $request): View
    {
        $business = $this->business($request);

        return view('app.payment-link-create', [
            'may' => (bool) $request->user()->mayManage('gateways'),
            'fonepayReady' => $business->gateways()
                ->whereIn('channel', ['fonepay', 'dynamic_qr'])
                ->where('enabled', true)
                ->where('status', 'verified')
                ->exists(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeArea($request, 'gateways');
        $business = $this->business($request);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:255'],
            'amount_type' => ['required', Rule::in(['fixed', 'customer'])],
            'amount' => ['nullable', 'required_if:amount_type,fixed', 'numeric', 'min:1', 'max:'.self::MAX_RUPEES],
            'min_amount' => ['nullable', 'numeric', 'min:1', 'max:'.self::MAX_RUPEES],
            'max_amount' => ['nullable', 'numeric', 'min:1', 'max:'.self::MAX_RUPEES],
            'provider' => ['nullable', Rule::in(['fonepay'])],
            'max_uses' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'expires_at' => ['nullable', 'date', 'after:now'],
            'success_url' => ['nullable', 'url:https', 'max:255'],
            'reference_prefix' => ['nullable', 'string', 'max:8', 'regex:/^[A-Za-z0-9]+$/'],
            'prefill_name' => ['nullable', 'string', 'max:120'],
            'prefill_phone' => ['nullable', 'string', 'max:30'],
            'prefill_email' => ['nullable', 'email', 'max:120'],
            'collect_address' => ['nullable', 'boolean'],
        ], [
            'title.required' => 'Give the payment link a title.',
            'amount.required_if' => 'Enter the amount you want to collect.',
            'amount.min' => 'The amount must be at least Rs 1.',
            'amount.max' => 'The amount can be at most Rs 10,00,000.',
            'min_amount.min' => 'The minimum amount must be at least Rs 1.',
            'max_amount.min' => 'The maximum amount must be at least Rs 1.',
            'max_amount.max' => 'The maximum amount can be at most Rs 10,00,000.',
            'expires_at.after' => 'The expiry time must be in the future.',
            'success_url.url' => 'The success URL must be a full address that starts with https://.',
            'reference_prefix.regex' => 'The reference prefix can use letters and numbers only, with no spaces or symbols.',
            'prefill_email.email' => 'Enter a valid email address to pre-fill.',
        ]);

        $type = $data['amount_type'];
        $min = $type === 'customer' && isset($data['min_amount'])
            ? (int) round(((float) $data['min_amount']) * 100) : null;
        $max = $type === 'customer' && isset($data['max_amount'])
            ? (int) round(((float) $data['max_amount']) * 100) : null;
        if ($min !== null && $max !== null && $min > $max) {
            throw ValidationException::withMessages(['max_amount' => 'The maximum amount must be at least the minimum amount.']);
        }

        $prefix = isset($data['reference_prefix']) ? trim((string) $data['reference_prefix']) : '';

        $link = $business->paymentLinks()->create([
            'code' => $this->newCode(),
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'amount_type' => $type,
            'amount' => $type === 'fixed' ? (int) round(((float) $data['amount']) * 100) : null,
            'min_amount' => $type === 'customer' ? $min : null,
            'max_amount' => $type === 'customer' ? $max : null,
            'provider' => 'fonepay',
            'max_uses' => $data['max_uses'] ?? null,
            'expires_at' => $data['expires_at'] ?? null,
            'success_url' => $data['success_url'] ?? null,
            'reference_prefix' => $prefix !== '' ? strtoupper($prefix) : null,
            'prefill_name' => $data['prefill_name'] ?? null,
            'prefill_phone' => $data['prefill_phone'] ?? null,
            'prefill_email' => $data['prefill_email'] ?? null,
            'collect_address' => (bool) ($data['collect_address'] ?? false),
            'active' => true,
        ]);

        return redirect()->route('app.payment-links')
            ->with('status', 'Payment link created.')
            ->with('new_link', ['title' => $link->title, 'url' => $link->publicUrl()]);
    }

    public function toggle(Request $request, int $link): RedirectResponse
    {
        $this->authorizeArea($request, 'gateways');
        $record = $this->business($request)->paymentLinks()->findOrFail($link);
        $record->update(['active' => ! $record->active]);

        return back()->with('status', $record->active
            ? 'Payment link is active again.'
            : 'Payment link paused. Customers can no longer pay it.');
    }

    public function destroy(Request $request, int $link): RedirectResponse
    {
        $this->authorizeArea($request, 'gateways');
        $business = $this->business($request);
        $record = $business->paymentLinks()->findOrFail($link);

        DB::transaction(function () use ($business, $record): void {
            // Keep the payment history; only the link goes away.
            $business->transactions()->where('payment_link_id', $record->id)->update(['payment_link_id' => null]);
            $record->delete();
        });

        return redirect()->route('app.payment-links')->with('status', 'Payment link deleted.');
    }

    /** Short, unguessable public code such as "plk3x9m2q7ab". */
    private function newCode(): string
    {
        do {
            $code = 'pl'.Str::lower(Str::random(9));
        } while (PaymentLink::query()->where('code', $code)->exists());

        return $code;
    }
}
