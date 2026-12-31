<?php

use App\Modules\Administration\Http\Controllers\AdminActorController;
use App\Modules\Administration\Http\Controllers\AdminConfigController;
use App\Modules\Administration\Http\Controllers\AdminContentController;
use App\Modules\Administration\Http\Controllers\AdminOpsController;
use App\Modules\Administration\Http\Controllers\AdminReportController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1')->middleware('api')->group(function () {
    Route::middleware(['auth:sanctum', 'role:admin'])->prefix('admin')->group(function () {
        // Acteurs (ADM-01/05/07)
        Route::get('/users', [AdminActorController::class, 'users']);
        Route::post('/users/{user}/status', [AdminActorController::class, 'updateUserStatus']);
        Route::get('/users/{user}/reliability', [AdminActorController::class, 'reliability']);
        Route::get('/shops', [AdminActorController::class, 'shops']);
        Route::post('/shops/{shop}/status', [AdminActorController::class, 'updateShopStatus']);
        Route::get('/couriers', [AdminActorController::class, 'couriers']);
        Route::post('/couriers/{courier}/status', [AdminActorController::class, 'updateCourierStatus']);
        Route::get('/couriers/{courier}/documents', [AdminActorController::class, 'courierDocuments']);
        Route::post('/courier-documents/{document}/review', [AdminActorController::class, 'reviewCourierDocument']);
        Route::get('/audit-logs', [AdminActorController::class, 'auditLogs']);
        Route::get('/ops/alerts', [AdminOpsController::class, 'alerts']);
        Route::get('/signalements', [AdminReportController::class, 'index']);
        Route::post('/signalements/{report}/action', [AdminReportController::class, 'action']);
        Route::get('/subscriptions/stats', [AdminActorController::class, 'subscriptionStats']);

        // Contenu (ADM-02/04/06)
        Route::get('/categories', [AdminContentController::class, 'categories']);
        Route::post('/categories', [AdminContentController::class, 'storeCategory']);
        Route::patch('/categories/{category}', [AdminContentController::class, 'updateCategory']);
        Route::get('/banners', [AdminContentController::class, 'banners']);
        Route::post('/banners', [AdminContentController::class, 'storeBanner']);
        Route::patch('/banners/{banner}', [AdminContentController::class, 'updateBanner']);
        Route::delete('/banners/{banner}', [AdminContentController::class, 'destroyBanner']);
        Route::get('/info-pages', [AdminContentController::class, 'infoPages']);
        Route::post('/info-pages', [AdminContentController::class, 'storeInfoPage']);
        Route::patch('/info-pages/{infoPage}', [AdminContentController::class, 'updateInfoPage']);
        Route::delete('/info-pages/{infoPage}', [AdminContentController::class, 'destroyInfoPage']);
        Route::get('/message-templates', [AdminContentController::class, 'templates']);
        Route::post('/message-templates', [AdminContentController::class, 'storeTemplate']);

        // Configuration (ADM-03/08/09)
        Route::get('/zones', [AdminConfigController::class, 'zones']);
        Route::post('/zones', [AdminConfigController::class, 'storeZone']);
        Route::patch('/zones/{zone}', [AdminConfigController::class, 'updateZone']);
        Route::post('/tariffs', [AdminConfigController::class, 'storeTariff']);
        Route::get('/relay-points', [AdminConfigController::class, 'relayPoints']);
        Route::post('/relay-points', [AdminConfigController::class, 'storeRelayPoint']);
        Route::patch('/relay-points/{relayPoint}', [AdminConfigController::class, 'updateRelayPoint']);
        Route::get('/subscription-plans', [AdminConfigController::class, 'plans']);
        Route::post('/subscription-plans', [AdminConfigController::class, 'storePlan']);
        Route::patch('/subscription-plans/{plan}', [AdminConfigController::class, 'updatePlan']);
        Route::get('/blacklist', [AdminConfigController::class, 'blacklist']);
        Route::post('/blacklist', [AdminConfigController::class, 'storeBlacklist']);
        Route::post('/blacklist/{entry}/lift', [AdminConfigController::class, 'liftBlacklist']);
        Route::get('/app-versions', [AdminConfigController::class, 'appVersions']);
        Route::post('/app-versions', [AdminConfigController::class, 'storeAppVersion']);
        Route::get('/feature-flags', [AdminConfigController::class, 'featureFlags']);
        Route::post('/feature-flags', [AdminConfigController::class, 'storeFeatureFlag']);
    });
});
