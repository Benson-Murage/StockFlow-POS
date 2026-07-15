<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\SyncController;
use App\Http\Controllers\MpesaController;

// Apply CORS to all API routes
Route::middleware('cors')->group(function () {
    // Mobile / API authentication endpoints for StockFlowPOS
    Route::post('/auth/login', [AuthController::class, 'login']);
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
});
