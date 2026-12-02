<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BahanController;
use App\Http\Controllers\Kasir\PesananController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\StaffAccountController;
use App\Http\Controllers\CsvImportController;
use App\Http\Controllers\PasswordResetController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
Route::get('/forgot-password', [PasswordResetController::class, 'requestForm'])->name('password.request');
Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])
    ->middleware('throttle:6,1')
    ->name('password.email');
Route::get('/reset-password/{token}', [PasswordResetController::class, 'resetForm'])->name('password.reset');
Route::post('/reset-password', [PasswordResetController::class, 'resetPassword'])
    ->middleware('throttle:6,1')
    ->name('password.store');

Route::redirect('/', '/login');

Route::middleware(['auth'])->group(function () {
    Route::post('/password', [StaffAccountController::class, 'updatePassword'])->name('password.update');
    Route::post('/account/email', [StaffAccountController::class, 'updateEmail'])->name('account.email.update');

    Route::middleware('role:manajer')->prefix('manajer')->name('manajer.')->group(function () {

        Route::resource('menu', MenuController::class)->except(['show']);
        Route::patch('/menu/{menu}/status', [MenuController::class, 'toggleStatus'])->name('menu.status');

        Route::get('/bahan', [BahanController::class, 'index'])->name('bahan.index');
        Route::get('/bahan/create', [BahanController::class, 'create'])->name('bahan.create');
        Route::post('/bahan', [BahanController::class, 'store'])->name('bahan.store');
        Route::get('/bahan/{bahan}/edit', [BahanController::class, 'edit'])->name('bahan.edit');
        Route::put('/bahan/{bahan}', [BahanController::class, 'update'])->name('bahan.update');
        Route::delete('/bahan/{bahan}', [BahanController::class, 'destroy'])->name('bahan.destroy');
        Route::patch('/bahan/{bahan}/status', [BahanController::class, 'toggleStatus'])->name('bahan.status');

        Route::post('/stok-masuk', [BahanController::class, 'stockIn'])->name('stok-masuk.store');
        Route::post('/penyesuaian-stok', [BahanController::class, 'adjustStock'])->name('penyesuaian-stok.store');

        Route::get('/resep', [BahanController::class, 'recipes'])->name('resep.index');
        Route::post('/resep', [BahanController::class, 'storeRecipe'])->name('resep.store');

        Route::delete('/resep/{resep}', [BahanController::class, 'destroyRecipe'])->name('resep.destroy');
        Route::patch('/resep/{resep}/status', [BahanController::class, 'toggleRecipeStatus'])->name('resep.status');

        Route::patch('/resep/menu/{menu}/status', [BahanController::class, 'toggleMenuRecipeStatus'])
            ->name('resep.menu.status');

        Route::delete('/resep/menu/{menu}', [BahanController::class, 'destroyMenuRecipe'])
            ->name('resep.menu.destroy');

        Route::get('/laporan', [BahanController::class, 'reports'])->name('laporan');

        Route::post('/sinkronisasi-harga', [BahanController::class, 'syncPrices'])->name('harga.sync');

        Route::get('/import-csv', [CsvImportController::class, 'index'])
            ->name('import-csv.index');

        Route::get('/import-csv/template/{type}', [CsvImportController::class, 'template'])
            ->name('import-csv.template');

        Route::post('/import-csv/{type}', [CsvImportController::class, 'upload'])
            ->name('import-csv.upload');
    });

    Route::middleware('role:kasir')->prefix('kasir')->name('kasir.')->group(function () {
        Route::get('/pesanan', [PesananController::class, 'index'])->name('pesanan.index');
        Route::post('/pesanan', [PesananController::class, 'store'])->name('pesanan.store');
        Route::get('/pesanan/{pesanan}', [PesananController::class, 'show'])->name('pesanan.show');
        Route::patch('/pesanan/{pesanan}/status', [PesananController::class, 'updateStatus'])->name('pesanan.status');
    });
});
