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
        Schema::create('ad_space_targeting', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ad_space_id')->constrained()->onDelete('cascade');
            $table->json('audience_demographics')->nullable(); // Age, gender, location, etc.
            $table->json('audience_interests')->nullable(); // Interests, behaviors, etc.
            $table->json('device_targeting')->nullable(); // Device types, browsers, etc.
            $table->json('time_targeting')->nullable(); // Time slots, days, etc.
            $table->json('location_targeting')->nullable(); // Geographic targeting
            $table->json('behavioral_targeting')->nullable(); // User behaviors, engagement patterns
            $table->json('custom_criteria')->nullable(); // Custom targeting rules
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_updated_at')->nullable();
            $table->timestamps();

            // Indexes
            $table->index(['ad_space_id', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ad_space_targeting');
    }
}; 