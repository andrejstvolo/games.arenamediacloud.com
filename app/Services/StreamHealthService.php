<?php

namespace App\Services;

use App\Models\Game;
use App\Models\StreamHealthMetric;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class StreamHealthService
{
    protected $antMediaApiUrl;
    protected $antMediaApiKey;
    protected $cacheTtl = 300; // 5 minutes

    public function __construct()
    {
        $this->antMediaApiUrl = config('services.antmedia.api_url');
        $this->antMediaApiKey = config('services.antmedia.api_key');
    }

    public function monitorStream(Game $game)
    {
        try {
            $streamData = $this->getStreamData($game->stream_id);
            
            if (!$streamData) {
                $this->updateStreamStatus($game, 'inactive');
                return;
            }

            $metrics = $this->collectMetrics($streamData);
            $this->updateStreamMetrics($game, $metrics);

            // Check for health issues
            $this->checkHealthIssues($game, $metrics);

        } catch (\Exception $e) {
            Log::error('Stream health monitoring failed', [
                'game_id' => $game->id,
                'error' => $e->getMessage()
            ]);
            
            $this->updateStreamStatus($game, 'error', [
                'error' => $e->getMessage(),
                'timestamp' => now()
            ]);
        }
    }

    protected function getStreamData($streamId)
    {
        $cacheKey = "stream_data_{$streamId}";
        
        return Cache::remember($cacheKey, $this->cacheTtl, function () use ($streamId) {
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->antMediaApiKey}"
            ])->get("{$this->antMediaApiUrl}/streams/{$streamId}");

            if (!$response->successful()) {
                Log::warning('Failed to fetch stream data', [
                    'stream_id' => $streamId,
                    'status' => $response->status(),
                    'response' => $response->json()
                ]);
                return null;
            }

            return $response->json();
        });
    }

    protected function collectMetrics($streamData)
    {
        return [
            'status' => $streamData['status'] ?? 'inactive',
            'viewer_count' => $streamData['viewer_count'] ?? 0,
            'bitrate' => $streamData['bitrate'] ?? 0,
            'fps' => $streamData['fps'] ?? 0,
            'resolution_width' => $streamData['resolution']['width'] ?? null,
            'resolution_height' => $streamData['resolution']['height'] ?? null,
            'cpu_usage' => $streamData['system_metrics']['cpu_usage'] ?? 0,
            'memory_usage' => $streamData['system_metrics']['memory_usage'] ?? 0,
            'network_usage' => $streamData['system_metrics']['network_usage'] ?? 0,
            'latency' => $streamData['network_metrics']['latency'] ?? 0,
            'packet_loss' => $streamData['network_metrics']['packet_loss'] ?? 0,
            'last_updated_at' => now()
        ];
    }

    protected function updateStreamMetrics(Game $game, array $metrics)
    {
        StreamHealthMetric::updateOrCreate(
            [
                'game_id' => $game->id,
                'stream_id' => $game->stream_id,
                'server_id' => $game->server_id
            ],
            $metrics
        );
    }

    protected function updateStreamStatus(Game $game, string $status, array $errorDetails = null)
    {
        StreamHealthMetric::updateOrCreate(
            [
                'game_id' => $game->id,
                'stream_id' => $game->stream_id,
                'server_id' => $game->server_id
            ],
            [
                'status' => $status,
                'error_details' => $errorDetails,
                'last_updated_at' => now()
            ]
        );
    }

    protected function checkHealthIssues(Game $game, array $metrics)
    {
        $issues = [];

        // Check CPU usage
        if ($metrics['cpu_usage'] >= 90) {
            $issues[] = [
                'type' => 'cpu',
                'severity' => 'critical',
                'message' => 'CPU usage is critically high',
                'value' => $metrics['cpu_usage']
            ];
        } elseif ($metrics['cpu_usage'] >= 80) {
            $issues[] = [
                'type' => 'cpu',
                'severity' => 'warning',
                'message' => 'CPU usage is high',
                'value' => $metrics['cpu_usage']
            ];
        }

        // Check memory usage
        if ($metrics['memory_usage'] >= 90) {
            $issues[] = [
                'type' => 'memory',
                'severity' => 'critical',
                'message' => 'Memory usage is critically high',
                'value' => $metrics['memory_usage']
            ];
        } elseif ($metrics['memory_usage'] >= 80) {
            $issues[] = [
                'type' => 'memory',
                'severity' => 'warning',
                'message' => 'Memory usage is high',
                'value' => $metrics['memory_usage']
            ];
        }

        // Check network issues
        if ($metrics['latency'] >= 5000) {
            $issues[] = [
                'type' => 'network',
                'severity' => 'critical',
                'message' => 'High latency detected',
                'value' => $metrics['latency']
            ];
        }

        if ($metrics['packet_loss'] >= 10) {
            $issues[] = [
                'type' => 'network',
                'severity' => 'critical',
                'message' => 'High packet loss detected',
                'value' => $metrics['packet_loss']
            ];
        }

        // If there are issues, update the stream status
        if (!empty($issues)) {
            $this->updateStreamStatus($game, 'error', [
                'issues' => $issues,
                'timestamp' => now()
            ]);

            // Log issues for monitoring
            foreach ($issues as $issue) {
                Log::warning('Stream health issue detected', [
                    'game_id' => $game->id,
                    'stream_id' => $game->stream_id,
                    'issue' => $issue
                ]);
            }
        }
    }

    public function getStreamHealth(Game $game)
    {
        return StreamHealthMetric::where('game_id', $game->id)
            ->where('stream_id', $game->stream_id)
            ->latest()
            ->first();
    }

    public function getStreamHealthHistory(Game $game, $limit = 24)
    {
        return StreamHealthMetric::where('game_id', $game->id)
            ->where('stream_id', $game->stream_id)
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();
    }

    public function getStreamHealthStats(Game $game)
    {
        $metrics = StreamHealthMetric::where('game_id', $game->id)
            ->where('stream_id', $game->stream_id)
            ->where('created_at', '>=', now()->subHours(24))
            ->get();

        return [
            'total_samples' => $metrics->count(),
            'average_viewers' => $metrics->avg('viewer_count'),
            'average_bitrate' => $metrics->avg('bitrate'),
            'average_fps' => $metrics->avg('fps'),
            'average_cpu_usage' => $metrics->avg('cpu_usage'),
            'average_memory_usage' => $metrics->avg('memory_usage'),
            'average_latency' => $metrics->avg('latency'),
            'average_packet_loss' => $metrics->avg('packet_loss'),
            'health_score' => $metrics->avg(function ($metric) {
                return $metric->getHealthScore();
            }),
            'uptime_percentage' => $metrics->where('status', 'active')->count() / max(1, $metrics->count()) * 100
        ];
    }

    public function getActiveStreams()
    {
        return StreamHealthMetric::active()
            ->recent()
            ->with('game')
            ->get();
    }

    public function getStreamsWithIssues()
    {
        return StreamHealthMetric::error()
            ->recent()
            ->with('game')
            ->get();
    }
} 