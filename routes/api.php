<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\PublicProductController;
use App\Http\Controllers\Api\VendorProductController;
use Illuminate\Support\Facades\Route;

// Public Endpoints
Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/login', [AuthController::class, 'login']);

Route::get('/products', [PublicProductController::class, 'index']);
Route::get('/products/{product}', [PublicProductController::class, 'show']);

Route::post('/orders', [OrderController::class, 'store']);

// Protected Vendor Endpoints
Route::middleware('auth:sanctum')->group(function () {
    Route::apiResource('vendor/products', VendorProductController::class);
});
