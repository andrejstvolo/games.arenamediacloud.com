<?php

namespace App\Services;

use App\Models\AdSpace;
use App\Models\AdSpaceAnalytics;
use App\Models\AdPlacement;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AdSpaceAnalyticsService
{
    /**
     * Generate analytics for a specific ad space and date range.
     */
    public function generateAnalytics(AdSpace $adSpace, string $startDate, string $endDate): array
    {
        try {
            $placements = $adSpace->placements()
                ->whereBetween('start_time', [$startDate, $endDate])
                ->get();

            $metrics = $this->calculateMetrics($placements);
            $audienceMetrics = $this->calculateAudienceMetrics($placements);
            $engagementMetrics = $this->calculateEngagementMetrics($placements);
            $performanceMetrics = $this->calculatePerformanceMetrics($placements);

            // Store daily analytics
            $this->storeDailyAnalytics($adSpace, $startDate, $endDate, $metrics, $audienceMetrics, $engagementMetrics, $performanceMetrics);

            return [
                'summary' => $metrics,
                'audience' => $audienceMetrics,
                'engagement' => $engagementMetrics,
                'performance' => $performanceMetrics,
                'daily_breakdown' => $this->getDailyBreakdown($adSpace, $startDate, $endDate)
            ];
        } catch (\Exception $e) {
            Log::error('Error generating analytics: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Calculate basic metrics from placements.
     */
    protected function calculateMetrics($placements): array
    {
        $totalImpressions = $placements->sum('performance_metrics.impressions');
        $totalClicks = $placements->sum('performance_metrics.clicks');
        $totalRevenue = $placements->sum('bid_amount');
        $totalPlacements = $placements->count();
        $successfulPlacements = $placements->where('status', 'completed')->count();

        return [
            'total_impressions' => $totalImpressions,
            'total_clicks' => $totalClicks,
            'total_revenue' => $totalRevenue,
            'average_ctr' => $totalImpressions > 0 ? round(($totalClicks / $totalImpressions) * 100, 2) : 0,
            'average_cpc' => $totalClicks > 0 ? round($totalRevenue / $totalClicks, 2) : 0,
            'total_placements' => $totalPlacements,
            'successful_placements' => $successfulPlacements,
            'success_rate' => $totalPlacements > 0 ? round(($successfulPlacements / $totalPlacements) * 100, 2) : 0
        ];
    }

    /**
     * Calculate audience metrics from placements.
     */
    protected function calculateAudienceMetrics($placements): array
    {
        $demographics = [];
        $interests = [];

        foreach ($placements as $placement) {
            if (isset($placement->performance_metrics['audience'])) {
                $audience = $placement->performance_metrics['audience'];
                
                // Aggregate demographics
                if (isset($audience['demographics'])) {
                    foreach ($audience['demographics'] as $key => $value) {
                        if (!isset($demographics[$key])) {
                            $demographics[$key] = [];
                        }
                        if (!isset($demographics[$key][$value])) {
                            $demographics[$key][$value] = 0;
                        }
                        $demographics[$key][$value]++;
                    }
                }

                // Aggregate interests
                if (isset($audience['interests'])) {
                    foreach ($audience['interests'] as $interest) {
                        if (!isset($interests[$interest])) {
                            $interests[$interest] = 0;
                        }
                        $interests[$interest]++;
                    }
                }
            }
        }

        return [
            'demographics' => $demographics,
            'interests' => $interests
        ];
    }

    /**
     * Calculate engagement metrics from placements.
     */
    protected function calculateEngagementMetrics($placements): array
    {
        $metrics = [
            'average_time_spent' => 0,
            'bounce_rate' => 0,
            'conversion_rate' => 0,
            'interaction_rate' => 0
        ];

        $totalTimeSpent = 0;
        $totalBounces = 0;
        $totalConversions = 0;
        $totalInteractions = 0;
        $totalImpressions = 0;

        foreach ($placements as $placement) {
            if (isset($placement->performance_metrics['engagement'])) {
                $engagement = $placement->performance_metrics['engagement'];
                $impressions = $placement->performance_metrics['impressions'] ?? 0;

                $totalTimeSpent += $engagement['time_spent'] ?? 0;
                $totalBounces += $engagement['bounces'] ?? 0;
                $totalConversions += $engagement['conversions'] ?? 0;
                $totalInteractions += $engagement['interactions'] ?? 0;
                $totalImpressions += $impressions;
            }
        }

        if ($totalImpressions > 0) {
            $metrics['average_time_spent'] = round($totalTimeSpent / $totalImpressions, 2);
            $metrics['bounce_rate'] = round(($totalBounces / $totalImpressions) * 100, 2);
            $metrics['conversion_rate'] = round(($totalConversions / $totalImpressions) * 100, 2);
            $metrics['interaction_rate'] = round(($totalInteractions / $totalImpressions) * 100, 2);
        }

        return $metrics;
    }

    /**
     * Calculate performance metrics from placements.
     */
    protected function calculatePerformanceMetrics($placements): array
    {
        $metrics = [
            'load_time' => 0,
            'viewability' => 0,
            'completion_rate' => 0,
            'error_rate' => 0
        ];

        $totalLoadTime = 0;
        $totalViewableImpressions = 0;
        $totalCompletedViews = 0;
        $totalErrors = 0;
        $totalImpressions = 0;

        foreach ($placements as $placement) {
            if (isset($placement->performance_metrics['performance'])) {
                $performance = $placement->performance_metrics['performance'];
                $impressions = $placement->performance_metrics['impressions'] ?? 0;

                $totalLoadTime += $performance['load_time'] ?? 0;
                $totalViewableImpressions += $performance['viewable_impressions'] ?? 0;
                $totalCompletedViews += $performance['completed_views'] ?? 0;
                $totalErrors += $performance['errors'] ?? 0;
                $totalImpressions += $impressions;
            }
        }

        if ($totalImpressions > 0) {
            $metrics['load_time'] = round($totalLoadTime / $totalImpressions, 2);
            $metrics['viewability'] = round(($totalViewableImpressions / $totalImpressions) * 100, 2);
            $metrics['completion_rate'] = round(($totalCompletedViews / $totalImpressions) * 100, 2);
            $metrics['error_rate'] = round(($totalErrors / $totalImpressions) * 100, 2);
        }

        return $metrics;
    }

    /**
     * Store daily analytics data.
     */
    protected function storeDailyAnalytics(
        AdSpace $adSpace,
        string $startDate,
        string $endDate,
        array $metrics,
        array $audienceMetrics,
        array $engagementMetrics,
        array $performanceMetrics
    ): void {
        $start = Carbon::parse($startDate);
        $end = Carbon::parse($endDate);

        for ($date = $start; $date <= $end; $date->addDay()) {
            $dailyPlacements = $adSpace->placements()
                ->whereDate('start_time', $date)
                ->get();

            $dailyMetrics = $this->calculateMetrics($dailyPlacements);
            $dailyAudienceMetrics = $this->calculateAudienceMetrics($dailyPlacements);
            $dailyEngagementMetrics = $this->calculateEngagementMetrics($dailyPlacements);
            $dailyPerformanceMetrics = $this->calculatePerformanceMetrics($dailyPlacements);

            AdSpaceAnalytics::updateOrCreate(
                [
                    'ad_space_id' => $adSpace->id,
                    'date' => $date->format('Y-m-d')
                ],
                array_merge(
                    $dailyMetrics,
                    [
                        'audience_metrics' => $dailyAudienceMetrics,
                        'engagement_metrics' => $dailyEngagementMetrics,
                        'performance_metrics' => $dailyPerformanceMetrics
                    ]
                )
            );
        }
    }

    /**
     * Get daily breakdown of analytics.
     */
    protected function getDailyBreakdown(AdSpace $adSpace, string $startDate, string $endDate): array
    {
        return AdSpaceAnalytics::where('ad_space_id', $adSpace->id)
            ->whereBetween('date', [$startDate, $endDate])
            ->orderBy('date')
            ->get()
            ->map(function ($analytics) {
                return [
                    'date' => $analytics->date->format('Y-m-d'),
                    'metrics' => [
                        'impressions' => $analytics->total_impressions,
                        'clicks' => $analytics->total_clicks,
                        'revenue' => $analytics->total_revenue,
                        'ctr' => $analytics->average_ctr,
                        'cpc' => $analytics->average_cpc,
                        'placements' => $analytics->total_placements,
                        'success_rate' => $analytics->success_rate
                    ],
                    'audience' => $analytics->audience_metrics,
                    'engagement' => $analytics->engagement_metrics,
                    'performance' => $analytics->performance_metrics
                ];
            })
            ->toArray();
    }

    /**
     * Generate a custom report based on specified metrics and date range.
     */
    public function generateCustomReport(AdSpace $adSpace, array $metrics, string $startDate, string $endDate): array
    {
        $analytics = $this->generateAnalytics($adSpace, $startDate, $endDate);
        $report = [];

        foreach ($metrics as $metric) {
            switch ($metric) {
                case 'impressions':
                    $report['impressions'] = $analytics['summary']['total_impressions'];
                    break;
                case 'clicks':
                    $report['clicks'] = $analytics['summary']['total_clicks'];
                    break;
                case 'revenue':
                    $report['revenue'] = $analytics['summary']['total_revenue'];
                    break;
                case 'ctr':
                    $report['ctr'] = $analytics['summary']['average_ctr'];
                    break;
                case 'cpc':
                    $report['cpc'] = $analytics['summary']['average_cpc'];
                    break;
                case 'placements':
                    $report['placements'] = [
                        'total' => $analytics['summary']['total_placements'],
                        'successful' => $analytics['summary']['successful_placements'],
                        'success_rate' => $analytics['summary']['success_rate']
                    ];
                    break;
                case 'audience':
                    $report['audience'] = $analytics['audience'];
                    break;
                case 'engagement':
                    $report['engagement'] = $analytics['engagement'];
                    break;
                case 'performance':
                    $report['performance'] = $analytics['performance'];
                    break;
            }
        }

        return $report;
    }
} 