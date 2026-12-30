<?php

use App\Modules\Vitrine\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1')->middleware('api')->group(function () {
    Route::get('/home', [HomeController::class, 'index']);
    Route::get('/info-pages', [HomeController::class, 'infoPages']);
    Route::get('/info-pages/{slug}', [HomeController::class, 'infoPage']);
    Route::get('/delivery-pricing', [HomeController::class, 'deliveryPricing']);
});
