<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Login & daftar TERPISAH untuk Penyewa dan Pemilik Lapangan
|--------------------------------------------------------------------------
| `login`  = halaman pilih peran (nama route dipertahankan untuk middleware auth)
| `logout` = keluar untuk semua role
*/
Route::middleware('guest')->group(function () {
    Route::get('/masuk', [LoginController::class, 'choose'])->name('login');

    Route::get('/masuk/penyewa', [LoginController::class, 'showRenter'])->name('login.renter');
    Route::post('/masuk/penyewa', [LoginController::class, 'attemptRenter'])->name('login.renter.attempt');

    Route::get('/masuk/pemilik', [LoginController::class, 'showOwner'])->name('login.owner');
    Route::post('/masuk/pemilik', [LoginController::class, 'attemptOwner'])->name('login.owner.attempt');

    Route::get('/masuk/admin', [LoginController::class, 'showAdmin'])->name('login.admin');
    Route::post('/masuk/admin', [LoginController::class, 'attemptAdmin'])->name('login.admin.attempt');

    Route::get('/daftar/penyewa', [RegisterController::class, 'showRenter'])->name('register.renter');
    Route::post('/daftar/penyewa', [RegisterController::class, 'storeRenter'])->name('register.renter.store');

    Route::get('/daftar/pemilik', [RegisterController::class, 'showOwner'])->name('register.owner');
    Route::post('/daftar/pemilik', [RegisterController::class, 'storeOwner'])->name('register.owner.store');
});

Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');
