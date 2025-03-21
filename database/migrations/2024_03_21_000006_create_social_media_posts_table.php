<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('social_media_posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_id')->constrained()->onDelete('cascade');
            $table->foreignId('highlight_id')->nullable()->constrained()->onDelete('set null');
            $table->string('platform'); // facebook, twitter, instagram, youtube
            $table->string('post_id')->nullable(); // Platform-specific post ID
            $table->string('status'); // pending, processing, published, failed
            $table->text('content')->nullable();
            $table->json('media_urls')->nullable();
            $table->json('platform_metadata')->nullable();
            $table->timestamp('scheduled_for')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['game_id', 'platform']);
            $table->index('status');
            $table->index('scheduled_for');
        });
    }

    public function down()
    {
        Schema::dropIfExists('social_media_posts');
    }
}; 