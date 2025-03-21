<?php

namespace App\Services;

use App\Models\Highlight;
use App\Models\Game;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Exception;

class HighlightProcessingService
{
    protected $apiUrl;
    protected $apiKey;
    protected $storageDisk;
    protected $storagePath;

    public function __construct()
    {
        $this->apiUrl = config('highlights.api_url');
        $this->apiKey = config('highlights.api_key');
        $this->storageDisk = config('highlights.storage.disk');
        $this->storagePath = config('highlights.storage.path');
    }

    /**
     * Process a detected highlight
     */
    public function processHighlight(Highlight $highlight)
    {
        try {
            // Get the game's stream URL
            $streamUrl = $highlight->game->stream_url;
            if (!$streamUrl) {
                throw new Exception('Stream URL not found for game');
            }

            // Prepare processing parameters
            $params = [
                'stream_url' => $streamUrl,
                'start_time' => $highlight->start_time->timestamp,
                'duration' => $highlight->duration,
                'event_type' => $highlight->event_type,
                'output_formats' => $this->getOutputFormats(),
                'branding' => $this->getBrandingConfig($highlight->game),
                'webhooks' => [
                    'processing_complete' => route('api.highlights.processing.complete'),
                    'processing_failed' => route('api.highlights.processing.failed')
                ]
            ];

            // Send processing request
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->apiKey}"
            ])->post("{$this->apiUrl}/api/process", $params);

            if (!$response->successful()) {
                throw new Exception("Failed to start highlight processing: " . $response->body());
            }

            // Update highlight status
            $highlight->update([
                'status' => 'processing',
                'processing_data' => [
                    'job_id' => $response->json('job_id'),
                    'started_at' => now(),
                    'params' => $params
                ]
            ]);

            return $response->json();
        } catch (Exception $e) {
            Log::error("Error processing highlight {$highlight->id}: " . $e->getMessage());
            $highlight->update([
                'status' => 'failed',
                'processing_data' => array_merge($highlight->processing_data ?? [], [
                    'error' => $e->getMessage(),
                    'failed_at' => now()
                ])
            ]);
            throw $e;
        }
    }

    /**
     * Handle processing completion webhook
     */
    public function handleProcessingComplete(array $data)
    {
        try {
            $highlight = Highlight::findOrFail($data['highlight_id']);
            
            // Update highlight with processed data
            $highlight->update([
                'status' => 'processed',
                'clip_url' => $data['clip_url'],
                'thumbnail_url' => $data['thumbnail_url'],
                'processing_data' => array_merge($highlight->processing_data ?? [], [
                    'completed_at' => now(),
                    'output_data' => $data
                ])
            ]);

            // Store files in configured storage
            $this->storeHighlightFiles($highlight, $data);

            return true;
        } catch (Exception $e) {
            Log::error("Error handling highlight processing completion: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Handle processing failure webhook
     */
    public function handleProcessingFailed(array $data)
    {
        try {
            $highlight = Highlight::findOrFail($data['highlight_id']);
            
            $highlight->update([
                'status' => 'failed',
                'processing_data' => array_merge($highlight->processing_data ?? [], [
                    'error' => $data['error'],
                    'failed_at' => now()
                ])
            ]);

            return true;
        } catch (Exception $e) {
            Log::error("Error handling highlight processing failure: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Export highlight to social media platforms
     */
    public function exportHighlight(Highlight $highlight, array $platforms)
    {
        try {
            if (!$highlight->isReadyForExport()) {
                throw new Exception('Highlight is not ready for export');
            }

            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->apiKey}"
            ])->post("{$this->apiUrl}/api/export", [
                'highlight_id' => $highlight->id,
                'clip_url' => $highlight->clip_url,
                'thumbnail_url' => $highlight->thumbnail_url,
                'platforms' => $platforms,
                'metadata' => [
                    'title' => $highlight->title,
                    'description' => $highlight->description,
                    'game' => $highlight->game->toArray(),
                    'event_type' => $highlight->event_type
                ]
            ]);

            if (!$response->successful()) {
                throw new Exception("Failed to export highlight: " . $response->body());
            }

            // Update highlight with export data
            $highlight->update([
                'export_data' => array_merge($highlight->export_data ?? [], [
                    'started_at' => now(),
                    'platforms' => $platforms,
                    'job_id' => $response->json('job_id')
                ])
            ]);

            return $response->json();
        } catch (Exception $e) {
            Log::error("Error exporting highlight {$highlight->id}: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Get output format configurations
     */
    protected function getOutputFormats(): array
    {
        return config('highlights.output_formats');
    }

    /**
     * Get branding configuration for a game
     */
    protected function getBrandingConfig(Game $game): array
    {
        return array_merge(
            config('highlights.branding'),
            [
                'custom_elements' => [
                    'team_logos' => [
                        'home' => $game->homeTeam->logo_url,
                        'away' => $game->awayTeam->logo_url
                    ],
                    'sponsor_logos' => $game->sponsors->pluck('logo_url')->toArray()
                ]
            ]
        );
    }

    /**
     * Store highlight files in configured storage
     */
    protected function storeHighlightFiles(Highlight $highlight, array $data): void
    {
        // Download and store clip
        if (isset($data['clip_url'])) {
            $clipPath = "{$this->storagePath}/{$highlight->id}/clip.mp4";
            Storage::disk($this->storageDisk)->put(
                $clipPath,
                file_get_contents($data['clip_url'])
            );
        }

        // Download and store thumbnail
        if (isset($data['thumbnail_url'])) {
            $thumbnailPath = "{$this->storagePath}/{$highlight->id}/thumbnail.jpg";
            Storage::disk($this->storageDisk)->put(
                $thumbnailPath,
                file_get_contents($data['thumbnail_url'])
            );
        }
    }
} 