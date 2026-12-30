<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Pléchap API — versionnée
|--------------------------------------------------------------------------
|
| Toutes les routes métier sont montées sous /api/v1.
| Chaque module expose ses routes dans app/Modules/<Module>/Routes/api.php
| (ou via un RouteServiceProvider dédié quand nécessaire).
|
*/

Route::prefix('v1')->group(function () {
    Route::get('/health', fn () => response()->json(['data' => ['status' => 'ok']]));

    // Modules : décommenter et monter les routes de chaque module ici.
    // Exemple :
    // Route::middleware('auth:sanctum')->group(function () {
    //     Route::apiResource('orders', \App\Modules\Orders\Http\Controllers\OrderController::class);
    // });
});
