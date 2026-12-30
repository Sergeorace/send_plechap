<?php

use App\Modules\Couriers\Http\Controllers\PublicCourierController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1')->middleware('api')->group(function () {
    Route::get('/couriers/available', [PublicCourierController::class, 'index']);
});
