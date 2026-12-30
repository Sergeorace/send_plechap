<?php

use App\Modules\Shops\Http\Controllers\PublicShopController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1')->middleware('api')->group(function () {
    Route::get('/shops', [PublicShopController::class, 'index']);
    Route::get('/shops/{slug}', [PublicShopController::class, 'show']);
    // Alias SEO-friendly : /boutique/{slug}
    Route::get('/boutique/{slug}', [PublicShopController::class, 'show']);
});
