<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AdSpace extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<string>
     */
    protected $fillable = [
        'name',
        'type',
        'description',
        'base_price',
        'min_bid',
        'max_bid',
        'duration',
        'specifications',
        'targeting_options',
        'is_active',
        'settings'
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'base_price' => 'decimal:2',
        'min_bid' => 'decimal:2',
        'max_bid' => 'decimal:2',
        'duration' => 'integer',
        'specifications' => 'array',
        'targeting_options' => 'array',
        'settings' => 'array',
        'is_active' => 'boolean'
    ];

    /**
     * Get the placements for this ad space.
     */
    public function placements(): HasMany
    {
        return $this->hasMany(AdPlacement::class);
    }

    /**
     * Get active placements for this ad space.
     */
    public function activePlacements(): HasMany
    {
        return $this->placements()->where('status', 'active');
    }

    /**
     * Get pending placements for this ad space.
     */
    public function pendingPlacements(): HasMany
    {
        return $this->placements()->where('status', 'pending');
    }

    /**
     * Get completed placements for this ad space.
     */
    public function completedPlacements(): HasMany
    {
        return $this->placements()->where('status', 'completed');
    }

    /**
     * Check if the ad space is available for a specific time slot.
     *
     * @param string $startTime
     * @param string $endTime
     * @return bool
     */
    public function isAvailable(string $startTime, string $endTime): bool
    {
        return !$this->activePlacements()
            ->where(function ($query) use ($startTime, $endTime) {
                $query->whereBetween('start_time', [$startTime, $endTime])
                    ->orWhereBetween('end_time', [$startTime, $endTime])
                    ->orWhere(function ($q) use ($startTime, $endTime) {
                        $q->where('start_time', '<=', $startTime)
                            ->where('end_time', '>=', $endTime);
                    });
            })
            ->exists();
    }

    /**
     * Get the current active placement for this ad space.
     *
     * @return AdPlacement|null
     */
    public function getCurrentPlacement(): ?AdPlacement
    {
        return $this->activePlacements()
            ->where('start_time', '<=', now())
            ->where('end_time', '>=', now())
            ->first();
    }

    /**
     * Get upcoming placements for this ad space.
     *
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getUpcomingPlacements()
    {
        return $this->placements()
            ->where('start_time', '>', now())
            ->orderBy('start_time')
            ->get();
    }

    /**
     * Get performance metrics for this ad space.
     *
     * @param string $startDate
     * @param string $endDate
     * @return array
     */
    public function getPerformanceMetrics(string $startDate, string $endDate): array
    {
        $placements = $this->completedPlacements()
            ->whereBetween('start_time', [$startDate, $endDate])
            ->get();

        $totalImpressions = $placements->sum('performance_metrics.impressions');
        $totalClicks = $placements->sum('performance_metrics.clicks');
        $totalRevenue = $placements->sum('bid_amount');

        return [
            'total_impressions' => $totalImpressions,
            'total_clicks' => $totalClicks,
            'total_revenue' => $totalRevenue,
            'average_ctr' => $totalImpressions > 0 ? ($totalClicks / $totalImpressions) * 100 : 0,
            'average_cpc' => $totalClicks > 0 ? $totalRevenue / $totalClicks : 0,
            'placement_count' => $placements->count(),
            'daily_metrics' => $this->getDailyMetrics($placements)
        ];
    }

    /**
     * Get daily metrics for the placements.
     *
     * @param \Illuminate\Database\Eloquent\Collection $placements
     * @return array
     */
    protected function getDailyMetrics($placements): array
    {
        $dailyMetrics = [];

        foreach ($placements as $placement) {
            $date = $placement->start_time->format('Y-m-d');
            
            if (!isset($dailyMetrics[$date])) {
                $dailyMetrics[$date] = [
                    'impressions' => 0,
                    'clicks' => 0,
                    'revenue' => 0
                ];
            }

            $dailyMetrics[$date]['impressions'] += $placement->performance_metrics['impressions'] ?? 0;
            $dailyMetrics[$date]['clicks'] += $placement->performance_metrics['clicks'] ?? 0;
            $dailyMetrics[$date]['revenue'] += $placement->bid_amount;
        }

        return $dailyMetrics;
    }
} 