<?php

use App\Http\Controllers\Owner\EquipmentController;
use App\Http\Controllers\Owner\ScheduleBlockController;
use App\Http\Controllers\Owner\VenueBlockController;
use App\Http\Controllers\Owner\VenueController;
use App\Http\Controllers\Owner\VenuePhotoController;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| [BAGJA] Modul Lapangan (khusus role owner)
|--------------------------------------------------------------------------
| /pemilik/lapangan            daftar (Read)      owner.venues.index
| /pemilik/lapangan/create     form tambah        owner.venues.create
| POST /pemilik/lapangan       simpan (Create)    owner.venues.store
| /pemilik/lapangan/{venue}    detail (Read)      owner.venues.show
| /pemilik/lapangan/{venue}/edit  form ubah       owner.venues.edit
| PUT  /pemilik/lapangan/{venue}  simpan (Update) owner.venues.update
| DELETE /pemilik/lapangan/{venue} hapus (Delete) owner.venues.destroy
| (Pesanan masuk ada di routes/baggas.php: owner.bookings.*)
*/
Route::middleware(['auth', 'active', EnsureRole::class . ':owner'])
    ->prefix('pemilik')
    ->name('owner.')
    ->group(function () {
        Route::resource('lapangan', VenueController::class)
            ->parameters(['lapangan' => 'venue'])
            ->names('venues');

        // CRUD Blokir Jadwal & Perlengkapan Sewa
        Route::resource('blokir', ScheduleBlockController::class)
            ->parameters(['blokir' => 'block'])->names('blocks')->except('show');
        Route::resource('perlengkapan', EquipmentController::class)
            ->parameters(['perlengkapan' => 'equipment'])->names('equipment')->except('show');

        Route::patch('lapangan/{venue}/status', [VenueController::class, 'toggle'])->name('venues.toggle');

        Route::post('lapangan/{venue}/blokir', [VenueBlockController::class, 'store'])->name('venues.blocks.store');
        Route::delete('lapangan/{venue}/blokir/{block}', [VenueBlockController::class, 'destroy'])->name('venues.blocks.destroy');

        Route::patch('lapangan/{venue}/foto/{photo}/sampul', [VenuePhotoController::class, 'cover'])->name('venues.photos.cover');
        Route::delete('lapangan/{venue}/foto/{photo}', [VenuePhotoController::class, 'destroy'])->name('venues.photos.destroy');
    });
