<?php

use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\SyncController;
use Illuminate\Support\Facades\Route;

Route::post('/sync/trigger', [SyncController::class, 'trigger']);
Route::get('/sync/status', [SyncController::class, 'status']);
Route::get('/sync/history', [SyncController::class, 'history']);
Route::get('/sync/failed-jobs', [SyncController::class, 'failedJobs']);
Route::post('/sync/retry/{jobId}', [SyncController::class, 'retry']);
Route::get('/sync/{identifier}', [SyncController::class, 'show']);

Route::get('/products', [ProductController::class, 'index']);

Route::get('/health', [HealthController::class, 'index']);
