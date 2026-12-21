<?php

namespace App\Http\Middleware;

use App\Models\ApiKey;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Authenticates a public API request with a ARTHIXPAY secret key.
 *
 * The key is sent as `Authorization: Bearer apx_...` (or the `X-API-Key`
 * header). Only the SHA-256 hash is stored, so the key itself is never kept.
 * On success the request carries the business, the key and its mode.
 */
class ApiKeyAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $key = $this->readKey($request);
        if ($key === null) {
            return $this->fail('No API key. Send it as "Authorization: Bearer <key>".', 401);
        }

        $apiKey = ApiKey::query()->where('hash', hash('sha256', $key))->first();
        if (! $apiKey) {
            return $this->fail('That API key is not valid.', 401);
        }

        $business = $apiKey->business;
        if (! $business) {
            return $this->fail('That API key is not valid.', 401);
        }

        if ($business->isSuspended()) {
            return response()->json(['error' => [
                'type' => 'account_suspended',
                'code' => 'account_suspended',
                'message' => 'This store cannot accept payments through ARTHIXPAY right now.',
            ], 'message' => 'This store cannot accept payments through ARTHIXPAY right now.'], 403);
        }

        // Record use at most once a minute to avoid a write on every call.
        if (! $apiKey->last_used_at || $apiKey->last_used_at->lt(now()->subMinute())) {
            $apiKey->forceFill(['last_used_at' => now()])->saveQuietly();
        }

        $request->attributes->set('business', $business);
        $request->attributes->set('api_key', $apiKey);
        $request->attributes->set('api_mode', $apiKey->mode);

        return $next($request);
    }

    private function readKey(Request $request): ?string
    {
        $bearer = $request->bearerToken();
        if ($bearer) {
            return trim($bearer);
        }
        $header = $request->header('X-API-Key');

        return $header ? trim($header) : null;
    }

    private function fail(string $message, int $status): JsonResponse
    {
        return response()->json(['error' => ['type' => 'authentication_error', 'message' => $message]], $status);
    }
}
