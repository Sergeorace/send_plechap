<?php

use App\Modules\Categories\Http\Controllers\CategoryController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1')->middleware('api')->group(function () {
    Route::get('/categories', [CategoryController::class, 'index']);
});
