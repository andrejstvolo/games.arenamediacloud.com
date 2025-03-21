<?php

namespace App\Services;

use App\Models\Game;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Exception;

class StreamingAdapter
{
    protected $antMediaUrl;
    protected $antMediaKey;
    protected $antMediaApp;
    protected $restreamerUrl;
    protected $restreamerKey;
    protected $config;

    public function __construct()
    {
        $this->config = config('streaming');
        $this->antMediaUrl = $this->config['ant_media']['url'];
        $this->antMediaKey = $this->config['ant_media']['key'];
        $this->antMediaApp = $this->config['ant_media']['app_name'];
        $this->restreamerUrl = $this->config['restreamer']['url'];
        $this->restreamerKey = $this->config['restreamer']['key'];
    }

    /**
     * Create a new live stream on Ant Media Server
     */
    public function createLiveStream(Game $game)
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->antMediaKey}"
            ])->post("{$this->antMediaUrl}/rest/v2/broadcasts/create", [
                'name' => "game_{$game->id}",
                'type' => 'liveStream',
                'streamId' => "game_{$game->id}",
                'webRTCEnabled' => $this->config['ant_media']['webrtc_enabled'],
                'hlsEnabled' => $this->config['ant_media']['hls_enabled'],
                'dashEnabled' => $this->config['ant_media']['dash_enabled'],
                'recordingEnabled' => $this->config['ant_media']['recording_enabled'],
                'adaptiveStreaming' => $this->config['ant_media']['adaptive_streaming'],
            ]);

            if (!$response->successful()) {
                throw new Exception("Failed to create live stream: " . $response->body());
            }

            $streamData = $response->json();
            $game->update([
                'stream_id' => $streamData['streamId'],
                'stream_url' => $streamData['rtmpURL'],
                'stream_status' => 'created'
            ]);

            return $streamData;
        } catch (Exception $e) {
            Log::error("Error creating live stream for game {$game->id}: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Create a new ingest point on Restreamer
     */
    public function createIngestPoint(Game $game, string $sourceType)
    {
        try {
            if (!isset($this->config['restreamer']['ingest_types'][$sourceType])) {
                throw new Exception("Invalid source type: {$sourceType}");
            }

            $ingestConfig = $this->config['restreamer']['ingest_types'][$sourceType];
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->restreamerKey}"
            ])->post("{$this->restreamerUrl}/api/v3/ingest", [
                'name' => "game_{$game->id}_{$sourceType}",
                'input' => [
                    'type' => $sourceType,
                    'maxBitrate' => $ingestConfig['max_bitrate'],
                    'audioEnabled' => $ingestConfig['audio_enabled']
                ],
                'outputs' => [
                    'antMedia' => [
                        'url' => "{$this->antMediaUrl}/LiveApp",
                        'streamKey' => "game_{$game->id}"
                    ]
                ]
            ]);

            if (!$response->successful()) {
                throw new Exception("Failed to create ingest point: " . $response->body());
            }

            $ingestData = $response->json();
            $game->update([
                'ingest_id' => $ingestData['id'],
                'ingest_url' => $ingestData['input']['url'],
                'ingest_status' => 'created'
            ]);

            return $ingestData;
        } catch (Exception $e) {
            Log::error("Error creating ingest point for game {$game->id}: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Get stream status from Ant Media Server
     */
    public function getStreamStatus(Game $game)
    {
        try {
            $cacheKey = "stream_status:{$game->id}";
            return Cache::remember($cacheKey, 10, function () use ($game) {
                $response = Http::withHeaders([
                    'Authorization' => "Bearer {$this->antMediaKey}"
                ])->get("{$this->antMediaUrl}/rest/v2/broadcasts/{$game->stream_id}/status");

                if (!$response->successful()) {
                    throw new Exception("Failed to get stream status: " . $response->body());
                }

                return $response->json();
            });
        } catch (Exception $e) {
            Log::error("Error getting stream status for game {$game->id}: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Get ingest status from Restreamer
     */
    public function getIngestStatus(Game $game, string $sourceType)
    {
        try {
            $cacheKey = "ingest_status:{$game->id}:{$sourceType}";
            return Cache::remember($cacheKey, 10, function () use ($game) {
                $response = Http::withHeaders([
                    'Authorization' => "Bearer {$this->restreamerKey}"
                ])->get("{$this->restreamerUrl}/api/v3/ingest/{$game->ingest_id}");

                if (!$response->successful()) {
                    throw new Exception("Failed to get ingest status: " . $response->body());
                }

                return $response->json();
            });
        } catch (Exception $e) {
            Log::error("Error getting ingest status for game {$game->id}: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Stop a live stream on Ant Media Server
     */
    public function stopStream(Game $game)
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->antMediaKey}"
            ])->post("{$this->antMediaUrl}/rest/v2/broadcasts/{$game->stream_id}/stop");

            if (!$response->successful()) {
                throw new Exception("Failed to stop stream: " . $response->body());
            }

            $game->update([
                'stream_status' => 'stopped'
            ]);

            return $response->json();
        } catch (Exception $e) {
            Log::error("Error stopping stream for game {$game->id}: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Stop an ingest point on Restreamer
     */
    public function stopIngest(Game $game, string $sourceType)
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->restreamerKey}"
            ])->delete("{$this->restreamerUrl}/api/v3/ingest/{$game->ingest_id}");

            if (!$response->successful()) {
                throw new Exception("Failed to stop ingest: " . $response->body());
            }

            $game->update([
                'ingest_status' => 'stopped'
            ]);

            return true;
        } catch (Exception $e) {
            Log::error("Error stopping ingest for game {$game->id}: " . $e->getMessage());
            throw $e;
        }
    }
} 