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
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        // Never cache authenticated panels or private business documents.
        if ($request->is('admin', 'admin/*', 'dashboard', 'dashboard/*')) {
            $response->headers->set('Cache-Control', 'private, no-store, max-age=0');
            $response->headers->set('Pragma', 'no-cache');
        }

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
