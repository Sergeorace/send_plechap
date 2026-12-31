<?php

use App\Modules\Deliveries\Http\Controllers\CourierMissionController;
use App\Modules\Deliveries\Http\Controllers\MerchantDeliveryController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1')->middleware('api')->group(function () {
    // Livraisons côté commerçant (LIV).
    Route::middleware('auth:sanctum')->prefix('merchant')->group(function () {
        Route::get('/shops/{shop}/deliveries', [MerchantDeliveryController::class, 'index']);
        Route::post('/shops/{shop}/deliveries', [MerchantDeliveryController::class, 'store']);
        Route::get('/deliveries/{delivery}', [MerchantDeliveryController::class, 'show']);
        Route::get('/deliveries/{delivery}/label', [MerchantDeliveryController::class, 'label']);
        Route::post('/deliveries/{delivery}/assign', [MerchantDeliveryController::class, 'assign']);
        Route::post('/deliveries/{delivery}/cancel', [MerchantDeliveryController::class, 'cancel']);
        Route::post('/deliveries/{delivery}/reschedule', [MerchantDeliveryController::class, 'reschedule']);
    });

    // Missions côté livreur (LVR).
    Route::middleware('auth:sanctum')->prefix('courier')->group(function () {
        Route::get('/offers', [CourierMissionController::class, 'offers']);
        Route::post('/offers/{offer}/accept', [CourierMissionController::class, 'acceptOffer']);
        Route::post('/offers/{offer}/decline', [CourierMissionController::class, 'declineOffer']);
        Route::get('/deliveries', [CourierMissionController::class, 'deliveries']);
        Route::get('/deliveries/{delivery}', [CourierMissionController::class, 'showDelivery']);
        Route::post('/deliveries/{delivery}/status', [CourierMissionController::class, 'updateStatus']);
        Route::post('/deliveries/{delivery}/cod', [CourierMissionController::class, 'recordCod']);
        Route::post('/incidents', [CourierMissionController::class, 'storeIncident']);
        Route::get('/incidents', [CourierMissionController::class, 'incidents']);
    });
});
