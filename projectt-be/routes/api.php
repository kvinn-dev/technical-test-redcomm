<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\LowStockController;
use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Controllers\Api\V1\StockMovementController;
use App\Http\Controllers\Api\V1\WarehouseController;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class)->name('api.v1.health');

Route::prefix('auth')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])->name('api.v1.auth.login');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('api.v1.auth.logout');
    });
});

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me'])->name('api.v1.me');
    Route::get('/warehouses', [WarehouseController::class, 'index'])->name('api.v1.warehouses.index');
    Route::get('/categories', [CategoryController::class, 'index'])->name('api.v1.categories.index');
    Route::get('/products', [ProductController::class, 'index'])->name('api.v1.products.index');

    Route::middleware('role:staff')->prefix('stock-movements')->group(function () {
        Route::post('/in', [StockMovementController::class, 'storeIn'])->name('api.v1.stock-movements.in');
        Route::post('/out', [StockMovementController::class, 'storeOut'])->name('api.v1.stock-movements.out');
    });

    Route::middleware('role:manager')->post('/stock-movements/transfer', [StockMovementController::class, 'transfer'])
        ->name('api.v1.stock-movements.transfer');

    Route::middleware('role:purchasing')->get('/low-stock', [LowStockController::class, 'index'])
        ->name('api.v1.low-stock.index');

    Route::middleware('role:auditor')->get('/products/{product}/movements', [StockMovementController::class, 'history'])
        ->name('api.v1.products.movements');
});
