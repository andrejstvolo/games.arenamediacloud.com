<?php

namespace App\Services;

use App\Models\Game;
use App\Models\Highlight;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Exception;

class HighlightService
{
    protected $apiUrl;
    protected $apiKey;
    protected $streamingService;

    public function __construct(StreamingAdapter $streamingService)
    {
        $this->apiUrl = config('highlights.api_url', 'https://highlights.arenahd.eu');
        $this->apiKey = config('highlights.api_key');
        $this->streamingService = $streamingService;
    }

    /**
     * Start highlight detection for a game
     */
    public function startDetection(Game $game)
    {
        try {
            // Get current stream URL from streaming service
            $streamStatus = $this->streamingService->getStreamStatus($game);
            
            if (!$streamStatus || $streamStatus['status'] !== 'live') {
                throw new Exception('Stream is not active');
            }

            // Initialize highlight detection
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->apiKey}"
            ])->post("{$this->apiUrl}/api/detection/start", [
                'game_id' => $game->id,
                'stream_url' => $streamStatus['stream_url'],
                'settings' => [
                    'detection_sensitivity' => config('highlights.detection_sensitivity', 0.7),
                    'min_clip_duration' => config('highlights.min_clip_duration', 10),
                    'max_clip_duration' => config('highlights.max_clip_duration', 30),
                    'detect_events' => [
                        'scoring',
                        'fouls',
                        'timeouts',
                        'crowd_reaction'
                    ]
                ],
                'output_formats' => [
                    'facebook' => [
                        'resolution' => '1080p',
                        'max_duration' => 60
                    ],
                    'twitter' => [
                        'resolution' => '720p',
                        'max_duration' => 140
                    ],
                    'instagram' => [
                        'resolution' => '1080p',
                        'aspect_ratio' => '1:1',
                        'max_duration' => 60
                    ]
                ],
                'branding' => [
                    'overlay_template' => 'standard',
                    'logo_position' => 'top-right',
                    'score_overlay' => true,
                    'custom_elements' => [
                        'team_logos' => true,
                        'player_stats' => true,
                        'sponsor_logos' => $game->sponsors->pluck('logo_url')->toArray()
                    ]
                ],
                'webhooks' => [
                    'highlight_detected' => route('api.highlights.webhook.detected'),
                    'highlight_processed' => route('api.highlights.webhook.processed'),
                    'highlight_failed' => route('api.highlights.webhook.failed')
                ]
            ]);

            if (!$response->successful()) {
                throw new Exception("Failed to start highlight detection: " . $response->body());
            }

            // Update game status
            $game->update([
                'highlight_detection_status' => 'active',
                'highlight_detection_id' => $response->json('detection_id')
            ]);

            return $response->json();
        } catch (Exception $e) {
            Log::error("Error starting highlight detection for game {$game->id}: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Stop highlight detection for a game
     */
    public function stopDetection(Game $game)
    {
        try {
            if (!$game->highlight_detection_id) {
                throw new Exception('No active highlight detection found');
            }

            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->apiKey}"
            ])->post("{$this->apiUrl}/api/detection/{$game->highlight_detection_id}/stop");

            if (!$response->successful()) {
                throw new Exception("Failed to stop highlight detection: " . $response->body());
            }

            $game->update([
                'highlight_detection_status' => 'stopped'
            ]);

            return $response->json();
        } catch (Exception $e) {
            Log::error("Error stopping highlight detection for game {$game->id}: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Get highlight detection status
     */
    public function getDetectionStatus(Game $game)
    {
        try {
            if (!$game->highlight_detection_id) {
                return ['status' => 'inactive'];
            }

            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->apiKey}"
            ])->get("{$this->apiUrl}/api/detection/{$game->highlight_detection_id}/status");

            if (!$response->successful()) {
                throw new Exception("Failed to get detection status: " . $response->body());
            }

            return $response->json();
        } catch (Exception $e) {
            Log::error("Error getting highlight detection status for game {$game->id}: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Generate highlight clip manually
     */
    public function generateClip(Game $game, array $params)
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->apiKey}"
            ])->post("{$this->apiUrl}/api/clips/generate", array_merge([
                'game_id' => $game->id,
                'stream_url' => $game->stream_url,
            ], $params));

            if (!$response->successful()) {
                throw new Exception("Failed to generate highlight clip: " . $response->body());
            }

            return $response->json();
        } catch (Exception $e) {
            Log::error("Error generating highlight clip for game {$game->id}: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Export highlight to social media platforms
     */
    public function exportHighlight(Highlight $highlight, array $platforms)
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->apiKey}"
            ])->post("{$this->apiUrl}/api/highlights/{$highlight->id}/export", [
                'platforms' => $platforms
            ]);

            if (!$response->successful()) {
                throw new Exception("Failed to export highlight: " . $response->body());
            }

            return $response->json();
        } catch (Exception $e) {
            Log::error("Error exporting highlight {$highlight->id}: " . $e->getMessage());
            throw $e;
        }
    }
} 