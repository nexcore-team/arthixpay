<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\PaymentLink;
use App\Support\Fonepay\FonepayPayments;
use App\Support\WalletBlocked;
use App\Support\WalletGuard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

/**
 * Public customer page behind a payment link (/l/{code}).
 *
 * No account or API key is needed. The customer sees the merchant's title and
 * amount (or enters the amount when the link allows it), presses Pay, and we
 * create a normal Fonepay dynamic QR payment and send them to the hosted
 * checkout page at /pay/{reference}.
 */
class PaymentLinkController extends Controller
{
    private const MAX_RUPEES = 1000000;

    public function show(string $code): View
    {
        $link = $this->find($code);
        $business = $link->business;
        $problem = $this->problem($link);

        if ($problem === null && ! $this->gateway($business)) {
            $problem = 'This store is not accepting payments right now. Please try again later.';
        }

        $mode = $this->mode($business);
        $blocked = null;
        if ($problem === null) {
            $check = $link->amount_type === 'fixed' ? (int) ($link->amount ?? 0) : (int) ($link->min_amount ?? 100);
            if ($check >= 100) {
                $blocked = WalletGuard::blocked($business, $check, $mode)?->getMessage();
            }
        }

        return view('pages.payment-link', [
            'link' => $link,
            'business' => $business,
            'problem' => $problem,
            'blocked' => $blocked,
            'mode' => $mode,
            'amountRupees' => $link->amount !== null ? number_format($link->amount / 100, 2) : null,
            'minRupees' => $link->min_amount !== null ? number_format($link->min_amount / 100, 2, '.', '') : null,
            'maxRupees' => $link->max_amount !== null ? number_format($link->max_amount / 100, 2, '.', '') : null,
        ]);
    }

    public function pay(Request $request, string $code): RedirectResponse
    {
        $link = $this->find($code);
        $business = $link->business;

        if ($problem = $this->problem($link)) {
            return $this->fail($link, $problem);
        }

        $rules = [
            'name' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:120'],
            'address' => ['nullable', 'string', 'max:255'],
            'amount' => ['nullable', 'numeric', 'min:1', 'max:'.self::MAX_RUPEES],
        ];
        if ($link->collect_address) {
            $rules['name'] = ['required', 'string', 'max:120'];
            $rules['address'] = ['required', 'string', 'max:255'];
        }
        if ($link->amount_type === 'customer') {
            $rules['amount'] = ['required', 'numeric', 'min:1', 'max:'.self::MAX_RUPEES];
        }

        $data = $request->validate($rules, [
            'amount.required' => 'Enter the amount you want to pay.',
            'amount.min' => 'Enter an amount of at least Rs 1.',
            'amount.max' => 'The amount can be at most Rs 10,00,000.',
            'amount.numeric' => 'Enter the amount in rupees, for example 500 or 500.50.',
            'name.required' => 'Enter your name.',
            'address.required' => 'Enter your address.',
            'email.email' => 'Enter a valid email address.',
        ]);

        if ($link->amount_type === 'customer') {
            $paisa = (int) round(((float) $data['amount']) * 100);
            $min = $link->min_amount ?? 100;
            if ($paisa < $min) {
                throw ValidationException::withMessages(['amount' => 'The minimum amount for this link is Rs '.number_format($min / 100, 2).'.']);
            }
            if ($link->max_amount !== null && $paisa > $link->max_amount) {
                throw ValidationException::withMessages(['amount' => 'The maximum amount for this link is Rs '.number_format($link->max_amount / 100, 2).'.']);
            }
        } else {
            $paisa = (int) $link->amount;
        }

        if ($paisa < 100) {
            throw ValidationException::withMessages(['amount' => 'Enter an amount of at least Rs 1.']);
        }

        // The wallet rule is checked on the server inside start() before a QR is made.
        $mode = $this->mode($business);
        $pay = $this->gateway($business);
        if (! $pay) {
            return $this->fail($link, 'This store is not accepting payments right now. Please try again later.');
        }

        // Order id carries the merchant's prefix; remarks are alphanumeric only (Fonepay rule).
        $orderId = ($link->reference_prefix ?: 'LINK').'-'.now()->format('ymd').'-'.strtoupper(Str::random(8));
        $remarks = substr((string) preg_replace('/[^A-Za-z0-9]/', '', $orderId), 0, 25) ?: null;
        $customer = trim((string) ($data['name'] ?? '')) ?: ($link->prefill_name ?: 'Customer');

        try {
            $result = $pay->start($orderId, $paisa, $customer, [
                'mode' => $mode,
                'return_url' => $link->success_url,
                'payment_link_id' => $link->id,
                'customer_phone' => $data['phone'] ?? null,
                'customer_email' => $data['email'] ?? null,
                'customer_address' => $data['address'] ?? null,
                'remarks' => $remarks,
            ]);
        } catch (WalletBlocked $e) {
            return $this->fail($link, $e->getMessage());
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            report($e);

            return $this->fail($link, 'Fonepay is not reachable from this server right now. Please try again in a minute.');
        } catch (Throwable $e) {
            report($e);

            return $this->fail($link, 'Could not start the payment. Please try again in a moment.');
        }

        return redirect()->route('checkout', ['reference' => $result['reference'], 'pay' => 1]);
    }

    /**
     * Sign in to Fonepay in the background when the customer opens the link, so
     * pressing Pay starts the QR with one fast call instead of a full login.
     */
    public function warm(string $code): JsonResponse
    {
        $link = $this->find($code);
        if ($this->problem($link) !== null) {
            return response()->json(['ok' => false]);
        }

        try {
            FonepayPayments::for($link->business)?->warm();
        } catch (Throwable $e) {
            report($e);

            return response()->json(['ok' => false]);
        }

        return response()->json(['ok' => true]);
    }

    /** Why this link cannot take a payment right now, or null when it can. */
    private function problem(PaymentLink $link): ?string
    {
        return match ($link->status()) {
            'expired' => 'This payment link has expired.',
            'exhausted' => 'This payment link has reached its payment limit.',
            'inactive' => 'This payment link is no longer active.',
            default => null,
        };
    }

    /** The store's Fonepay service, or null when it is not connected or cannot be loaded. */
    private function gateway(Business $business): ?FonepayPayments
    {
        try {
            return FonepayPayments::for($business);
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }

    /** Verified businesses take live payments; unverified ones use test mode. */
    private function mode(Business $business): string
    {
        return $business->verification === 'approved' ? 'live' : 'test';
    }

    private function fail(PaymentLink $link, string $message): RedirectResponse
    {
        return redirect()->route('payment-link.show', $link->code)
            ->withInput()
            ->withErrors(['payment' => $message]);
    }

    private function find(string $code): PaymentLink
    {
        return PaymentLink::query()->where('code', $code)->firstOrFail();
    }
}
