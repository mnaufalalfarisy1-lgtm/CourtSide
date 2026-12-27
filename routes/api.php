<?php

use App\Http\Controllers\Api\Admin\DashboardController;
use App\Http\Controllers\Api\Admin\EventController;
use App\Http\Controllers\Api\Admin\FacilityController;
use App\Http\Controllers\Api\Admin\RoleController;
use App\Http\Controllers\Api\Admin\SportController;
use App\Http\Controllers\Api\Admin\UserController;
use App\Http\Controllers\Api\Admin\VenueController;
use App\Http\Controllers\Api\Admin\VoucherController;
use App\Http\Controllers\Api\AuthController;
use Illuminate\Support\Facades\Route;

// [NAUFAL] Semua route di sini otomatis berawalan /api

Route::middleware('throttle:10,1')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);
});

Route::middleware(['auth:sanctum', 'active'])->group(function () {
    Route::get('me', [AuthController::class, 'me']);
    Route::post('logout', [AuthController::class, 'logout']);

    // Khusus admin
    // ->name('api.admin.') penting: tanpa itu apiResource('venues') memakai nama venues.* dan
    // menimpa route katalog venues.index / venues.show milik modul Booking.
    Route::prefix('admin')->middleware('role:admin')->name('api.admin.')->group(function () {
        Route::get('dashboard', [DashboardController::class, 'index']);
        Route::get('roles', [RoleController::class, 'index']);

        Route::patch('users/{user}/verify', [UserController::class, 'verify']);
        Route::patch('users/{user}/status', [UserController::class, 'status']);
        Route::apiResource('users', UserController::class);

        // Data master olahraga & fasilitas
        Route::apiResource('sports', SportController::class);
        Route::apiResource('facilities', FacilityController::class);
        Route::apiResource('vouchers', VoucherController::class);
        Route::apiResource('events', EventController::class);

        // Kelola lapangan milik pemilik (moderasi)
        Route::patch('venues/{venue}/status', [VenueController::class, 'status']);
        Route::post('venues/{id}/restore', [VenueController::class, 'restore']);
        Route::apiResource('venues', VenueController::class)->except(['store']);
    });
});

Route::middleware(['auth:sanctum', 'active', 'role:owner'])->prefix('owner')->name('api.owner.')->group(function () {
    Route::get('venues/{venue}/availability', [\App\Http\Controllers\Api\Owner\OwnerApiController::class, 'availability']);
    Route::patch('bookings/{booking}/status', [\App\Http\Controllers\Api\Owner\OwnerApiController::class, 'updateStatus']);
    Route::get('reports/revenue', [\App\Http\Controllers\Api\Owner\OwnerApiController::class, 'revenue']);
});
