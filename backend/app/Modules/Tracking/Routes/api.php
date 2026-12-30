<?php

use App\Modules\Tracking\Http\Controllers\TrackingController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1')->middleware('api')->group(function () {
    Route::get('/track/{code}', [TrackingController::class, 'show']);
});
