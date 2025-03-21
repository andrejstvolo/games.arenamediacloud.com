<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('game_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_id')->constrained()->onDelete('cascade');
            $table->string('type'); // score, highlight, issue, timeout, period_change
            $table->string('description');
            $table->json('data')->nullable(); // Additional event-specific data
            $table->string('timestamp'); // Game clock time when event occurred
            $table->string('period')->nullable(); // Quarter, Half, etc.
            $table->boolean('is_highlight')->default(false);
            $table->string('clip_url')->nullable(); // URL to highlight clip if applicable
            $table->json('metadata')->nullable(); // Any additional metadata
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('game_events');
    }
}; 