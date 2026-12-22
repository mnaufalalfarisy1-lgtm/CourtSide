<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| [NAUFAL] Halaman admin (khusus role admin)
|--------------------------------------------------------------------------
| Halaman hanyalah kerangka Blade; datanya diambil lewat /api/admin/* (routes/api.php).
*/
Route::middleware(['auth', 'active', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::view('/dashboard', 'admin.dashboard')->name('dashboard');
        Route::view('/users', 'admin.users')->name('users');
        Route::view('/venues', 'admin.venues')->name('venues');
        Route::view('/master', 'admin.master')->name('master');
        Route::view('/vouchers', 'admin.vouchers')->name('vouchers');
        Route::view('/events', 'admin.events')->name('events');
    });
