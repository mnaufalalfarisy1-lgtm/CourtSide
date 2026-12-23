<?php

use App\Http\Controllers\Owner\IncomingBookingController;
use App\Http\Controllers\Renter\BookingController;
use App\Http\Controllers\Renter\ReviewController;
use App\Http\Controllers\Renter\VenueCatalogController;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| [BAGGAS] Cari lapangan & Booking
|--------------------------------------------------------------------------
*/

// Publik: katalog & detail lapangan
Route::get('/lapangan', [VenueCatalogController::class, 'index'])->name('venues.index');
Route::get('/lapangan/{venue:slug}', [VenueCatalogController::class, 'show'])->name('venues.show');

// Penyewa
Route::middleware(['auth', 'active', EnsureRole::class . ':renter'])->group(function () {
    Route::get('/booking', [BookingController::class, 'index'])->name('bookings.index');
    Route::post('/lapangan/{venue:slug}/booking', [BookingController::class, 'store'])->name('bookings.store');
    Route::get('/booking/{booking}', [BookingController::class, 'show'])->name('bookings.show');
    Route::get('/booking/{booking}/ubah-jadwal', [BookingController::class, 'edit'])->name('bookings.edit');
    Route::put('/booking/{booking}', [BookingController::class, 'update'])->name('bookings.update');
    Route::post('/booking/{booking}/bayar', [BookingController::class, 'pay'])->name('bookings.pay');
    Route::put('/booking/{booking}/bayar', [BookingController::class, 'changeMethod'])->name('bookings.pay.update');
    Route::delete('/booking/{booking}/bayar', [BookingController::class, 'cancelPayment'])->name('bookings.pay.cancel');
    Route::delete('/booking/{booking}', [BookingController::class, 'destroy'])->name('bookings.destroy');
    Route::post('/booking/{booking}/ulasan', [ReviewController::class, 'store'])->name('reviews.store');
    Route::put('/booking/{booking}/ulasan', [ReviewController::class, 'update'])->name('reviews.update');
    Route::delete('/booking/{booking}/ulasan', [ReviewController::class, 'destroy'])->name('reviews.destroy');
});

// Pemilik lapangan: pesanan masuk (kontrak Baggas <-> Bagja)
Route::middleware(['auth', 'active', EnsureRole::class . ':owner'])->prefix('pemilik')->group(function () {
    Route::get('/pesanan', [IncomingBookingController::class, 'index'])->name('owner.bookings.index');
    Route::post('/pesanan/{booking}/konfirmasi', [IncomingBookingController::class, 'confirm'])->name('owner.bookings.confirm');
    Route::post('/pesanan/{booking}/tolak', [IncomingBookingController::class, 'reject'])->name('owner.bookings.reject');
});
