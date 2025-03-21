<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('ad_spaces', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type'); // pre-roll, mid-roll, post-roll, banner, overlay
            $table->text('description')->nullable();
            $table->json('specifications')->nullable();
            $table->decimal('base_price', 10, 2);
            $table->decimal('min_bid', 10, 2);
            $table->decimal('max_bid', 10, 2);
            $table->integer('duration')->nullable(); // in seconds for video ads
            $table->json('available_slots')->nullable();
            $table->boolean('is_active')->default(true);
            $table->json('targeting_options')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down()
    {
        Schema::dropIfExists('ad_spaces');
    }
}; 