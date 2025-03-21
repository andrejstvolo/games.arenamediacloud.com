<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('highlights', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_id')->constrained()->cascadeOnDelete();
            $table->string('title')->nullable();
            $table->text('description')->nullable();
            $table->timestamp('start_time');
            $table->integer('duration');
            $table->string('clip_url')->nullable();
            $table->string('thumbnail_url')->nullable();
            $table->float('detection_confidence')->nullable();
            $table->string('event_type');
            $table->string('status');
            $table->json('processing_data')->nullable();
            $table->json('export_data')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['game_id', 'event_type']);
            $table->index(['game_id', 'status']);
            $table->index('start_time');
        });

        // Add highlight detection fields to games table
        Schema::table('games', function (Blueprint $table) {
            $table->string('highlight_detection_status')->nullable()->after('stream_status');
            $table->string('highlight_detection_id')->nullable()->after('highlight_detection_status');
            
            $table->index('highlight_detection_status');
            $table->index('highlight_detection_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('games', function (Blueprint $table) {
            $table->dropIndex(['highlight_detection_status']);
            $table->dropIndex(['highlight_detection_id']);
            
            $table->dropColumn([
                'highlight_detection_status',
                'highlight_detection_id'
            ]);
        });

        Schema::dropIfExists('highlights');
    }
}; 