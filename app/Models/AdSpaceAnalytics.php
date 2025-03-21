<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdSpaceAnalytics extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<string>
     */
    protected $fillable = [
        'ad_space_id',
        'date',
        'total_impressions',
        'total_clicks',
        'total_revenue',
        'average_ctr',
        'average_cpc',
        'total_placements',
        'successful_placements',
        'success_rate',
        'audience_metrics',
        'engagement_metrics',
        'performance_metrics'
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'date' => 'date',
        'total_impressions' => 'integer',
        'total_clicks' => 'integer',
        'total_revenue' => 'decimal:2',
        'average_ctr' => 'decimal:2',
        'average_cpc' => 'decimal:2',
        'total_placements' => 'integer',
        'successful_placements' => 'integer',
        'success_rate' => 'decimal:2',
        'audience_metrics' => 'array',
        'engagement_metrics' => 'array',
        'performance_metrics' => 'array'
    ];

    /**
     * Get the ad space that owns the analytics.
     */
    public function adSpace(): BelongsTo
    {
        return $this->belongsTo(AdSpace::class);
    }

    /**
     * Scope a query to only include analytics for a specific date range.
     */
    public function scopeDateRange($query, string $startDate, string $endDate)
    {
        return $query->whereBetween('date', [$startDate, $endDate]);
    }

    /**
     * Scope a query to only include analytics for a specific ad space.
     */
    public function scopeForAdSpace($query, int $adSpaceId)
    {
        return $query->where('ad_space_id', $adSpaceId);
    }

    /**
     * Calculate the success rate based on total and successful placements.
     */
    public function calculateSuccessRate(): float
    {
        if ($this->total_placements === 0) {
            return 0;
        }

        return round(($this->successful_placements / $this->total_placements) * 100, 2);
    }

    /**
     * Calculate the CTR (Click-Through Rate).
     */
    public function calculateCTR(): float
    {
        if ($this->total_impressions === 0) {
            return 0;
        }

        return round(($this->total_clicks / $this->total_impressions) * 100, 2);
    }

    /**
     * Calculate the CPC (Cost Per Click).
     */
    public function calculateCPC(): float
    {
        if ($this->total_clicks === 0) {
            return 0;
        }

        return round($this->total_revenue / $this->total_clicks, 2);
    }

    /**
     * Get the audience demographics data.
     */
    public function getAudienceDemographics(): array
    {
        return $this->audience_metrics['demographics'] ?? [];
    }

    /**
     * Get the audience interests data.
     */
    public function getAudienceInterests(): array
    {
        return $this->audience_metrics['interests'] ?? [];
    }

    /**
     * Get the engagement metrics.
     */
    public function getEngagementMetrics(): array
    {
        return $this->engagement_metrics ?? [];
    }

    /**
     * Get the performance metrics.
     */
    public function getPerformanceMetrics(): array
    {
        return $this->performance_metrics ?? [];
    }

    /**
     * Update the analytics with new data.
     */
    public function updateMetrics(array $metrics): void
    {
        $this->update([
            'total_impressions' => $metrics['total_impressions'] ?? $this->total_impressions,
            'total_clicks' => $metrics['total_clicks'] ?? $this->total_clicks,
            'total_revenue' => $metrics['total_revenue'] ?? $this->total_revenue,
            'average_ctr' => $metrics['average_ctr'] ?? $this->calculateCTR(),
            'average_cpc' => $metrics['average_cpc'] ?? $this->calculateCPC(),
            'total_placements' => $metrics['total_placements'] ?? $this->total_placements,
            'successful_placements' => $metrics['successful_placements'] ?? $this->successful_placements,
            'success_rate' => $metrics['success_rate'] ?? $this->calculateSuccessRate(),
            'audience_metrics' => $metrics['audience_metrics'] ?? $this->audience_metrics,
            'engagement_metrics' => $metrics['engagement_metrics'] ?? $this->engagement_metrics,
            'performance_metrics' => $metrics['performance_metrics'] ?? $this->performance_metrics
        ]);
    }
} 