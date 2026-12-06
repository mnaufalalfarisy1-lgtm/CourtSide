<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [BAGJA] Pivot lapangan <-> fasilitas
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('venue_facility', function (Blueprint $table) {
            $table->foreignId('venue_id')->constrained('venues')
                  ->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('facility_id')->constrained('facilities')
                  ->cascadeOnUpdate()->cascadeOnDelete();
            $table->primary(['venue_id', 'facility_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('venue_facility');
    }
};
