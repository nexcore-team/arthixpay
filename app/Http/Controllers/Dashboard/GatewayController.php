<?php

namespace App\Http\Controllers\Dashboard;

use App\Support\WalletBlocked;
use App\Support\WalletGuard;
use App\Support\Fonepay\FonepayConnector;
use App\Support\Fonepay\FonepayPayments;
use App\Support\Fonepay\FonepayState;
use App\Support\Format;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class GatewayController extends DashboardController
{
    /** Check the fixed provider endpoint without sending merchant credentials. */
    public function connectivity(Request $request): JsonResponse
    {
        $this->authorizeArea($request, 'gateways');
        $handle = curl_init('https://corporate-kong.fonepay.com/corporate/auth/authentication/email-lookup');
        curl_setopt_array($handle, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => '{}',
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 8,
        ]);
        curl_exec($handle);
        $result = [
            'http_status' => curl_getinfo($handle, CURLINFO_RESPONSE_CODE),
            'curl_errno' => curl_errno($handle),
            'connect_ms' => (int) round(curl_getinfo($handle, CURLINFO_CONNECT_TIME) * 1000),
            'total_ms' => (int) round(curl_getinfo($handle, CURLINFO_TOTAL_TIME) * 1000),
        ];
        curl_close($handle);

        return response()->json($result)->header('Cache-Control', 'no-store');
    }

    public function index(Request $request): View
    {
        return view('app.gateways', [
            'channels' => config('arthixpay.channels'),
            'connections' => $this->business($request)->gateways()->get()->keyBy('channel')->all(),
            'providers' => config('arthixpay.providers'),
        ]);
    }

    public function update(Request $request, string $channel): RedirectResponse
    {
        $this->authorizeArea($request, 'gateways');
        $settings = config("arthixpay.channels.{$channel}");
        abort_if($settings === null || $settings['status'] === 'soon', 404);

        $gateway = $this->business($request)->gateways()->firstOrNew(['channel' => $channel]);

        $saved = $gateway->credentials ?? [];
        $rules = $messages = [];

        foreach (Format::gatewayFields($channel) as $name => $field) {
            // A saved secret is not sent back to the page, so an empty field keeps it.
            $optional = ($field['optional'] ?? false) || ($field['secret'] && isset($saved[$name]));
            $rules[$name] = [$optional ? 'nullable' : 'required', 'string', 'max:255'];
            $messages["{$name}.required"] = "Enter the {$field['noun']} from your provider.";
        }

        $data = $request->validate($rules, $messages);
        $credentials = array_intersect_key(array_filter($data, fn ($value) => $value !== null) + $saved, $rules);
        $gateway->credentials = $credentials;

        // Fonepay signs in to FoneBiz to check the details before it is connected.
        if ($settings['verify'] ?? false) {
            $gateway->save(); // need an id and business_id for the per-connection token store
            $dir = FonepayConnector::storageDir($gateway->business_id, $channel);
            FonepayState::forget($gateway, $dir); // new details: sign in fresh
            $result = (new FonepayConnector)->verify($gateway->business_id, $channel, $credentials);
            $gateway->recordVerification($result['status'], $result['note']);
            if (isset($result['merchant'])) {
                $gateway->rememberMerchant($result['merchant']['name'] ?? null, null, $result['merchant']['id'] ?? null);
            }
            $gateway->enabled = $result['status'] === 'verified';
            $gateway->save();
            if ($result['status'] === 'verified') {
                FonepayState::persist($gateway, $dir); // the next QR reuses this sign-in
            }

            return redirect()->route('app.gateways')->with(
                $result['status'] === 'verified' ? 'status' : 'gateway_error',
                $result['note']
            );
        }

        $gateway->enabled = true;
        $gateway->save();

        return redirect()->route('app.gateways')->with('status', Format::channel($channel).' is connected.');
    }

    /** Create a real Fonepay QR for a test amount, to confirm the connection end to end. */
    public function qr(Request $request): JsonResponse
    {
        $started = hrtime(true);
        $this->authorizeArea($request, 'gateways');
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:1', 'max:100000'],
            'order_id' => ['nullable', 'string', 'max:64'],
            'remarks' => \App\Models\Transaction::REMARKS_RULE,
        ], [
            'remarks.regex' => 'Remarks can use letters and numbers only, with no spaces or symbols.',
            'remarks.max' => 'Remarks can be at most 25 characters.',
        ]);

        $pay = FonepayPayments::for($this->business($request));
        if (! $pay) {
            return response()->json(['error' => 'Connect and verify Fonepay first.'], 422);
        }

        try {
            $orderId = trim((string) ($data['order_id'] ?? '')) ?: 'live-test';
            $remarks = trim((string) ($data['remarks'] ?? '')) ?: null;
            $result = $pay->start($orderId, (int) round($data['amount'] * 100), 'Live test', ['remarks' => $remarks]);
        } catch (WalletBlocked $e) {
            return response()->json(['error' => $e->getMessage(), 'code' => $e->errorCode], 402);
        } catch (Throwable $e) {
            report($e);

            return response()->json(['error' => 'Could not create the QR. '.$e->getMessage()], 422);
        }

        return response()->json(['reference' => $result['reference'], 'qr' => $result['qr'], 'remarks' => $remarks ?? $result['reference'], 'ms' => (int) round((hrtime(true) - $started) / 1e6)]);
    }

    /** Sign in to Fonepay in the background while the merchant looks at the page, so the QR is fast. */
    public function warm(Request $request): JsonResponse
    {
        $this->authorizeArea($request, 'gateways');

        try {
            FonepayPayments::for($this->business($request))?->warm();
        } catch (Throwable $e) {
            report($e);

            return response()->json(['ok' => false]);
        }

        return response()->json(['ok' => true]);
    }

    /** Poll whether a test QR has been paid. */
    public function qrStatus(Request $request): JsonResponse
    {
        $data = $request->validate(['reference' => ['required', 'string', 'max:40']]);

        $pay = FonepayPayments::for($this->business($request));
        if (! $pay) {
            return response()->json(['status' => 'not_found'], 422);
        }

        try {
            return response()->json($pay->check($data['reference']));
        } catch (Throwable $e) {
            report($e);

            return response()->json(['status' => 'pending']);
        }
    }

    public function toggle(Request $request, string $channel): RedirectResponse
    {
        $this->authorizeArea($request, 'gateways');

        $gateway = $this->business($request)->gateways()->where('channel', $channel)->firstOrFail();
        if (! $gateway->enabled && (config("arthixpay.channels.{$channel}.verify") ?? false) && ! $gateway->isVerified()) {
            return redirect()->route('app.gateways')->with('gateway_error', 'Verify this gateway before switching it on.');
        }
        $gateway->update(['enabled' => ! $gateway->enabled]);

        return redirect()->route('app.gateways')
            ->with('status', Format::channel($channel).($gateway->enabled ? ' is on.' : ' is off.'));
    }
}
