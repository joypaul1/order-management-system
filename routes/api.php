<?php

use Illuminate\Support\Facades\Route;
use App\Modules\Identity\Http\Controllers\AuthController;
use App\Modules\Catalog\Http\Controllers\ProductController;
use App\Modules\Sales\Http\Controllers\OrderController;

Route::prefix('v1')->group(function () {

    // AUTH
    Route::post('auth/register', [AuthController::class, 'register']);
    Route::post('auth/login',    [AuthController::class, 'login']);
    Route::post('auth/refresh',  [AuthController::class, 'refresh']);
    Route::post('auth/logout',   [AuthController::class, 'logout'])
    ->middleware('jwt.auth');

    // PUBLIC PRODUCT BROWSE (optional)
    Route::get('products/search', [ProductController::class, 'search']);

    // PROTECTED - admin/vendor for catalog management
    Route::middleware(['jwt.auth', 'role:admin,vendor'])->group(function () {
        Route::get('products',                   [ProductController::class, 'index']);
        Route::post('products',                  [ProductController::class, 'store']);
        Route::get('products/{id}',              [ProductController::class, 'show']);
        Route::put('products/{id}',              [ProductController::class, 'update']);
        Route::delete('products/{id}',           [ProductController::class, 'destroy']);
        Route::post('products/{id}/toggle',      [ProductController::class, 'toggleActive']);
        Route::post('products/import/csv',       [ProductController::class, 'import']);
    });

    // ORDERS
    Route::middleware(['jwt.auth'])->group(function () {
        // customer: create & view own
        Route::post('orders',                   [OrderController::class, 'store']);
        Route::get('orders',                    [OrderController::class, 'index']);
        Route::get('orders/{id}',               [OrderController::class, 'show']);
    });

    // order status update only admin/vendor
    Route::middleware(['jwt.auth', 'role:admin,vendor'])->group(function () {
        Route::post('orders/{id}/status', [OrderController::class, 'updateStatus']);
    });
});
