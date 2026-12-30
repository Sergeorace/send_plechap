<?php

use App\Modules\Addresses\Http\Controllers\AddressController;
use App\Modules\Addresses\Http\Controllers\GeoController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1')->middleware('api')->group(function () {
    // Référentiel géographique public
    Route::get('/geo/cities', [GeoController::class, 'cities']);
    Route::get('/geo/cities/{city}/neighborhoods', [GeoController::class, 'neighborhoods']);
    Route::get('/geo/landmarks', [GeoController::class, 'landmarks']);
    Route::get('/geo/zones', [GeoController::class, 'zones']);

    // Carnet d'adresses (client connecté)
    Route::middleware('auth:sanctum')->prefix('addresses')->group(function () {
        Route::get('/', [AddressController::class, 'index']);
        Route::post('/', [AddressController::class, 'store']);
        Route::get('/{address}', [AddressController::class, 'show']);
        Route::patch('/{address}', [AddressController::class, 'update']);
        Route::delete('/{address}', [AddressController::class, 'destroy']);
        Route::post('/{address}/confirm-position', [AddressController::class, 'confirmPosition']);
    });
});
