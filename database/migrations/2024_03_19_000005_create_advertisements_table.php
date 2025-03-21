<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('advertisements', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type'); // banner, video, overlay
            $table->string('media_url');
            $table->string('click_url')->nullable();
            $table->json('dimensions')->nullable(); // width, height for banners/overlays
            $table->integer('duration')->nullable(); // duration in seconds for video ads
            $table->dateTime('start_date');
            $table->dateTime('end_date');
            $table->boolean('is_active')->default(true);
            $table->json('targeting')->nullable(); // league, team, location targeting
            $table->json('schedule')->nullable(); // specific times/days to show
            $table->integer('impressions')->default(0);
            $table->integer('clicks')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('advertisements');
    }
}; 