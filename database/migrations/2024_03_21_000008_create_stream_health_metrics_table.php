<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('stream_health_metrics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_id')->constrained()->onDelete('cascade');
            $table->string('stream_id');
            $table->string('server_id');
            $table->string('status'); // active, inactive, error
            $table->integer('viewer_count')->default(0);
            $table->integer('bitrate')->nullable();
            $table->integer('fps')->nullable();
            $table->integer('resolution_width')->nullable();
            $table->integer('resolution_height')->nullable();
            $table->float('cpu_usage')->nullable();
            $table->float('memory_usage')->nullable();
            $table->float('network_usage')->nullable();
            $table->integer('latency')->nullable();
            $table->integer('packet_loss')->nullable();
            $table->json('error_details')->nullable();
            $table->timestamp('last_updated_at');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['game_id', 'stream_id']);
            $table->index('server_id');
            $table->index('status');
            $table->index('last_updated_at');
        });
    }

    public function down()
    {
        Schema::dropIfExists('stream_health_metrics');
    }
}; 