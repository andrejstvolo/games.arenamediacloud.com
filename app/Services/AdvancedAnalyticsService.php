<?php

namespace App\Services;

use App\Models\AdvancedAnalytics;
use App\Models\Game;
use App\Models\League;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AdvancedAnalyticsService
{
    protected $cacheTtl = 3600; // 1 hour

    public function processGameAnalytics(Game $game)
    {
        $periodStart = $game->start_time;
        $periodEnd = $game->end_time ?? now();

        // Process viewer engagement metrics
        $this->processViewerEngagement($game, $periodStart, $periodEnd);

        // Process revenue metrics
        $this->processRevenueMetrics($game, $periodStart, $periodEnd);

        // Process performance metrics
        $this->processPerformanceMetrics($game, $periodStart, $periodEnd);

        // Process social media metrics
        $this->processSocialMediaMetrics($game, $periodStart, $periodEnd);

        // Process advertising metrics
        $this->processAdvertisingMetrics($game, $periodStart, $periodEnd);

        // Process technical metrics
        $this->processTechnicalMetrics($game, $periodStart, $periodEnd);
    }

    protected function processViewerEngagement(Game $game, $start, $end)
    {
        $metrics = [
            'total_viewers' => $game->viewer_count,
            'peak_viewers' => $game->peak_viewer_count,
            'average_watch_time' => $game->average_watch_time,
            'engagement_rate' => $game->engagement_rate,
            'chat_messages' => $game->chat_messages_count,
            'reactions' => $game->reactions_count,
            'shares' => $game->shares_count
        ];

        $this->storeMetrics($game, 'viewer_engagement', $metrics, $start, $end);
    }

    protected function processRevenueMetrics(Game $game, $start, $end)
    {
        $metrics = [
            'total_revenue' => $game->total_revenue,
            'subscription_revenue' => $game->subscription_revenue,
            'ad_revenue' => $game->ad_revenue,
            'ppv_revenue' => $game->ppv_revenue,
            'average_revenue_per_user' => $game->average_revenue_per_user
        ];

        $this->storeMetrics($game, 'revenue', $metrics, $start, $end);
    }

    protected function processPerformanceMetrics(Game $game, $start, $end)
    {
        $metrics = [
            'stream_quality_score' => $game->stream_quality_score,
            'buffer_rate' => $game->buffer_rate,
            'startup_time' => $game->startup_time,
            'bitrate_switches' => $game->bitrate_switches_count,
            'error_rate' => $game->error_rate
        ];

        $this->storeMetrics($game, 'performance', $metrics, $start, $end);
    }

    protected function processSocialMediaMetrics(Game $game, $start, $end)
    {
        $metrics = [
            'social_shares' => $game->social_shares_count,
            'social_mentions' => $game->social_mentions_count,
            'social_engagement' => $game->social_engagement_rate,
            'hashtag_performance' => $game->hashtag_performance,
            'platform_breakdown' => $game->platform_breakdown
        ];

        $this->storeMetrics($game, 'social_media', $metrics, $start, $end);
    }

    protected function processAdvertisingMetrics(Game $game, $start, $end)
    {
        $metrics = [
            'ad_impressions' => $game->ad_impressions_count,
            'ad_clicks' => $game->ad_clicks_count,
            'ad_revenue' => $game->ad_revenue,
            'ad_completion_rate' => $game->ad_completion_rate,
            'ad_engagement_rate' => $game->ad_engagement_rate
        ];

        $this->storeMetrics($game, 'advertising', $metrics, $start, $end);
    }

    protected function processTechnicalMetrics(Game $game, $start, $end)
    {
        $metrics = [
            'server_load' => $game->server_load,
            'bandwidth_usage' => $game->bandwidth_usage,
            'error_count' => $game->error_count,
            'recovery_time' => $game->recovery_time,
            'system_health_score' => $game->system_health_score
        ];

        $this->storeMetrics($game, 'technical', $metrics, $start, $end);
    }

    protected function storeMetrics(Game $game, $type, $metrics, $start, $end)
    {
        AdvancedAnalytics::updateOrCreate(
            [
                'game_id' => $game->id,
                'league_id' => $game->league_id,
                'metric_type' => $type,
                'period_start' => $start,
                'period_end' => $end
            ],
            [
                'metric_data' => $metrics
            ]
        );
    }

    public function getGameAnalytics(Game $game, $startDate = null, $endDate = null)
    {
        $cacheKey = "game_analytics_{$game->id}_{$startDate}_{$endDate}";

        return Cache::remember($cacheKey, $this->cacheTtl, function () use ($game, $startDate, $endDate) {
            $startDate = $startDate ?? $game->start_time;
            $endDate = $endDate ?? $game->end_time ?? now();

            return AdvancedAnalytics::generateReport($game->id, $startDate, $endDate);
        });
    }

    public function getLeagueAnalytics(League $league, $startDate = null, $endDate = null)
    {
        $cacheKey = "league_analytics_{$league->id}_{$startDate}_{$endDate}";

        return Cache::remember($cacheKey, $this->cacheTtl, function () use ($league, $startDate, $endDate) {
            $startDate = $startDate ?? now()->subDays(30);
            $endDate = $endDate ?? now();

            $metrics = AdvancedAnalytics::forLeague($league->id)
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
                $report['metrics'][$metric->metric_type][] = $metric->getMetricData();
                $report['summary'][$metric->metric_type] = $this->aggregateMetrics($metrics->where('metric_type', $metric->metric_type));
            }

            // Calculate trends
            foreach ($report['metrics'] as $type => $data) {
                $current = $this->calculateCurrentValue($data);
                $previous = $this->calculatePreviousValue($data);
                $report['trends'][$type] = AdvancedAnalytics::calculateTrend($current, $previous);
            }

            return $report;
        });
    }

    protected function aggregateMetrics($metrics)
    {
        $aggregated = [
            'total' => 0,
            'average' => 0,
            'min' => PHP_FLOAT_MAX,
            'max' => PHP_FLOAT_MIN,
            'count' => $metrics->count()
        ];

        foreach ($metrics as $metric) {
            $data = $metric->getMetricData();
            $values = array_values($data);
            
            $aggregated['total'] += array_sum($values);
            $aggregated['min'] = min($aggregated['min'], min($values));
            $aggregated['max'] = max($aggregated['max'], max($values));
        }

        $aggregated['average'] = $aggregated['total'] / $aggregated['count'];

        return $aggregated;
    }

    protected function calculateCurrentValue($data)
    {
        if (empty($data)) {
            return 0;
        }

        $latest = end($data);
        return array_sum($latest);
    }

    protected function calculatePreviousValue($data)
    {
        if (count($data) < 2) {
            return 0;
        }

        $previous = prev($data);
        return array_sum($previous);
    }

    public function getAnalyticsDashboard($startDate = null, $endDate = null)
    {
        $cacheKey = "analytics_dashboard_{$startDate}_{$endDate}";

        return Cache::remember($cacheKey, $this->cacheTtl, function () use ($startDate, $endDate) {
            $startDate = $startDate ?? now()->subDays(30);
            $endDate = $endDate ?? now();

            $metrics = AdvancedAnalytics::period($startDate, $endDate)->get();

            return [
                'period' => [
                    'start' => $startDate,
                    'end' => $endDate
                ],
                'overview' => [
                    'total_games' => Game::whereBetween('start_time', [$startDate, $endDate])->count(),
                    'total_revenue' => $metrics->where('metric_type', 'revenue')
                        ->sum(function ($metric) {
                            return $metric->getMetricValue('total_revenue');
                        }),
                    'total_viewers' => $metrics->where('metric_type', 'viewer_engagement')
                        ->sum(function ($metric) {
                            return $metric->getMetricValue('total_viewers');
                        }),
                    'average_engagement' => $metrics->where('metric_type', 'viewer_engagement')
                        ->avg(function ($metric) {
                            return $metric->getMetricValue('engagement_rate');
                        })
                ],
                'trends' => $this->calculateDashboardTrends($metrics),
                'top_games' => $this->getTopGames($startDate, $endDate),
                'top_leagues' => $this->getTopLeagues($startDate, $endDate)
            ];
        });
    }

    protected function calculateDashboardTrends($metrics)
    {
        $trends = [];
        $types = AdvancedAnalytics::getMetricTypes();

        foreach ($types as $type => $label) {
            $typeMetrics = $metrics->where('metric_type', $type);
            if ($typeMetrics->isNotEmpty()) {
                $current = $this->calculateCurrentValue($typeMetrics->pluck('metric_data')->toArray());
                $previous = $this->calculatePreviousValue($typeMetrics->pluck('metric_data')->toArray());
                $trends[$type] = AdvancedAnalytics::calculateTrend($current, $previous);
            }
        }

        return $trends;
    }

    protected function getTopGames($startDate, $endDate)
    {
        return Game::with(['league'])
            ->whereBetween('start_time', [$startDate, $endDate])
            ->orderBy('viewer_count', 'desc')
            ->limit(5)
            ->get()
            ->map(function ($game) {
                return [
                    'id' => $game->id,
                    'name' => $game->name,
                    'league' => $game->league->name,
                    'viewers' => $game->viewer_count,
                    'revenue' => $game->total_revenue,
                    'engagement_rate' => $game->engagement_rate
                ];
            });
    }

    protected function getTopLeagues($startDate, $endDate)
    {
        return League::withCount(['games' => function ($query) use ($startDate, $endDate) {
            $query->whereBetween('start_time', [$startDate, $endDate]);
        }])
        ->withSum(['games' => function ($query) use ($startDate, $endDate) {
            $query->whereBetween('start_time', [$startDate, $endDate]);
        }], 'viewer_count')
        ->orderBy('games_sum_viewer_count', 'desc')
        ->limit(5)
        ->get()
        ->map(function ($league) {
            return [
                'id' => $league->id,
                'name' => $league->name,
                'games_count' => $league->games_count,
                'total_viewers' => $league->games_sum_viewer_count
            ];
        });
    }
} 