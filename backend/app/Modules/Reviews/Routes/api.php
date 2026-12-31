<?php

use App\Modules\Reviews\Http\Controllers\AdminDisputeController;
use App\Modules\Reviews\Http\Controllers\DisputeController;
use App\Modules\Reviews\Http\Controllers\ReviewController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1')->middleware('api')->group(function () {
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/disputes', [DisputeController::class, 'store']);
        Route::get('/disputes/mine', [DisputeController::class, 'mine']);
        Route::get('/disputes/{dispute}', [DisputeController::class, 'show']);
        Route::post('/disputes/{dispute}/evidences', [DisputeController::class, 'addEvidence']);

        Route::post('/orders/{order}/reviews', [ReviewController::class, 'storeForOrder']);
        Route::post('/reviews', [ReviewController::class, 'store']);
        Route::get('/reviews/mine', [ReviewController::class, 'mine']);
        Route::post('/reviews/{review}/reply', [ReviewController::class, 'reply']);
    });

    Route::get('/products/{product}/reviews', [ReviewController::class, 'forProduct']);
    Route::get('/shops/{shop}/reviews', [ReviewController::class, 'forShop']);
    Route::get('/couriers/{courier}/reviews', [ReviewController::class, 'forCourier']);

    Route::middleware(['auth:sanctum', 'role:admin'])->prefix('admin')->group(function () {
        Route::get('/disputes', [AdminDisputeController::class, 'index']);
        Route::post('/disputes/{dispute}/resolve', [AdminDisputeController::class, 'resolve']);
        Route::get('/reviews', [ReviewController::class, 'adminIndex']);
        Route::post('/reviews/{review}/moderate', [ReviewController::class, 'moderate']);
    });
});
