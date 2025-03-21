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
        Schema::create('ad_space_analytics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ad_space_id')->constrained()->onDelete('cascade');
            $table->date('date');
            $table->integer('total_impressions')->default(0);
            $table->integer('total_clicks')->default(0);
            $table->decimal('total_revenue', 10, 2)->default(0);
            $table->decimal('average_ctr', 5, 2)->default(0);
            $table->decimal('average_cpc', 10, 2)->default(0);
            $table->integer('total_placements')->default(0);
            $table->integer('successful_placements')->default(0);
            $table->decimal('success_rate', 5, 2)->default(0);
            $table->json('audience_metrics')->nullable();
            $table->json('engagement_metrics')->nullable();
            $table->json('performance_metrics')->nullable();
            $table->timestamps();

            // Indexes
            $table->index(['ad_space_id', 'date']);
            $table->unique(['ad_space_id', 'date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ad_space_analytics');
    }
}; 