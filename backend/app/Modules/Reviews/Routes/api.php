<?php

use App\Modules\Reviews\Http\Controllers\AdminDisputeController;
use App\Modules\Reviews\Http\Controllers\DisputeController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1')->middleware('api')->group(function () {
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/disputes', [DisputeController::class, 'store']);
        Route::get('/disputes/mine', [DisputeController::class, 'mine']);
        Route::get('/disputes/{dispute}', [DisputeController::class, 'show']);
        Route::post('/disputes/{dispute}/evidences', [DisputeController::class, 'addEvidence']);
    });

    Route::middleware(['auth:sanctum', 'role:admin'])->prefix('admin')->group(function () {
        Route::get('/disputes', [AdminDisputeController::class, 'index']);
        Route::post('/disputes/{dispute}/resolve', [AdminDisputeController::class, 'resolve']);
    });
});
