<?php

namespace App\Http\Controllers;

use App\Models\PaymentLink;
use App\Support\Fonepay\FonepayPayments;
use App\Support\WalletBlocked;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class PaymentLinkCheckoutController extends Controller
{
    public function show(string $reference): View
    {
        $link = PaymentLink::query()->with('business')->where('code', $reference)->firstOrFail();

        return view('pages.payment-link', ['link' => $link, 'available' => $link->isAvailable()]);
    }

    public function warm(string $reference): JsonResponse
    {
        $link = PaymentLink::query()->with('business')->where('code', $reference)->firstOrFail();
        abort_unless($link->isAvailable(), 410);

        try {
            $pay = FonepayPayments::for($link->business);
            if ($pay) {
                $pay->warm();
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return response()->json(['ok' => true]);
    }

    public function start(Request $request, string $reference): RedirectResponse
    {
        $link = PaymentLink::query()->with('business')->where('code', $reference)->firstOrFail();
        abort_unless($link->isAvailable(), 410, 'This payment link is no longer available.');

        $rules = [
            'amount' => [$link->allow_custom_amount ? 'required' : 'nullable', 'numeric', 'min:1', 'max:1000000'],
            'customer_name' => [$link->collect_customer ? 'required' : 'nullable', 'string', 'max:120'],
            'customer_email' => ['nullable', 'email', 'max:150'],
            'customer_phone' => ['nullable', 'string', 'max:30'],
        ];
        $data = $request->validate($rules);
        $amount = $link->allow_custom_amount ? (int) round(((float) $data['amount']) * 100) : (int) $link->amount;

        if ($link->minimum_amount !== null && $amount < $link->minimum_amount) {
            return back()->withErrors(['amount' => 'Amount is below the minimum allowed.'])->withInput();
        }
        if ($link->maximum_amount !== null && $amount > $link->maximum_amount) {
            return back()->withErrors(['amount' => 'Amount exceeds the maximum allowed.'])->withInput();
        }

        $pay = FonepayPayments::for($link->business);
        if (! $pay) {
            return back()->withErrors(['payment' => 'This merchant has not enabled a payment gateway yet.'])->withInput();
        }

        $order = strtoupper(substr($link->public_id, -8)).'-'.now()->format('ymdHis').strtoupper(bin2hex(random_bytes(2)));
        $customer = trim((string) ($data['customer_name'] ?? ''));
        try {
            $result = $pay->start($order, $amount, $customer !== '' ? $customer : null, [
                'mode' => 'live',
                'return_url' => $link->redirect_url,
                'payment_link_id' => $link->id,
                'customer_email' => $data['customer_email'] ?? null,
                'customer_phone' => $data['customer_phone'] ?? null,
            ]);
        } catch (WalletBlocked $e) {
            return back()->withErrors(['payment' => $e->getMessage()]);
        } catch (\Throwable $e) {
            report($e);
            return back()->withErrors(['payment' => 'Could not start the payment right now. Please try again.']);
        }

        return redirect()->route('checkout', $result['reference']);
    }
}
