<?php

namespace App\Http\Middleware;

use App\Models\Business;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/** Finds the signed-in person's business and gives it to every dashboard page. */
class LoadBusiness
{
    public function handle(Request $request, Closure $next): Response
    {
        $business = Business::forUser($request->user());

        // A suspended account is signed out of the dashboard straight away.
        if ($business->isSuspended() && ! $request->user()->isPlatformAdmin()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['login' => 'Your ARTHIXPAY account is suspended. Please contact ARTHIXPAY support.']);
        }

        $request->attributes->set('business', $business);
        View::share(['business' => $business, 'me' => $request->user()]);

        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
