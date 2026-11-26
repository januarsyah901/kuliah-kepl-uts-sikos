<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\KamarController;
use App\Http\Controllers\KamarMaintenanceController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/
Route::get('/health', HealthController::class)->name('api.health');
Route::post('/login', [AuthController::class, 'login'])->name('login');

/*
|--------------------------------------------------------------------------
| Protected Routes (Sanctum)
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('api.logout');
    Route::get('/me', [AuthController::class, 'me'])->name('api.me');

    // Resource CRUD Kamar Kos
    Route::apiResource('kamars', KamarController::class);

    // Tiket Perawatan Kamar
    Route::get('/kamars/{kamar}/maintenances', [KamarMaintenanceController::class, 'index']);
    Route::post('/kamars/{kamar}/maintenances', [KamarMaintenanceController::class, 'store']);
    Route::patch('/maintenances/{maintenance}/resolve', [KamarMaintenanceController::class, 'resolve']);
});
