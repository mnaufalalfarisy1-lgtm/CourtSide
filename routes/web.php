<?php

use App\Http\Controllers\CommunityController;
use App\Http\Controllers\CommunityMemberController;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Route;

// Beranda: admin ke dashboard admin, pemilik ke dashboard lapangan, selain itu ke katalog.
Route::get('/', function () {
    $user = auth()->user();

    return match (true) {
        (bool) $user?->hasRole('admin') => redirect()->route('admin.dashboard'),
        (bool) $user?->hasRole('owner') => redirect()->route('owner.venues.index'),
        default                         => redirect()->route('venues.index'),
    };
});

// [ARKAN] Komunitas: khusus penyewa yang sudah login.
Route::middleware(['auth', 'active', EnsureRole::class . ':renter'])->group(function () {
    Route::resource('communities', CommunityController::class);
    Route::patch('communities/{community}/schedule', [CommunityController::class, 'updateSchedule'])
        ->name('communities.schedule.update');

    Route::prefix('communities/{community}')->name('communities.members.')->group(function () {
        Route::post('/join', [CommunityMemberController::class, 'requestJoin'])->name('join');
        Route::post('/invite', [CommunityMemberController::class, 'invite'])->name('invite');
        Route::patch('/respond-invite', [CommunityMemberController::class, 'respondInvite'])->name('respond-invite');
        Route::patch('/requests/{member}', [CommunityMemberController::class, 'respondRequest'])->name('respond-request');
        Route::patch('/members/{member}/role', [CommunityMemberController::class, 'updateRole'])->name('role');
        Route::delete('/leave', [CommunityMemberController::class, 'leave'])->name('leave');
        Route::delete('/members/{member}', [CommunityMemberController::class, 'kick'])->name('kick');
    });
});

// Login/daftar terpisah penyewa & pemilik (+ login admin), modul Booking (Baggas), modul Lapangan (Bagja), halaman Admin (Naufal)
require __DIR__ . '/auth.php';
require __DIR__ . '/baggas.php';
require __DIR__ . '/owner.php';
require __DIR__ . '/admin.php';
