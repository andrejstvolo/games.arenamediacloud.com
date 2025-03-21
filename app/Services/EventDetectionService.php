<?php

namespace App\Services;

use App\Models\Game;
use App\Models\GameEvent;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Exception;

class EventDetectionService
{
    protected $apiUrl;
    protected $apiKey;
    protected $detectionInterval;
    protected $confidenceThreshold;

    public function __construct()
    {
        $this->apiUrl = config('event_detection.api_url');
        $this->apiKey = config('event_detection.api_key');
        $this->detectionInterval = config('event_detection.interval', 5); // seconds
        $this->confidenceThreshold = config('event_detection.confidence_threshold', 0.8);
    }

    /**
     * Start event detection for a game
     */
    public function startDetection(Game $game)
    {
        try {
            // Get current stream URL
            $streamUrl = $game->stream_url;
            if (!$streamUrl) {
                throw new Exception('Stream URL not found for game');
            }

            // Initialize event detection
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->apiKey}"
            ])->post("{$this->apiUrl}/api/detection/start", [
                'game_id' => $game->id,
                'stream_url' => $streamUrl,
                'settings' => [
                    'detection_interval' => $this->detectionInterval,
                    'confidence_threshold' => $this->confidenceThreshold,
                    'detect_events' => [
                        'scoring' => true,
                        'fouls' => true,
                        'timeouts' => true,
                        'substitutions' => true,
                        'crowd_reaction' => true,
                        'player_reactions' => true
                    ]
                ],
                'webhooks' => [
                    'event_detected' => route('api.events.detected'),
                    'detection_failed' => route('api.events.detection.failed')
                ]
            ]);

            if (!$response->successful()) {
                throw new Exception("Failed to start event detection: " . $response->body());
            }

            // Update game status
            $game->update([
                'event_detection_status' => 'active',
                'event_detection_id' => $response->json('detection_id')
            ]);

            return $response->json();
        } catch (Exception $e) {
            Log::error("Error starting event detection for game {$game->id}: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Stop event detection for a game
     */
    public function stopDetection(Game $game)
    {
        try {
            if (!$game->event_detection_id) {
                throw new Exception('No active event detection found');
            }

            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->apiKey}"
            ])->post("{$this->apiUrl}/api/detection/{$game->event_detection_id}/stop");

            if (!$response->successful()) {
                throw new Exception("Failed to stop event detection: " . $response->body());
            }

            $game->update([
                'event_detection_status' => 'stopped'
            ]);

            return $response->json();
        } catch (Exception $e) {
            Log::error("Error stopping event detection for game {$game->id}: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Handle detected event webhook
     */
    public function handleDetectedEvent(array $data)
    {
        try {
            $game = Game::findOrFail($data['game_id']);
            
            // Validate event data
            $eventData = $this->validateEventData($data);
            
            // Create game event
            $event = GameEvent::createEvent(
                $game->id,
                $eventData['type'],
                $eventData['description'],
                $eventData['data'],
                [
                    'timestamp' => now(),
                    'period' => $eventData['period'] ?? null,
                    'is_highlight' => $eventData['is_highlight'] ?? false,
                    'metadata' => [
                        'confidence' => $eventData['confidence'],
                        'detection_data' => $eventData['detection_data']
                    ]
                ]
            );

            // Cache the event for quick access
            $this->cacheEvent($event);

            return $event;
        } catch (Exception $e) {
            Log::error('Failed to handle detected event: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Handle detection failure webhook
     */
    public function handleDetectionFailed(array $data)
    {
        try {
            $game = Game::findOrFail($data['game_id']);
            
            $game->update([
                'event_detection_status' => 'failed',
                'event_detection_error' => $data['error']
            ]);

            return true;
        } catch (Exception $e) {
            Log::error('Failed to handle event detection failure: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get detection status for a game
     */
    public function getDetectionStatus(Game $game)
    {
        try {
            if (!$game->event_detection_id) {
                return ['status' => 'inactive'];
            }

            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->apiKey}"
            ])->get("{$this->apiUrl}/api/detection/{$game->event_detection_id}/status");

            if (!$response->successful()) {
                throw new Exception("Failed to get detection status: " . $response->body());
            }

            return $response->json();
        } catch (Exception $e) {
            Log::error("Error getting event detection status for game {$game->id}: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Validate event data
     */
    protected function validateEventData(array $data): array
    {
        return [
            'type' => $data['event_type'],
            'description' => $data['description'],
            'data' => $data['event_data'] ?? [],
            'period' => $data['period'] ?? null,
            'is_highlight' => $data['is_highlight'] ?? false,
            'confidence' => $data['confidence'],
            'detection_data' => $data['detection_data'] ?? []
        ];
    }

    /**
     * Cache event for quick access
     */
    protected function cacheEvent(GameEvent $event): void
    {
        $cacheKey = "game.{$event->game_id}.events";
        $events = Cache::get($cacheKey, []);
        
        array_unshift($events, $event->toArray());
        
        // Keep only the last 100 events
        $events = array_slice($events, 0, 100);
        
        Cache::put($cacheKey, $events, now()->addHours(24));
    }
} 