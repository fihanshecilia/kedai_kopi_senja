<?php

use App\Http\Controllers\Api\CustomerAuthController;
use App\Http\Controllers\Api\CustomerOrderController;
use Illuminate\Support\Facades\Route;

Route::prefix('customer')->name('api.customer.')->group(function () {
    Route::post('/register', [CustomerAuthController::class, 'register'])->name('register');
    Route::post('/login', [CustomerAuthController::class, 'login'])->name('login');

    Route::middleware('customer.api')->group(function () {
        Route::patch('/password', [CustomerAuthController::class, 'updatePassword'])->name('password.update');
        Route::post('/password', [CustomerAuthController::class, 'updatePassword'])->name('password.update.post');
        Route::post('/logout', [CustomerAuthController::class, 'logout'])->name('logout');
        Route::get('/menus', [CustomerOrderController::class, 'menus'])->name('menus');
        Route::post('/orders', [CustomerOrderController::class, 'store'])->name('orders.store');
        Route::get('/orders', [CustomerOrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{id}', [CustomerOrderController::class, 'show'])->name('orders.show');
        Route::get('/orders/{id}/receipt', [CustomerOrderController::class, 'receipt'])->name('orders.receipt');
    });
});
