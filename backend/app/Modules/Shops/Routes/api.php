<?php

use App\Modules\Products\Http\Controllers\MerchantProductController;
use App\Modules\Shops\Http\Controllers\MerchantShopController;
use App\Modules\Shops\Http\Controllers\PublicShopController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1')->middleware('api')->group(function () {
    Route::get('/shops', [PublicShopController::class, 'index']);
    Route::get('/shops/{slug}', [PublicShopController::class, 'show']);
    // Alias SEO-friendly : /boutique/{slug}
    Route::get('/boutique/{slug}', [PublicShopController::class, 'show']);

    // Espace commerçant (propriétaire, employé autorisé ou admin)
    Route::middleware('auth:sanctum')->prefix('merchant')->group(function () {
        Route::get('/shops', [MerchantShopController::class, 'index']);
        Route::post('/shops', [MerchantShopController::class, 'store']);

        Route::prefix('shops/{shop}')->group(function () {
            Route::get('/', [MerchantShopController::class, 'show']);
            Route::patch('/', [MerchantShopController::class, 'update']);
            Route::patch('/status', [MerchantShopController::class, 'updateStatus']);
            Route::put('/hours', [MerchantShopController::class, 'updateHours']);
            Route::put('/settings', [MerchantShopController::class, 'updateSettings']);
            Route::get('/dashboard', [MerchantShopController::class, 'dashboard']);
            Route::get('/share', [MerchantShopController::class, 'share']);
            Route::get('/employees', [MerchantShopController::class, 'employees']);
            Route::post('/employees', [MerchantShopController::class, 'storeEmployee']);
            Route::delete('/employees/{employee}', [MerchantShopController::class, 'destroyEmployee']);

            Route::get('/products', [MerchantProductController::class, 'index']);
            Route::post('/products', [MerchantProductController::class, 'store']);
            Route::post('/products/bulk', [MerchantProductController::class, 'bulkUpdate']);
        });
    });
});
