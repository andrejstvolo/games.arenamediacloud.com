<?php

namespace App\Services;

use App\Models\Game;
use App\Models\League;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Exception;
use Carbon\Carbon;

class AnalyticsService
{
    protected $cacheDuration;
    protected $maxDataPoints;

    public function __construct()
    {
        $this->cacheDuration = config('analytics.cache_duration', 60); // minutes
        $this->maxDataPoints = config('analytics.max_data_points', 1000);
    }

    /**
     * Get real-time game analytics
     */
    public function getGameAnalytics(Game $game)
    {
        try {
            $cacheKey = "game.{$game->id}.analytics";
            
            return Cache::remember($cacheKey, $this->cacheDuration, function () use ($game) {
                return [
                    'viewers' => [
                        'current' => $game->current_viewers,
                        'peak' => $game->peak_viewers,
                        'average' => $game->average_viewers,
                        'total' => $game->total_viewers,
                        'trend' => $this->getViewerTrend($game)
                    ],
                    'engagement' => [
                        'chat_messages' => $game->chat_messages_count,
                        'reactions' => $game->reactions_count,
                        'shares' => $game->shares_count,
                        'comments' => $game->comments_count
                    ],
                    'stream_health' => [
                        'bitrate' => $game->current_bitrate,
                        'buffer_rate' => $game->buffer_rate,
                        'quality' => $game->stream_quality,
                        'latency' => $game->stream_latency
                    ],
                    'events' => [
                        'total' => $game->events_count,
                        'highlights' => $game->highlights_count,
                        'last_event' => $game->last_event_at
                    ]
                ];
            });
        } catch (Exception $e) {
            Log::error("Failed to get game analytics for game {$game->id}: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Get league analytics for a specific period
     */
    public function getLeagueAnalytics(League $league, Carbon $startDate, Carbon $endDate)
    {
        try {
            $cacheKey = "league.{$league->id}.analytics.{$startDate->timestamp}.{$endDate->timestamp}";
            
            return Cache::remember($cacheKey, $this->cacheDuration, function () use ($league, $startDate, $endDate) {
                $games = $league->games()
                    ->whereBetween('start_time', [$startDate, $endDate])
                    ->get();

                return [
                    'overview' => [
                        'total_games' => $games->count(),
                        'total_viewers' => $games->sum('total_viewers'),
                        'average_viewers' => $games->avg('average_viewers'),
                        'peak_viewers' => $games->max('peak_viewers'),
                        'total_duration' => $games->sum('duration')
                    ],
                    'engagement' => [
                        'total_chat_messages' => $games->sum('chat_messages_count'),
                        'total_reactions' => $games->sum('reactions_count'),
                        'total_shares' => $games->sum('shares_count'),
                        'total_comments' => $games->sum('comments_count')
                    ],
                    'content' => [
                        'total_highlights' => $games->sum('highlights_count'),
                        'total_events' => $games->sum('events_count'),
                        'average_events_per_game' => $games->avg('events_count')
                    ],
                    'trends' => [
                        'viewers' => $this->getLeagueViewerTrend($league, $startDate, $endDate),
                        'engagement' => $this->getLeagueEngagementTrend($league, $startDate, $endDate)
                    ]
                ];
            });
        } catch (Exception $e) {
            Log::error("Failed to get league analytics for league {$league->id}: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Get system performance metrics
     */
    public function getSystemMetrics()
    {
        try {
            $cacheKey = 'system.metrics';
            
            return Cache::remember($cacheKey, $this->cacheDuration, function () {
                return [
                    'server' => [
                        'cpu_usage' => $this->getCPUUsage(),
                        'memory_usage' => $this->getMemoryUsage(),
                        'disk_usage' => $this->getDiskUsage(),
                        'network_usage' => $this->getNetworkUsage()
                    ],
                    'application' => [
                        'response_time' => $this->getAverageResponseTime(),
                        'error_rate' => $this->getErrorRate(),
                        'queue_size' => $this->getQueueSize(),
                        'cache_hit_rate' => $this->getCacheHitRate()
                    ],
                    'streaming' => [
                        'active_streams' => $this->getActiveStreamsCount(),
                        'total_bandwidth' => $this->getTotalBandwidth(),
                        'stream_health' => $this->getStreamHealthMetrics()
                    ]
                ];
            });
        } catch (Exception $e) {
            Log::error('Failed to get system metrics: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Generate analytics report
     */
    public function generateReport(array $params)
    {
        try {
            $report = [
                'period' => [
                    'start' => $params['start_date'],
                    'end' => $params['end_date']
                ],
                'scope' => $params['scope'], // 'league', 'game', 'system'
                'metrics' => $params['metrics'],
                'data' => []
            ];

            switch ($params['scope']) {
                case 'league':
                    $league = League::findOrFail($params['league_id']);
                    $report['data'] = $this->getLeagueAnalytics(
                        $league,
                        Carbon::parse($params['start_date']),
                        Carbon::parse($params['end_date'])
                    );
                    break;

                case 'game':
                    $game = Game::findOrFail($params['game_id']);
                    $report['data'] = $this->getGameAnalytics($game);
                    break;

                case 'system':
                    $report['data'] = $this->getSystemMetrics();
                    break;
            }

            return $report;
        } catch (Exception $e) {
            Log::error('Failed to generate analytics report: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Get viewer trend for a game
     */
    protected function getViewerTrend(Game $game)
    {
        return DB::table('viewer_metrics')
            ->where('game_id', $game->id)
            ->orderBy('timestamp')
            ->limit($this->maxDataPoints)
            ->get(['timestamp', 'viewers'])
            ->map(function ($metric) {
                return [
                    'timestamp' => $metric->timestamp,
                    'viewers' => $metric->viewers
                ];
            });
    }

    /**
     * Get league viewer trend
     */
    protected function getLeagueViewerTrend(League $league, Carbon $startDate, Carbon $endDate)
    {
        return DB::table('viewer_metrics')
            ->join('games', 'viewer_metrics.game_id', '=', 'games.id')
            ->where('games.league_id', $league->id)
            ->whereBetween('viewer_metrics.timestamp', [$startDate, $endDate])
            ->orderBy('viewer_metrics.timestamp')
            ->limit($this->maxDataPoints)
            ->get(['viewer_metrics.timestamp', DB::raw('SUM(viewer_metrics.viewers) as total_viewers')])
            ->map(function ($metric) {
                return [
                    'timestamp' => $metric->timestamp,
                    'viewers' => $metric->total_viewers
                ];
            });
    }

    /**
     * Get league engagement trend
     */
    protected function getLeagueEngagementTrend(League $league, Carbon $startDate, Carbon $endDate)
    {
        return DB::table('engagement_metrics')
            ->join('games', 'engagement_metrics.game_id', '=', 'games.id')
            ->where('games.league_id', $league->id)
            ->whereBetween('engagement_metrics.timestamp', [$startDate, $endDate])
            ->orderBy('engagement_metrics.timestamp')
            ->limit($this->maxDataPoints)
            ->get([
                'engagement_metrics.timestamp',
                DB::raw('SUM(engagement_metrics.chat_messages) as total_chat_messages'),
                DB::raw('SUM(engagement_metrics.reactions) as total_reactions'),
                DB::raw('SUM(engagement_metrics.shares) as total_shares')
            ])
            ->map(function ($metric) {
                return [
                    'timestamp' => $metric->timestamp,
                    'chat_messages' => $metric->total_chat_messages,
                    'reactions' => $metric->total_reactions,
                    'shares' => $metric->total_shares
                ];
            });
    }

    /**
     * System metrics helper methods
     */
    protected function getCPUUsage()
    {
        // Implementation will be added later
        return 0;
    }

    protected function getMemoryUsage()
    {
        // Implementation will be added later
        return 0;
    }

    protected function getDiskUsage()
    {
        // Implementation will be added later
        return 0;
    }

    protected function getNetworkUsage()
    {
        // Implementation will be added later
        return 0;
    }

    protected function getAverageResponseTime()
    {
        // Implementation will be added later
        return 0;
    }

    protected function getErrorRate()
    {
        // Implementation will be added later
        return 0;
    }

    protected function getQueueSize()
    {
        // Implementation will be added later
        return 0;
    }

    protected function getCacheHitRate()
    {
        // Implementation will be added later
        return 0;
    }

    protected function getActiveStreamsCount()
    {
        // Implementation will be added later
        return 0;
    }

    protected function getTotalBandwidth()
    {
        // Implementation will be added later
        return 0;
    }

    protected function getStreamHealthMetrics()
    {
        // Implementation will be added later
        return [];
    }
} 