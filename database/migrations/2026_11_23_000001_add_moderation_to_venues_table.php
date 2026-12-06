<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [NAUFAL] Catatan tindakan admin pada lapangan (mis. diblokir karena laporan).
 * Dipisah dari migration venues milik Bagja supaya file Bagja tidak perlu diubah.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('venues', function (Blueprint $table) {
            $table->text('moderation_note')->nullable()->after('status');   // alasan blokir, dilihat pemilik
            $table->foreignId('moderated_by')->nullable()->after('moderation_note')
                  ->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->timestamp('moderated_at')->nullable()->after('moderated_by');
        });
    }

    public function down(): void
    {
        Schema::table('venues', function (Blueprint $table) {
            $table->dropConstrainedForeignId('moderated_by');
            $table->dropColumn(['moderation_note', 'moderated_at']);
        });
    }
};
