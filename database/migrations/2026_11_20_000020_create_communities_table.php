<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [ARKAN] Modul Komunitas & Anggota
 * Hanya butuh tabel users dan sports, jadi bisa dikerjakan paling awal.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('communities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('leader_id')->constrained('users')
                  ->cascadeOnUpdate()->restrictOnDelete();   // ketua
            $table->foreignId('sport_id')->constrained('sports')
                  ->cascadeOnUpdate()->restrictOnDelete();
            $table->string('name', 120);
            $table->string('slug', 140)->unique();
            $table->text('description')->nullable();
            $table->string('area', 100);                      // kota / wilayah
            $table->enum('type', ['open', 'invite'])->default('open');   // terbuka | undangan
            $table->string('logo')->nullable();
            // active: normal | blocked: diblokir admin | disbanded: dibubarkan ketua
            $table->enum('status', ['active', 'blocked', 'disbanded'])->default('active');
            $table->timestamps();
            $table->softDeletes();

            $table->index('leader_id');
            $table->index(['status', 'sport_id', 'area'], 'idx_communities_search');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('communities');
    }
};
