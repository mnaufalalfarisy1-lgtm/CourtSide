<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * [BAGJA] Blokir jadwal oleh pemilik (maintenance, acara pribadi, libur)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('venue_blocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('venue_id')->constrained('venues')
                  ->cascadeOnUpdate()->cascadeOnDelete();
            $table->date('block_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->string('reason')->nullable();
            $table->timestamps();

            $table->index(['venue_id', 'block_date']);
        });

        if (DB::getDriverName() !== 'sqlite') { // CHECK via ALTER hanya untuk MySQL
            DB::statement('ALTER TABLE venue_blocks ADD CONSTRAINT chk_blocks_time CHECK (end_time > start_time)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('venue_blocks');
    }
};
