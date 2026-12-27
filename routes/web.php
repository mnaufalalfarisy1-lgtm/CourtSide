<?php

use App\Http\Controllers\CommunityController;
use App\Http\Controllers\CommunityMemberController;
use App\Http\Controllers\ConnectionController;
use App\Http\Controllers\OpenPlayController;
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

Route::middleware(['auth', 'active', EnsureRole::class . ':renter'])->group(function () {
    Route::get('/open-plays', [OpenPlayController::class, 'index'])->name('open-plays.index');
    Route::get('/open-plays/create', [OpenPlayController::class, 'create'])->name('open-plays.create');
    Route::post('/open-plays', [OpenPlayController::class, 'store'])->name('open-plays.store');
    Route::patch('/open-plays/{id}/status', [OpenPlayController::class, 'toggleStatus'])->name('open-plays.status');
    Route::post('/open-plays/{id}/join', [OpenPlayController::class, 'join'])->name('open-plays.join');
    Route::delete('/open-plays/{id}/leave', [OpenPlayController::class, 'leave'])->name('open-plays.leave');
    Route::get('/open-plays/{id}', [OpenPlayController::class, 'show'])->name('open-plays.show');
    Route::get('/open-plays/{id}/edit', [OpenPlayController::class, 'edit'])->name('open-plays.edit');
    Route::put('/open-plays/{id}', [OpenPlayController::class, 'update'])->name('open-plays.update');
    Route::delete('/open-plays/{id}', [OpenPlayController::class, 'destroy'])->name('open-plays.destroy');

    Route::get('/connections', [ConnectionController::class, 'index'])->name('connections.index');
    Route::post('/connections', [ConnectionController::class, 'store'])->name('connections.store');
    Route::patch('/connections/{id}/accept', [ConnectionController::class, 'accept'])->name('connections.accept');
    Route::patch('/connections/{id}/catatan', [ConnectionController::class, 'updateNote'])->name('connections.note.update');
    Route::delete('/connections/{id}', [ConnectionController::class, 'destroy'])->name('connections.destroy');
});

// Login/daftar terpisah penyewa & pemilik (+ login admin), modul Booking (Baggas), modul Lapangan (Bagja), halaman Admin (Naufal)
require __DIR__ . '/auth.php';
require __DIR__ . '/baggas.php';
require __DIR__ . '/owner.php';
require __DIR__ . '/admin.php';
