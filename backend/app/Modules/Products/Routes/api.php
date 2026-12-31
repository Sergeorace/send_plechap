<?php

use App\Modules\Products\Http\Controllers\MerchantProductController;
use App\Modules\Products\Http\Controllers\PublicProductController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1')->middleware('api')->group(function () {
    Route::get('/catalog/products', [PublicProductController::class, 'index']);
    Route::get('/catalog/products/{product}', [PublicProductController::class, 'show']);

    // Espace commerçant — routes scopées à l'article (la boutique est résolue via product->shop)
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/catalog/products/{product}/report', [PublicProductController::class, 'report']);
    });

    Route::middleware('auth:sanctum')->prefix('merchant')->group(function () {
        Route::get('/products/{product}', [MerchantProductController::class, 'show']);
        Route::patch('/products/{product}', [MerchantProductController::class, 'update']);
        Route::delete('/products/{product}', [MerchantProductController::class, 'destroy']);
        Route::patch('/products/{product}/status', [MerchantProductController::class, 'updateStatus']);
        Route::post('/products/{product}/photos', [MerchantProductController::class, 'storePhoto']);
        Route::delete('/products/{product}/photos/{photo}', [MerchantProductController::class, 'destroyPhoto']);
        Route::post('/products/{product}/variants', [MerchantProductController::class, 'storeVariant']);
        Route::patch('/products/{product}/variants/{variant}', [MerchantProductController::class, 'updateVariant']);
        Route::delete('/products/{product}/variants/{variant}', [MerchantProductController::class, 'destroyVariant']);
        Route::put('/products/{product}/stock', [MerchantProductController::class, 'updateStock']);
        Route::get('/products/{product}/stock-movements', [MerchantProductController::class, 'stockMovements']);
        Route::post('/products/{product}/duplicate', [MerchantProductController::class, 'duplicate']);
    });
});
