<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\GalleryController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\SubscriptionController;
use Illuminate\Support\Facades\Route;

// Desktop app authentication (no token required)
Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:login');

// Protected API routes (require API token)
Route::middleware('api.token')->group(function () {
    // Subscription status
    Route::get('/subscription', [SubscriptionController::class, 'status']);

    // Galleries
    Route::get('/galleries', [GalleryController::class, 'index']);
    Route::post('/galleries', [GalleryController::class, 'store']);
    Route::post('/galleries/{gallery}/images', [GalleryController::class, 'uploadImage']);
    Route::post('/galleries/{gallery}/finalize', [GalleryController::class, 'finalize']);

    // Orders
    Route::get('/orders', [OrderController::class, 'index']);
});
