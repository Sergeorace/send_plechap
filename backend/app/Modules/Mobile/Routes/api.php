<?php

use App\Modules\Mobile\Http\Controllers\AppConfigController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1')->middleware('api')->group(function () {
    // Configuration à distance : versions + feature flags (MOB-04/13).
    Route::get('/app/config', [AppConfigController::class, 'show'])
        ->middleware('throttle:60,1');
});
