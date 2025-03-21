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
        Schema::create('ad_space_recommendations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ad_space_id')->constrained()->onDelete('cascade');
            $table->string('recommendation_type'); // e.g., 'performance', 'audience', 'engagement'
            $table->json('target_metrics')->nullable(); // Target metrics for the recommendation
            $table->json('historical_performance')->nullable(); // Historical performance data
            $table->json('audience_match')->nullable(); // Audience matching data
            $table->json('competition_analysis')->nullable(); // Competition analysis data
            $table->decimal('recommendation_score', 5, 2)->default(0); // Overall recommendation score
            $table->text('recommendation_reason')->nullable(); // Explanation for the recommendation
            $table->json('suggested_optimizations')->nullable(); // Suggested optimizations
            $table->timestamp('last_updated_at')->nullable();
            $table->timestamps();

            // Indexes
            $table->index(['ad_space_id', 'recommendation_type']);
            $table->index('recommendation_score');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ad_space_recommendations');
    }
}; 