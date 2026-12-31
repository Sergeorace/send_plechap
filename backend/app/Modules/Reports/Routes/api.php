<?php

use App\Modules\Reports\Http\Controllers\AdminReportController;
use App\Modules\Reports\Http\Controllers\CourierReportController;
use App\Modules\Reports\Http\Controllers\MerchantReportController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1')->middleware('api')->group(function () {
    Route::middleware('auth:sanctum')->group(function () {
        Route::prefix('merchant')->group(function () {
            Route::get('/shops/{shop}/reports', [MerchantReportController::class, 'show']);
            Route::get('/shops/{shop}/reports/orders.csv', [MerchantReportController::class, 'exportOrders']);
        });
        Route::get('/courier/reports', [CourierReportController::class, 'show']);
    });

    Route::middleware(['auth:sanctum', 'role:admin'])->group(function () {
        Route::get('/admin/reports/overview', [AdminReportController::class, 'overview']);
    });
});
