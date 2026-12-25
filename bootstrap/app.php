<?php

use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [SecurityHeaders::class]);
        $middleware->redirectUsersTo('/dashboard');
        $middleware->trimStrings(except: ['current_password', 'password', 'password_confirmation', 'merchant_password', 'fonebiz_password', 'api_key', 'secret_key']);
        $middleware->alias(['arthixpay.apikey' => \App\Http\Middleware\ApiKeyAuth::class]);
        // The embedded checkout can confirm a test payment cross-origin (test mode only, reference-guarded).
        $middleware->validateCsrfTokens(except: ['pay/*/simulate']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Never keep a provider password in the session after a form mistake.
        $exceptions->dontFlash(['merchant_password', 'fonebiz_password', 'api_key', 'secret_key']);
    })->create();
