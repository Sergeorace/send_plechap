<?php

use App\Modules\Subscriptions\Http\Controllers\SubscriptionController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1')->middleware('api')->group(function () {
    // Offres publiques.
    Route::get('/subscriptions/plans', [SubscriptionController::class, 'plans']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/subscriptions/mine', [SubscriptionController::class, 'mine']);
        Route::get('/subscriptions/simulator', [SubscriptionController::class, 'simulator']);
        Route::post('/subscriptions', [SubscriptionController::class, 'store']);
        Route::post('/subscriptions/{subscription}/cancel', [SubscriptionController::class, 'cancel']);
        Route::post('/subscriptions/{subscription}/change', [SubscriptionController::class, 'change']);
        Route::get('/subscriptions/{subscription}/invoices', [SubscriptionController::class, 'invoices']);
    });
});
