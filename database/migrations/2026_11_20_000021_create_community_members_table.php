<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [ARKAN] Anggota komunitas + alur gabung/undangan dalam satu tabel
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('community_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('community_id')->constrained('communities')
                  ->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')
                  ->cascadeOnUpdate()->cascadeOnDelete();
            $table->enum('role', ['leader', 'admin', 'member'])->default('member');
            // requested: user minta gabung | invited: diundang ketua
            // active: anggota | rejected: ditolak | left: keluar/dikeluarkan
            $table->enum('status', ['requested', 'invited', 'active', 'rejected', 'left'])
                  ->default('requested');
            $table->foreignId('invited_by')->nullable()->constrained('users')
                  ->cascadeOnUpdate()->nullOnDelete();
            $table->timestamp('joined_at')->nullable();
            $table->timestamps();

            $table->unique(['community_id', 'user_id']);
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('community_members');
    }
};
