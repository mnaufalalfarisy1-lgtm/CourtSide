<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [BERSAMA] Data master, dipakai Lapangan (Bagja) dan Komunitas (Arkan).
 * Commit di hari pertama supaya tidak ada yang menunggu.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sports', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50)->unique();   // Futsal, Basket, Badminton, ...
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sports');
    }
};
