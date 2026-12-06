<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * [BAGGAS] Modul Booking
 * Bergantung pada: users (Naufal), venues (Bagja), communities (Arkan).
 * Selama tabel Bagja/Arkan belum ada di branch utama, kerjakan UI dengan
 * data tiruan dulu, lalu jalankan migrate setelah branch mereka ter-merge.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();             // contoh: CS-20261120-0001
            $table->foreignId('user_id')->constrained('users')            // penyewa
                  ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('venue_id')->constrained('venues')
                  ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('community_id')->nullable()->constrained('communities')
                  ->cascadeOnUpdate()->nullOnDelete();        // booking dibagikan ke komunitas
            $table->date('booking_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->decimal('price_per_hour', 12, 2);         // snapshot harga saat booking
            $table->decimal('total_price', 12, 2);
            $table->enum('payment_status', ['unpaid', 'paid', 'refunded'])->default('unpaid');
            $table->string('payment_method', 30)->nullable(); // simulasi: transfer / e-wallet / cash
            $table->timestamp('paid_at')->nullable();
            $table->enum('status', [
                'waiting_payment', 'waiting_confirmation',
                'confirmed', 'completed', 'cancelled',
            ])->default('waiting_payment');
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancel_reason')->nullable();      // alasan batal / tolak pemilik
            $table->string('notes')->nullable();
            $table->timestamps();

            // untuk cek bentrok slot & hitung slot tersedia
            $table->index(['venue_id', 'booking_date', 'status', 'start_time', 'end_time'], 'idx_bookings_slot');
            $table->index(['user_id', 'status']);
        });

        if (DB::getDriverName() !== 'sqlite') { // CHECK via ALTER hanya untuk MySQL
            DB::statement('ALTER TABLE bookings ADD CONSTRAINT chk_bookings_time CHECK (end_time > start_time)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
