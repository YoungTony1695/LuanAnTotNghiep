<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Controllers\Api\V1\CartController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\FaqController;

Route::prefix('v1')->group(function () {
    Route::get('/products/{id}/related', [ProductController::class, 'related']);

    // ===== Auth =====
    Route::post('/auth/register', [AuthController::class, 'register']);
    Route::post('/auth/login', [AuthController::class, 'login']);
    Route::middleware('auth:sanctum')->post('/auth/logout', [AuthController::class, 'logout']);

    // ===== Products =====
    Route::get('/products', [ProductController::class, 'index']);
    Route::get('/products/best-sellers', [ProductController::class, 'bestSellers']);
    Route::get('/products/{id}', [ProductController::class, 'show'])->whereNumber('id');


    // ===== Cart =====
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/cart', [CartController::class, 'show']);
        Route::post('/cart/add', [CartController::class, 'add']);
        Route::post('/cart/update/{id}', [CartController::class, 'update']);
        Route::delete('/cart/remove/{id}', [CartController::class, 'remove']);
    });

    // ===== Orders =====
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/orders', [OrderController::class, 'store']);
        Route::get('/orders/{id}', [OrderController::class, 'show']);
        Route::get('/orders', [OrderController::class, 'index']); // danh sách
    });

      // ===== FAQ Chatbot =====
    Route::post('/faq/chat', [FaqController::class, 'chat']);

    
    
});