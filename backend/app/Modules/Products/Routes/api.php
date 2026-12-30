<?php

use App\Modules\Products\Http\Controllers\PublicProductController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1')->middleware('api')->group(function () {
    Route::get('/catalog/products', [PublicProductController::class, 'index']);
    Route::get('/catalog/products/{product}', [PublicProductController::class, 'show']);
});
