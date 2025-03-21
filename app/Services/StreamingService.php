<?php

namespace App\Services;

use App\Models\Game;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class StreamingService
{
    protected $cdnUrl;
    protected $streamKey;
    protected $secretKey;

    public function __construct()
    {
        $this->cdnUrl = config('streaming.cdn_url');
        $this->streamKey = config('streaming.key');
        $this->secretKey = config('streaming.secret');
    }

    /**
     * Generate a secure streaming URL for a game
     */
    public function generateStreamUrl(Game $game, User $user)
    {
        // Check access
        if (!$game->hasUserAccess($user) && !$user->hasActiveSubscription()) {
            throw new \Exception('User does not have access to this stream');
        }

        // Generate a unique token for this stream
        $token = $this->generateStreamToken($game->id, $user->id);

        // Cache the token for quick validation
        $this->cacheStreamToken($token, $game->id, $user->id);

        // Build the streaming URL with token
        return $this->buildStreamUrl($game, $token);
    }

    /**
     * Validate a streaming token
     */
    public function validateStreamToken(string $token, Game $game, User $user): bool
    {
        $cacheKey = "stream_token:{$token}";
        $cachedData = Cache::get($cacheKey);

        if (!$cachedData) {
            return false;
        }

        return $cachedData['game_id'] === $game->id && 
               $cachedData['user_id'] === $user->id;
    }

    /**
     * Generate HLS playlist for a game
     */
    public function generateHlsPlaylist(Game $game)
    {
        $baseUrl = "{$this->cdnUrl}/games/{$game->id}";
        
        $playlist = "#EXTM3U\n";
        $playlist .= "#EXT-X-VERSION:3\n";
        
        // Multiple quality levels
        $qualities = [
            '1080p' => ['resolution' => '1920x1080', 'bandwidth' => '5000000'],
            '720p' => ['resolution' => '1280x720', 'bandwidth' => '2800000'],
            '480p' => ['resolution' => '854x480', 'bandwidth' => '1400000'],
            '360p' => ['resolution' => '640x360', 'bandwidth' => '800000']
        ];

        // Add quality variants
        foreach ($qualities as $quality => $specs) {
            $playlist .= "#EXT-X-STREAM-INF:BANDWIDTH={$specs['bandwidth']},RESOLUTION={$specs['resolution']}\n";
            $playlist .= "{$baseUrl}/{$quality}/playlist.m3u8\n";
        }

        return $playlist;
    }

    /**
     * Start recording a game stream
     */
    public function startRecording(Game $game)
    {
        try {
            $response = Http::post(config('streaming.api_url') . '/recordings/start', [
                'game_id' => $game->id,
                'stream_key' => $this->streamKey,
                'output_path' => "games/{$game->id}/recordings"
            ]);

            if (!$response->successful()) {
                throw new \Exception('Failed to start recording: ' . $response->body());
            }

            // Update game settings with recording info
            $game->update([
                'settings' => array_merge($game->settings ?? [], [
                    'recording' => [
                        'started_at' => now(),
                        'status' => 'recording'
                    ]
                ])
            ]);

            return true;
        } catch (\Exception $e) {
            Log::error('Failed to start game recording: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Stop recording a game stream
     */
    public function stopRecording(Game $game)
    {
        try {
            $response = Http::post(config('streaming.api_url') . '/recordings/stop', [
                'game_id' => $game->id,
                'stream_key' => $this->streamKey
            ]);

            if (!$response->successful()) {
                throw new \Exception('Failed to stop recording: ' . $response->body());
            }

            // Update game settings with recording info
            $game->update([
                'settings' => array_merge($game->settings ?? [], [
                    'recording' => [
                        'ended_at' => now(),
                        'status' => 'completed'
                    ]
                ])
            ]);

            return true;
        } catch (\Exception $e) {
            Log::error('Failed to stop game recording: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get stream health metrics
     */
    public function getStreamHealth(Game $game)
    {
        $cacheKey = "stream_health:{$game->id}";
        
        return Cache::remember($cacheKey, 30, function () use ($game) {
            try {
                $response = Http::get(config('streaming.api_url') . '/streams/health', [
                    'game_id' => $game->id,
                    'stream_key' => $this->streamKey
                ]);

                if (!$response->successful()) {
                    throw new \Exception('Failed to get stream health');
                }

                return $response->json();
            } catch (\Exception $e) {
                Log::error('Failed to get stream health: ' . $e->getMessage());
                return [
                    'status' => 'error',
                    'bitrate' => 0,
                    'fps' => 0,
                    'dropped_frames' => 0,
                    'latency' => 0
                ];
            }
        });
    }

    /**
     * Generate a secure token for streaming
     */
    protected function generateStreamToken(int $gameId, int $userId): string
    {
        $token = Str::random(32);
        $hash = hash_hmac('sha256', "{$gameId}:{$userId}:{$token}", $this->secretKey);
        return "{$token}.{$hash}";
    }

    /**
     * Cache a stream token
     */
    protected function cacheStreamToken(string $token, int $gameId, int $userId): void
    {
        $cacheKey = "stream_token:{$token}";
        $expiresIn = config('streaming.token_lifetime', 3600); // 1 hour default

        Cache::put($cacheKey, [
            'game_id' => $gameId,
            'user_id' => $userId,
            'created_at' => now()
        ], $expiresIn);
    }

    /**
     * Build the complete streaming URL
     */
    protected function buildStreamUrl(Game $game, string $token): string
    {
        return sprintf(
            '%s/games/%d/stream/index.m3u8?token=%s',
            $this->cdnUrl,
            $game->id,
            $token
        );
    }
} 