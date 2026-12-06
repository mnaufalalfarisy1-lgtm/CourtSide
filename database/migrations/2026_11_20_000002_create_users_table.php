<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [NAUFAL] Modul Pengguna & Role
 *
 * PENTING: hapus migration bawaan Laravel
 * 0001_01_01_000000_create_users_table.php, karena file ini
 * menggantikannya (sudah termasuk password_reset_tokens & sessions).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('role_id')->constrained('roles')
                  ->cascadeOnUpdate()->restrictOnDelete();
            $table->string('name', 100);
            $table->string('email', 150)->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('phone', 20)->nullable();
            $table->string('avatar')->nullable();
            // pending: baru daftar (owner menunggu verifikasi admin)
            // active: boleh login | suspended: diblokir admin | inactive: dinonaktifkan
            $table->enum('status', ['pending', 'active', 'suspended', 'inactive'])
                  ->default('active');
            $table->timestamp('verified_at')->nullable();   // verifikasi akun pemilik oleh admin
            $table->foreignId('verified_by')->nullable()->constrained('users')
                  ->cascadeOnUpdate()->nullOnDelete();
            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['role_id', 'status']);
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
    }
};
