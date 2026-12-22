<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150);
            $table->foreignId('sport_id')->constrained('sports');
            $table->foreignId('venue_id')->nullable()->constrained('venues')->nullOnDelete();
            $table->date('event_date');
            $table->unsignedInteger('registration_fee')->default(0);
            $table->unsignedInteger('max_participants');
            $table->string('status', 20)->default('draft'); // draft, open, atau closed
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
