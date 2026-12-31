<?php

use App\Modules\Support\Http\Controllers\AbuseReportController;
use App\Modules\Support\Http\Controllers\AdminSupportController;
use App\Modules\Support\Http\Controllers\SupportController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1')->middleware('api')->group(function () {
    Route::get('/support/faq', [SupportController::class, 'faq']);
    Route::get('/support/contact', [SupportController::class, 'contact']);

    Route::middleware('auth:sanctum')->prefix('support')->group(function () {
        Route::post('/tickets', [SupportController::class, 'storeTicket']);
        Route::get('/tickets', [SupportController::class, 'myTickets']);
        Route::get('/tickets/{ticket}', [SupportController::class, 'showTicket']);
        Route::post('/tickets/{ticket}/messages', [SupportController::class, 'reply']);
    });

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/reports', [AbuseReportController::class, 'store']);
        Route::get('/reports/mine', [AbuseReportController::class, 'mine']);
    });

    Route::middleware(['auth:sanctum', 'role:admin'])->prefix('admin')->group(function () {
        Route::get('/support/tickets', [AdminSupportController::class, 'index']);
        Route::post('/support/tickets/{ticket}/assign', [AdminSupportController::class, 'assign']);
        Route::post('/support/tickets/{ticket}/reply', [AdminSupportController::class, 'reply']);
        Route::post('/support/tickets/{ticket}/close', [AdminSupportController::class, 'close']);
        Route::post('/support/tickets/{ticket}/reopen', [AdminSupportController::class, 'reopen']);
        Route::get('/reports', [AbuseReportController::class, 'adminIndex']);
        Route::post('/reports/{report}/resolve', [AbuseReportController::class, 'resolve']);
    });
});
