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

            return redirect()->route('app.gateways')->with('status', $result['note']);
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

    /**
     * Shows how this server reaches Fonepay: where the time goes (DNS, connect, TLS, answer).
     * Sends a harmless look-up for a made-up username; nothing is logged in or changed.
     */
    public function checkConnection(Request $request): JsonResponse
    {
        $this->authorizeArea($request, 'gateways');

        $stats = [];
        $status = null;
        $error = null;
        $started = microtime(true);
        try {
            $response = \Illuminate\Support\Facades\Http::connectTimeout(15)->timeout(25)
                ->withHeaders(['Origin' => 'https://fonebiz.fonepay.com', 'Referer' => 'https://fonebiz.fonepay.com/', 'Accept' => 'application/json'])
                ->withOptions(['on_stats' => function (\GuzzleHttp\TransferStats $s) use (&$stats): void {
                    $stats = $s->getHandlerStats();
                }])
                ->post(rtrim((string) config('arthixpay.fonepay.portal_base'), '/').'/auth/authentication/email-lookup', [
                    'emailOrUsername' => 'connection-check-'.bin2hex(random_bytes(3)),
                    'clientCode' => 'CORPORATE_USER',
                ]);
            $status = $response->status();
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }

        $ms = fn (string $key) => isset($stats[$key]) ? (int) round($stats[$key] * 1000) : null;
        $total = (int) round((microtime(true) - $started) * 1000);

        if ($error !== null) {
            $verdict = 'bad';
            $text = 'This server could not connect to Fonepay: '.\Illuminate\Support\Str::limit($error, 160);
        } elseif ($status === 403 || $status === 429) {
            $verdict = 'bad';
            $text = "Fonepay refused this server (HTTP {$status}). It is likely blocking this server's network or region.";
        } elseif ($status >= 500) {
            $verdict = 'bad';
            $text = "Fonepay answered with an error (HTTP {$status}). Try again in a minute.";
        } elseif ($total > 4000) {
            $verdict = 'slow';
            $text = 'Fonepay is reachable but slow from this server ('.round($total / 1000, 1).' s for one call). Connecting needs 4 calls, QR needs 1.';
        } else {
            $verdict = 'ok';
            $text = 'Fonepay is reachable and quick from this server.';
        }

        return response()->json([
            'verdict' => $verdict,
            'message' => $text,
            'http' => $status,
            'region' => getenv('VERCEL_REGION') ?: (getenv('RENDER_REGION') ?: null),
            'dns_ms' => $ms('namelookup_time'),
            'connect_ms' => $ms('connect_time'),
            'tls_ms' => $ms('appconnect_time'),
            'answer_ms' => $ms('starttransfer_time'),
            'total_ms' => $total,
        ]);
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
        $gateway->update(['enabled' => ! $gateway->enabled]);

        return redirect()->route('app.gateways')
            ->with('status', Format::channel($channel).($gateway->enabled ? ' is on.' : ' is off.'));
    }
}
