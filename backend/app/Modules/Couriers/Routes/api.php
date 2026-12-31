<?php

use App\Modules\Couriers\Http\Controllers\CourierController;
use App\Modules\Couriers\Http\Controllers\PublicCourierController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1')->middleware('api')->group(function () {
    Route::get('/couriers/available', [PublicCourierController::class, 'index']);

    // Espace livreur : profil, disponibilité, position GPS (LVR).
    Route::middleware('auth:sanctum')->prefix('courier')->group(function () {
        Route::get('/me', [CourierController::class, 'me']);
        Route::post('/apply', [CourierController::class, 'apply'])
            ->middleware('throttle:10,1');
        Route::patch('/me', [CourierController::class, 'update']);
        Route::post('/availability', [CourierController::class, 'updateAvailability']);
        Route::post('/location', [CourierController::class, 'updateLocation']);
        Route::get('/wallet', [CourierController::class, 'wallet']);
        Route::get('/remittances', [CourierController::class, 'remittances']);
        Route::post('/remittances', [CourierController::class, 'storeRemittance']);
    });
});
