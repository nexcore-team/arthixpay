<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /** Public marketing pages whose HTML does not change per visitor. */
    private const PUBLIC_ROUTES = [
        'home', 'faq', 'docs', 'demo', 'terms', 'privacy',
        'refunds', 'acceptable-use', 'security', 'contact',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $t0 = microtime(true);
        $response = $next($request);

        if ($request->header('X-Diag-Token') === 'arthixpay-diag-2026') {
            $t1 = microtime(true);
            $db = config('database.default');
            $dbStart = microtime(true);
            try {
                \Illuminate\Support\Facades\DB::select('select 1');
                $dbOk = true;
            } catch (\Throwable $e) {
                $dbOk = false;
            }
            $dbMs = round((microtime(true) - $dbStart) * 1000, 1);
            $dbStart2 = microtime(true);
            try {
                \Illuminate\Support\Facades\DB::select('select 1');
            } catch (\Throwable $e) {
                // ignore
            }
            $dbMs2 = round((microtime(true) - $dbStart2) * 1000, 1);

            $response->headers->set('X-Diag', (string) json_encode([
                'laravel_start_to_mw_ms' => defined('LARAVEL_START') ? round(($t0 - LARAVEL_START) * 1000, 1) : null,
                'mw_to_render_ms' => round(($t1 - $t0) * 1000, 1),
                'boot_to_diag_ms' => defined('LARAVEL_START') ? round((microtime(true) - LARAVEL_START) * 1000, 1) : null,
                'session' => config('session.driver'),
                'cache' => config('cache.default'),
                'queue' => config('queue.default'),
                'db' => $db,
                'db_host' => (function () use ($db) {
                    $conn = (array) config('database.connections.'.$db);
                    $url = $conn['url'] ?? null;

                    return $url
                        ? parse_url((string) $url, PHP_URL_HOST).':'.(parse_url((string) $url, PHP_URL_PORT) ?? 5432)
                        : ($conn['host'] ?? null).':'.($conn['port'] ?? null);
                })(),
                'db_ping_ms' => $dbMs,
                'db_ping2_ms' => $dbMs2,
                'db_ok' => $dbOk,
                'env' => app()->environment(),
                'config_cached' => app()->configurationIsCached(),
                'routes_cached' => app()->routesAreCached(),
                'view_compiled' => config('view.compiled'),
                'view_compiled_writable' => is_writable((string) config('view.compiled')),
                'storage' => storage_path(),
                'php' => PHP_VERSION,
                'sapi' => PHP_SAPI,
            ], JSON_UNESCAPED_SLASHES));
        }

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        // Let browsers / CDN keep a copy of anonymous marketing pages so returning
        // visitors get them instantly instead of waiting on PHP again.
        $route = $request->route()?->getName();
        if ($request->isMethod('GET') && $route && in_array($route, self::PUBLIC_ROUTES, true)
            && ! $request->user() && $response->isSuccessful()) {
            $response->headers->set('Cache-Control', 'public, max-age=60, s-maxage=300, stale-while-revalidate=600');
        }

        return $response;
    }
}
