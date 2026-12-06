<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * [BAGJA] Modul Lapangan
 * Jadwal & slot digabung di sini: jam operasional + harga adalah kolom venues.
 * Slot kosong = jam operasional - bookings aktif - venue_blocks.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('venues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')
                  ->cascadeOnUpdate()->restrictOnDelete();   // users.role = owner
            $table->foreignId('sport_id')->constrained('sports')
                  ->cascadeOnUpdate()->restrictOnDelete();
            $table->string('name', 150);
            $table->string('slug', 170)->unique();
            $table->text('description')->nullable();
            $table->string('address');
            $table->string('city', 80);
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->decimal('price_per_hour', 12, 2);
            $table->time('open_time')->default('08:00:00');
            $table->time('close_time')->default('22:00:00');
            // active: tampil di katalog | inactive: disembunyikan pemilik | blocked: diblokir admin
            $table->enum('status', ['active', 'inactive', 'blocked'])->default('active');
            $table->timestamps();
            $table->softDeletes();

            $table->index('owner_id');
            $table->index(['status', 'sport_id', 'city', 'price_per_hour'], 'idx_venues_search');
        });

        if (DB::getDriverName() !== 'sqlite') { // CHECK via ALTER hanya untuk MySQL
            DB::statement('ALTER TABLE venues ADD CONSTRAINT chk_venues_hours CHECK (close_time > open_time)');
        }
        if (DB::getDriverName() !== 'sqlite') { // CHECK via ALTER hanya untuk MySQL
            DB::statement('ALTER TABLE venues ADD CONSTRAINT chk_venues_price CHECK (price_per_hour >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('venues');
    }
};
