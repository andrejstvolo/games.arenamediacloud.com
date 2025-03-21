<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AdvancedAnalytics extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'game_id',
        'league_id',
        'metric_type',
        'metric_data',
        'period_start',
        'period_end'
    ];

    protected $casts = [
        'metric_data' => 'array',
        'period_start' => 'datetime',
        'period_end' => 'datetime'
    ];

    // Relationships
    public function game()
    {
        return $this->belongsTo(Game::class);
    }

    public function league()
    {
        return $this->belongsTo(League::class);
    }

    // Query Scopes
    public function scopeForGame($query, $gameId)
    {
        return $query->where('game_id', $gameId);
    }

    public function scopeForLeague($query, $leagueId)
    {
        return $query->where('league_id', $leagueId);
    }

    public function scopeMetricType($query, $type)
    {
        return $query->where('metric_type', $type);
    }

    public function scopePeriod($query, $start, $end)
    {
        return $query->whereBetween('period_start', [$start, $end])
                    ->whereBetween('period_end', [$start, $end]);
    }

    // Helper Methods
    public function getMetricValue($key)
    {
        return $this->metric_data[$key] ?? null;
    }

    public function getMetricData()
    {
        return $this->metric_data;
    }

    public function getPeriodDuration()
    {
        return $this->period_end->diffInSeconds($this->period_start);
    }

    public function getMetricSummary()
    {
        $data = $this->metric_data;
        
        return [
            'type' => $this->metric_type,
            'period' => [
                'start' => $this->period_start,
                'end' => $this->period_end,
                'duration' => $this->getPeriodDuration()
            ],
            'summary' => [
                'total' => array_sum($data),
                'average' => array_sum($data) / count($data),
                'min' => min($data),
                'max' => max($data)
            ]
        ];
    }

    // Static Methods
    public static function getMetricTypes()
    {
        return [
            'viewer_engagement' => 'Viewer Engagement',
            'revenue' => 'Revenue',
            'performance' => 'Performance',
            'social_media' => 'Social Media',
            'advertising' => 'Advertising',
            'technical' => 'Technical'
        ];
    }

    public static function calculateTrend($current, $previous)
    {
        if ($previous == 0) {
            return $current > 0 ? 100 : 0;
        }
        return (($current - $previous) / $previous) * 100;
    }

    public static function generateReport($gameId, $startDate, $endDate)
    {
        $metrics = self::forGame($gameId)
            ->period($startDate, $endDate)
            ->get();

        $report = [
            'period' => [
                'start' => $startDate,
                'end' => $endDate
            ],
            'metrics' => [],
            'trends' => [],
            'summary' => []
        ];

        foreach ($metrics as $metric) {
            $report['metrics'][$metric->metric_type] = $metric->getMetricData();
            $report['summary'][$metric->metric_type] = $metric->getMetricSummary();
        }

        // Calculate trends
        foreach ($report['metrics'] as $type => $data) {
            $current = end($data);
            $previous = prev($data);
            $report['trends'][$type] = self::calculateTrend($current, $previous);
        }

        return $report;
    }
} 