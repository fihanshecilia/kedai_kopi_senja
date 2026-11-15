<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\BerandaController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Manajer\DashboardController as ManajerDashboardController;
use App\Http\Controllers\Kasir\DashboardController as KasirDashboardController;
use App\Http\Controllers\BahanController;   

Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::get('/', [BerandaController::class, 'index']);
Route::get('/beranda', [BerandaController::class, 'index']);

Route::middleware(['auth'])->group(function () {
    Route::get('/manajer/dashboard', [ManajerDashboardController::class, 'index'])->name('manajer.dashboard');
    Route::get('/kasir/dashboard', [KasirDashboardController::class, 'index'])->name('kasir.dashboard');

    Route::get('/manajer/menu', [MenuController::class, 'index'])->name('manajer.menu.index');
    Route::get('/manajer/menu/create', [MenuController::class, 'create'])->name('manajer.menu.create');
    Route::post('/manajer/menu', [MenuController::class, 'store'])->name('manajer.menu.store');
    Route::get('/manajer/menu/{id}/edit', [MenuController::class, 'edit'])->name('manajer.menu.edit');
    Route::put('/manajer/menu/{id}', [MenuController::class, 'update'])->name('manajer.menu.update');
    Route::delete('/manajer/menu/{id}', [MenuController::class, 'destroy'])->name('manajer.menu.destroy');

    Route::get('/manajer/bahan', [BahanController::class, 'index'])->name('manajer.bahan.index');
    Route::get('/manajer/bahan/create', [BahanController::class, 'create'])->name('manajer.bahan.create');
    Route::post('/manajer/bahan', [BahanController::class, 'store'])->name('manajer.bahan.store');
});