<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Only ARTHIXPAY operators (ARTHIXPAY_ADMIN_EMAILS) may open /admin. Everyone else
 * gets a plain 404, so the panel's existence is not revealed.
 */
class PlatformAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->isPlatformAdmin(), 404);

        return $next($request);
    }
}
