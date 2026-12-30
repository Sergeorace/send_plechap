<?php

use App\Modules\Orders\Http\Controllers\CartController;
use App\Modules\Orders\Http\Controllers\MerchantOrderController;
use App\Modules\Orders\Http\Controllers\OrderController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1')->middleware('api')->group(function () {
    // Panier — compte ou invité (X-Guest-Token)
    Route::prefix('cart')->group(function () {
        Route::get('/', [CartController::class, 'show']);
        Route::post('/items', [CartController::class, 'addItem']);
        Route::patch('/items/{item}', [CartController::class, 'updateItem']);
        Route::delete('/items/{item}', [CartController::class, 'removeItem']);
        Route::delete('/', [CartController::class, 'clear']);
    });

    // Commandes client — checkout accessible aux invités (guest_phone)
    // Idempotency-Key : un double envoi (réseau instable) ne crée pas deux commandes.
    Route::post('/orders/checkout', [OrderController::class, 'checkout'])
        ->middleware(['throttle:20,1', 'idempotent']);

    Route::middleware('auth:sanctum')->prefix('orders')->group(function () {
        Route::get('/', [OrderController::class, 'index']);
        Route::get('/{order}', [OrderController::class, 'show']);
        Route::post('/{order}/cancel', [OrderController::class, 'cancel']);
        Route::post('/{order}/reorder', [OrderController::class, 'reorder']);
        Route::get('/{order}/receipt', [OrderController::class, 'receipt']);
    });

    // Commandes commerçant
    Route::middleware('auth:sanctum')->prefix('merchant')->group(function () {
        Route::get('/shops/{shop}/orders', [MerchantOrderController::class, 'index']);
        Route::post('/shops/{shop}/orders/manual', [MerchantOrderController::class, 'storeManual']);
        Route::get('/orders/{order}', [MerchantOrderController::class, 'show']);
        Route::post('/orders/{order}/confirm', [MerchantOrderController::class, 'confirm']);
        Route::post('/orders/{order}/reject', [MerchantOrderController::class, 'reject']);
        Route::post('/orders/{order}/status', [MerchantOrderController::class, 'updateStatus']);
    });
});
