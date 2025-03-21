<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdSpaceRecommendation extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<string>
     */
    protected $fillable = [
        'ad_space_id',
        'recommendation_type',
        'target_metrics',
        'historical_performance',
        'audience_match',
        'competition_analysis',
        'recommendation_score',
        'recommendation_reason',
        'suggested_optimizations',
        'last_updated_at'
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'target_metrics' => 'array',
        'historical_performance' => 'array',
        'audience_match' => 'array',
        'competition_analysis' => 'array',
        'recommendation_score' => 'decimal:2',
        'suggested_optimizations' => 'array',
        'last_updated_at' => 'datetime'
    ];

    /**
     * Get the ad space that owns the recommendation.
     */
    public function adSpace(): BelongsTo
    {
        return $this->belongsTo(AdSpace::class);
    }

    /**
     * Scope a query to only include recommendations of a specific type.
     */
    public function scopeOfType($query, string $type)
    {
        return $query->where('recommendation_type', $type);
    }

    /**
     * Scope a query to only include recommendations above a minimum score.
     */
    public function scopeMinScore($query, float $score)
    {
        return $query->where('recommendation_score', '>=', $score);
    }

    /**
     * Scope a query to only include recently updated recommendations.
     */
    public function scopeRecentlyUpdated($query, int $days = 7)
    {
        return $query->where('last_updated_at', '>=', now()->subDays($days));
    }

    /**
     * Get the target metrics for the recommendation.
     */
    public function getTargetMetrics(): array
    {
        return $this->target_metrics ?? [];
    }

    /**
     * Get the historical performance data.
     */
    public function getHistoricalPerformance(): array
    {
        return $this->historical_performance ?? [];
    }

    /**
     * Get the audience matching data.
     */
    public function getAudienceMatch(): array
    {
        return $this->audience_match ?? [];
    }

    /**
     * Get the competition analysis data.
     */
    public function getCompetitionAnalysis(): array
    {
        return $this->competition_analysis ?? [];
    }

    /**
     * Get the suggested optimizations.
     */
    public function getSuggestedOptimizations(): array
    {
        return $this->suggested_optimizations ?? [];
    }

    /**
     * Update the recommendation with new data.
     */
    public function updateRecommendation(array $data): void
    {
        $this->update(array_merge($data, [
            'last_updated_at' => now()
        ]));
    }

    /**
     * Calculate the overall recommendation score.
     */
    public function calculateScore(): float
    {
        $score = 0;
        $weights = [
            'performance' => 0.4,
            'audience' => 0.3,
            'competition' => 0.3
        ];

        // Performance score
        if (isset($this->historical_performance['score'])) {
            $score += $this->historical_performance['score'] * $weights['performance'];
        }

        // Audience match score
        if (isset($this->audience_match['score'])) {
            $score += $this->audience_match['score'] * $weights['audience'];
        }

        // Competition score
        if (isset($this->competition_analysis['score'])) {
            $score += $this->competition_analysis['score'] * $weights['competition'];
        }

        return round($score, 2);
    }
} 