<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\MetricsController;
use App\Http\Controllers\MpesaController;
use App\Http\Controllers\SyncController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Apply CORS to all API routes
Route::middleware('cors')->group(function () {
    // Mobile / API authentication endpoints for StockFlowPOS
    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    // Route::post('/auth/register', [AuthController::class, 'register']); // Disabled: admin-created users only
    Route::post('/auth/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');

    // Unified Sync API endpoints for offline-first StockFlowPOS app
    Route::get('/sync/health', [SyncController::class, 'healthCheck']);
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/sync', [SyncController::class, 'fetch']);
        Route::post('/sync', [SyncController::class, 'push']);
    });

    // Test route to get current authenticated user
    Route::get('/user', function (Request $request) {
        return $request->user();
    })->middleware('auth:sanctum');

    // MPesa callback endpoint (public)
    Route::post('/payments/mpesa/callback', [MpesaController::class, 'callback'])->name('payments.mpesa.callback');

    // Health check (public)
    Route::get('/health', [HealthController::class, 'check'])->middleware('throttle:60,1');

    // Metrics endpoint (superadmin only)
    Route::middleware(['auth:sanctum', 'superadmin'])->group(function () {
        Route::get('/metrics', [MetricsController::class, 'index']);
    });
});
