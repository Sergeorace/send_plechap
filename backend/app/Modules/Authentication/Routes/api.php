<?php

use App\Modules\Authentication\Http\Controllers\AuthController;
use App\Modules\Authentication\Http\Controllers\MeController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1')->middleware('api')->group(function () {
    Route::prefix('auth')->group(function () {
        Route::post('/otp/request', [AuthController::class, 'requestOtp'])
            ->middleware('throttle:5,1');
        Route::post('/otp/verify', [AuthController::class, 'verifyOtp'])
            ->middleware('throttle:10,1');
        Route::post('/refresh', [AuthController::class, 'refresh'])
            ->middleware('throttle:30,1');

        Route::middleware('auth:sanctum')->group(function () {
            Route::post('/logout', [AuthController::class, 'logout']);
            Route::post('/logout-all', [AuthController::class, 'logoutAll']);
        });
    });

    Route::middleware('auth:sanctum')->prefix('me')->group(function () {
        Route::get('/', [MeController::class, 'show']);
        Route::patch('/', [MeController::class, 'update']);
        Route::delete('/', [MeController::class, 'destroy']);

        Route::get('/roles', [MeController::class, 'roles']);
        Route::post('/roles/{role}', [MeController::class, 'switchRole']);

        Route::get('/devices', [MeController::class, 'devices']);
        Route::delete('/devices/{device}', [MeController::class, 'revokeDevice']);

        Route::get('/consents', [MeController::class, 'consents']);
        Route::post('/consents', [MeController::class, 'storeConsent']);

        Route::put('/pin', [MeController::class, 'setPin']);
        Route::post('/phone/change', [MeController::class, 'requestPhoneChange']);
        Route::post('/phone/confirm', [MeController::class, 'confirmPhoneChange']);
    });
});
