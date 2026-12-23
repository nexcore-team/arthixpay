<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Vercel containers are ephemeral and may be far from the database.
        // A database-backed session adds remote round-trips (read + write) to
        // every page view, including the public marketing pages. Cookie
        // sessions are stateless and encrypted with APP_KEY, so force them on
        // Vercel even if SESSION_DRIVER=database is set in the environment.
        if ((env('VERCEL') || env('VERCEL_ENV') || str_contains((string) env('APP_URL'), '.vercel.app'))
            && config('session.driver') === 'database') {
            config(['session.driver' => 'cookie']);
        }
    }

    public function boot(): void
    {
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        RateLimiter::for('contact', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));
        RateLimiter::for('account', fn (Request $request) => Limit::perMinute(30)->by($request->ip()));
    }
}
