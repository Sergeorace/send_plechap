<?php

use App\Modules\Payments\Http\Controllers\PaymentController;
use App\Modules\Payments\Http\Controllers\PaymentWebhookController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1')->middleware('api')->group(function () {
    // Webhook public des agrégateurs — idempotent par (provider, event_id).
    Route::post('/webhooks/payments/{provider}', [PaymentWebhookController::class, 'store'])
        ->middleware('throttle:120,1');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/orders/{order}/payment', [PaymentController::class, 'show']);
        Route::post('/orders/{order}/pay', [PaymentController::class, 'initiate']);
    });

    Route::middleware(['auth:sanctum', 'role:admin'])->group(function () {
        Route::get('/admin/payments/export', [PaymentController::class, 'export']);
        Route::post('/admin/payments/{payment}/refund', [PaymentController::class, 'refund']);
    });
});
