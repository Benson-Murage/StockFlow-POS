<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\MetricsController;
use App\Http\Controllers\MpesaController;
use App\Http\Controllers\SyncController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('cors')->prefix('v1')->group(function () {
    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::post('/auth/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::post('/auth/logout', [AuthController::class, 'logout'])->middleware(['auth:sanctum', 'active.user']);
    Route::post('/auth/refresh-token', [AuthController::class, 'refreshToken'])->middleware(['auth:sanctum', 'active.user']);
    Route::post('/auth/logout-all', [AuthController::class, 'logoutAll'])->middleware(['auth:sanctum', 'active.user']);

    Route::get('/sync/health', [SyncController::class, 'healthCheck']);
    Route::middleware(['auth:sanctum', 'active.user'])->group(function () {
        Route::get('/sync', [SyncController::class, 'fetch']);
        Route::post('/sync', [SyncController::class, 'push']);
        Route::get('/user', function (Request $request) {
            return $request->user();
        });
    });

    Route::post('/payments/mpesa/callback', [MpesaController::class, 'callback'])->name('payments.mpesa.callback');

    Route::get('/health', [HealthController::class, 'check'])->middleware('throttle:60,1');

    Route::middleware(['auth:sanctum', 'active.user', 'superadmin'])->group(function () {
        Route::get('/metrics', [MetricsController::class, 'index']);
    });

    Route::middleware(['auth:sanctum', 'active.user'])->group(function () {
        Route::get('/scheduled-reports', [App\Http\Controllers\ReportController::class, 'getScheduledReports']);
        Route::post('/scheduled-reports', [App\Http\Controllers\ReportController::class, 'storeScheduledReport']);
        Route::put('/scheduled-reports/{id}', [App\Http\Controllers\ReportController::class, 'updateScheduledReport']);
        Route::delete('/scheduled-reports/{id}', [App\Http\Controllers\ReportController::class, 'deleteScheduledReport']);
        Route::patch('/scheduled-reports/{id}/toggle', [App\Http\Controllers\ReportController::class, 'toggleScheduledReport']);
    });
});

Route::middleware('cors')->group(function () {
    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::post('/auth/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::post('/auth/logout', [AuthController::class, 'logout'])->middleware(['auth:sanctum', 'active.user']);
    Route::post('/auth/refresh-token', [AuthController::class, 'refreshToken'])->middleware(['auth:sanctum', 'active.user']);
    Route::post('/auth/logout-all', [AuthController::class, 'logoutAll'])->middleware(['auth:sanctum', 'active.user']);
    Route::get('/sync/health', [SyncController::class, 'healthCheck']);
    Route::middleware(['auth:sanctum', 'active.user'])->group(function () {
        Route::get('/sync', [SyncController::class, 'fetch']);
        Route::post('/sync', [SyncController::class, 'push']);
        Route::get('/user', function (Request $request) {
            return $request->user();
        });
    });
    Route::post('/payments/mpesa/callback', [MpesaController::class, 'callback'])->name('payments.mpesa.callback');
    Route::get('/health', [HealthController::class, 'check'])->middleware('throttle:60,1');

    Route::middleware(['auth:sanctum', 'active.user', 'superadmin'])->group(function () {
        Route::get('/metrics', [MetricsController::class, 'index']);
    });

    Route::middleware(['auth:sanctum', 'active.user'])->group(function () {
        Route::get('/scheduled-reports', [App\Http\Controllers\ReportController::class, 'getScheduledReports']);
        Route::post('/scheduled-reports', [App\Http\Controllers\ReportController::class, 'storeScheduledReport']);
        Route::put('/scheduled-reports/{id}', [App\Http\Controllers\ReportController::class, 'updateScheduledReport']);
        Route::delete('/scheduled-reports/{id}', [App\Http\Controllers\ReportController::class, 'deleteScheduledReport']);
        Route::patch('/scheduled-reports/{id}/toggle', [App\Http\Controllers\ReportController::class, 'toggleScheduledReport']);
    });
});
