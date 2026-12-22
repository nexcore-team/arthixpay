<?php

use App\Http\Controllers\Api\PaymentApiController;
use Illuminate\Support\Facades\Route;

/*
 * Public payments API. Served under /api by Laravel, so the full paths are
 * /api/v1/payments and /api/v1/payments/{id}. Every call needs a ARTHIXPAY
 * key (see the ApiKeyAuth middleware).
 */
Route::prefix('v1')->middleware(['arthixpay.apikey', 'throttle:60,1'])->group(function () {
    Route::post('/payments', [PaymentApiController::class, 'store']);
    Route::get('/payments/{reference}', [PaymentApiController::class, 'show'])->where('reference', '[A-Za-z0-9]+');
});
