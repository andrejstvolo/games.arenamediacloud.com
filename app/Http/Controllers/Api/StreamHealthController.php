<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Game;
use App\Services\StreamHealthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class StreamHealthController extends Controller
{
    protected $streamHealthService;

    public function __construct(StreamHealthService $streamHealthService)
    {
        $this->streamHealthService = $streamHealthService;
    }

    public function getHealth(Game $game): JsonResponse
    {
        try {
            $health = $this->streamHealthService->getStreamHealth($game);

            if (!$health) {
                return response()->json([
                    'message' => 'No health metrics found for this stream',
                    'status' => 'not_found'
                ], 404);
            }

            return response()->json([
                'data' => [
                    'status' => $health->status,
                    'health_status' => $health->getHealthStatus(),
                    'health_score' => $health->getHealthScore(),
                    'viewer_count' => $health->viewer_count,
                    'bitrate' => $health->bitrate,
                    'fps' => $health->fps,
                    'resolution' => $health->getResolution(),
                    'quality' => $health->getQuality(),
                    'system_metrics' => [
                        'cpu_usage' => $health->cpu_usage,
                        'memory_usage' => $health->memory_usage,
                        'network_usage' => $health->network_usage
                    ],
                    'network_metrics' => [
                        'latency' => $health->latency,
                        'packet_loss' => $health->packet_loss
                    ],
                    'last_updated_at' => $health->last_updated_at,
                    'error_details' => $health->error_details
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to get stream health', [
                'game_id' => $game->id,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'message' => 'Failed to get stream health metrics',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function getHealthHistory(Game $game, Request $request): JsonResponse
    {
        try {
            $limit = $request->input('limit', 24);
            $history = $this->streamHealthService->getStreamHealthHistory($game, $limit);

            return response()->json([
                'data' => $history->map(function ($metric) {
                    return [
                        'status' => $metric->status,
                        'health_status' => $metric->getHealthStatus(),
                        'health_score' => $metric->getHealthScore(),
                        'viewer_count' => $metric->viewer_count,
                        'bitrate' => $metric->bitrate,
                        'fps' => $metric->fps,
                        'resolution' => $metric->getResolution(),
                        'quality' => $metric->getQuality(),
                        'system_metrics' => [
                            'cpu_usage' => $metric->cpu_usage,
                            'memory_usage' => $metric->memory_usage,
                            'network_usage' => $metric->network_usage
                        ],
                        'network_metrics' => [
                            'latency' => $metric->latency,
                            'packet_loss' => $metric->packet_loss
                        ],
                        'created_at' => $metric->created_at,
                        'error_details' => $metric->error_details
                    ];
                })
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to get stream health history', [
                'game_id' => $game->id,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'message' => 'Failed to get stream health history',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function getHealthStats(Game $game): JsonResponse
    {
        try {
            $stats = $this->streamHealthService->getStreamHealthStats($game);

            return response()->json([
                'data' => $stats
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to get stream health stats', [
                'game_id' => $game->id,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'message' => 'Failed to get stream health statistics',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function getActiveStreams(): JsonResponse
    {
        try {
            $streams = $this->streamHealthService->getActiveStreams();

            return response()->json([
                'data' => $streams->map(function ($metric) {
                    return [
                        'game_id' => $metric->game_id,
                        'game_name' => $metric->game->name,
                        'stream_id' => $metric->stream_id,
                        'status' => $metric->status,
                        'health_status' => $metric->getHealthStatus(),
                        'health_score' => $metric->getHealthScore(),
                        'viewer_count' => $metric->viewer_count,
                        'bitrate' => $metric->bitrate,
                        'fps' => $metric->fps,
                        'resolution' => $metric->getResolution(),
                        'quality' => $metric->getQuality(),
                        'last_updated_at' => $metric->last_updated_at
                    ];
                })
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to get active streams', [
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'message' => 'Failed to get active streams',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function getStreamsWithIssues(): JsonResponse
    {
        try {
            $streams = $this->streamHealthService->getStreamsWithIssues();

            return response()->json([
                'data' => $streams->map(function ($metric) {
                    return [
                        'game_id' => $metric->game_id,
                        'game_name' => $metric->game->name,
                        'stream_id' => $metric->stream_id,
                        'status' => $metric->status,
                        'health_status' => $metric->getHealthStatus(),
                        'health_score' => $metric->getHealthScore(),
                        'error_details' => $metric->error_details,
                        'last_updated_at' => $metric->last_updated_at
                    ];
                })
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to get streams with issues', [
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'message' => 'Failed to get streams with issues',
                'error' => $e->getMessage()
            ], 500);
        }
    }
} 