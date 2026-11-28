<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProductApiController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ShipmentController;
use App\Http\Controllers\TagController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);

    Route::get('/products', [ProductApiController::class, 'index']);
    Route::get('/products/{product}', [ProductApiController::class, 'show']);

    Route::middleware(['auth:sanctum', 'active'])->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::post('/products', [ProductApiController::class, 'store']);
        Route::match(['put', 'patch'], '/products/{product}', [ProductApiController::class, 'update']);
        Route::delete('/products/{product}', [ProductApiController::class, 'destroy']);

        // Повний адміністративний API для решти сутностей предметної області.
        Route::middleware('admin')->as('api.')->group(function () {
            Route::apiResources([
                'categories' => CategoryController::class,
                'tags' => TagController::class,
                'users' => UserController::class,
                'carts' => CartController::class,
                'orders' => OrderController::class,
                'shipments' => ShipmentController::class,
            ]);

            Route::post('/carts/{cart}/items', [CartController::class, 'addItem'])->name('carts.items.store');
            Route::delete('/carts/{cart}/items/{cartItem}', [CartController::class, 'removeItem'])->name('carts.items.destroy');
            Route::post('/orders/{order}/shipment', [ShipmentController::class, 'storeForOrder'])->name('orders.shipment.store');
        });
    });
});
