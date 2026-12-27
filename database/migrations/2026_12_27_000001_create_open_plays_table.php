<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('open_plays', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('judul', 120);
            $table->text('deskripsi')->nullable();
            $table->string('lokasi', 150)->nullable();
            $table->dateTime('jam_main');
            $table->string('status')->default('open');
            $table->string('tipe_kuota')->default('bebas');
            $table->unsignedInteger('kuota_maksimal')->nullable();
            $table->json('peserta_ids')->nullable();
            $table->boolean('ditutup_manual')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('open_plays');
    }
};
