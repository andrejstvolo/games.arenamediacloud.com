<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('clip_downloads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('highlight_id')->constrained()->onDelete('cascade');
            $table->string('download_token')->unique();
            $table->string('format')->default('mp4'); // mp4, mov, webm
            $table->string('quality')->default('high'); // low, medium, high
            $table->string('status')->default('pending'); // pending, processing, ready, failed
            $table->string('file_path')->nullable();
            $table->integer('file_size')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('downloaded_at')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'highlight_id']);
            $table->index('status');
            $table->index('expires_at');
        });
    }

    public function down()
    {
        Schema::dropIfExists('clip_downloads');
    }
}; 