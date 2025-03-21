<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('games', function (Blueprint $table) {
            $table->id();
            $table->foreignId('league_id')->constrained()->onDelete('cascade');
            $table->foreignId('home_team_id')->constrained('teams')->onDelete('cascade');
            $table->foreignId('away_team_id')->constrained('teams')->onDelete('cascade');
            $table->string('external_id')->nullable(); // For FIBA API integration
            $table->dateTime('start_time');
            $table->string('venue')->nullable();
            $table->string('status')->default('scheduled'); // scheduled, live, finished, cancelled
            $table->integer('home_score')->default(0);
            $table->integer('away_score')->default(0);
            $table->string('period')->nullable(); // Quarter, Half, etc.
            $table->string('stream_key')->nullable();
            $table->json('broadcast_urls')->nullable();
            $table->json('overlays')->nullable();
            $table->json('analytics')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('games');
    }
}; 