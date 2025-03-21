<?php

namespace App\Services;

use App\Models\Caption;
use App\Models\Game;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CaptionService
{
    protected string $apiUrl;
    protected string $apiKey;
    protected string $storagePath;

    public function __construct()
    {
        $this->apiUrl = config('services.nca.api_url');
        $this->apiKey = config('services.nca.api_key');
        $this->storagePath = config('services.nca.storage_path', 'captions');
    }

    /**
     * Create a new caption request for a game.
     */
    public function createCaption(Game $game, array $settings = []): Caption
    {
        $caption = Caption::create([
            'game_id' => $game->id,
            'video_url' => $game->video_url,
            'status' => 'pending',
            'settings' => $this->getDefaultSettings($settings),
            'metadata' => [
                'language' => $settings['language'] ?? 'en',
                'format' => $settings['format'] ?? 'srt'
            ]
        ]);

        // Dispatch job to process caption
        dispatch(function () use ($caption) {
            $this->processCaption($caption);
        })->onQueue('captions');

        return $caption;
    }

    /**
     * Process a caption request using NCA Toolkit API.
     */
    public function processCaption(Caption $caption): bool
    {
        try {
            $caption->update(['status' => 'processing']);

            // Call NCA Toolkit API
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->apiKey}",
                'Content-Type' => 'application/json'
            ])->post("{$this->apiUrl}/captions", [
                'video_url' => $caption->video_url,
                'language' => $caption->getLanguage(),
                'format' => $caption->getFormat(),
                'settings' => $caption->settings
            ]);

            if (!$response->successful()) {
                throw new \Exception("API request failed: {$response->body()}");
            }

            $data = $response->json();
            
            // Download and store the caption file
            $captionUrl = $data['caption_url'];
            $filename = $this->downloadAndStoreCaption($captionUrl, $caption);
            
            // Update caption with file URL
            $caption->updateCaptionFileUrl($filename);
            $caption->markAsProcessed();

            return true;
        } catch (\Exception $e) {
            Log::error('Caption processing failed', [
                'caption_id' => $caption->id,
                'error' => $e->getMessage()
            ]);

            $caption->markAsFailed($e->getMessage());
            return false;
        }
    }

    /**
     * Download and store the caption file.
     */
    protected function downloadAndStoreCaption(string $url, Caption $caption): string
    {
        $response = Http::get($url);
        
        if (!$response->successful()) {
            throw new \Exception("Failed to download caption file: {$response->body()}");
        }

        $filename = sprintf(
            '%s/%s.%s',
            $this->storagePath,
            Str::slug($caption->game->name) . '-' . $caption->id,
            $caption->getFormat()
        );

        Storage::put($filename, $response->body());

        return $filename;
    }

    /**
     * Get default settings for caption generation.
     */
    protected function getDefaultSettings(array $customSettings = []): array
    {
        return array_merge([
            'model' => 'large',
            'punctuation' => true,
            'profanity_filter' => true,
            'speaker_detection' => true,
            'confidence_threshold' => 0.8,
            'max_speakers' => 2,
            'custom_vocabulary' => [],
            'post_processing' => true
        ], $customSettings);
    }

    /**
     * Get the status of a caption request.
     */
    public function getStatus(Caption $caption): array
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->apiKey}",
                'Content-Type' => 'application/json'
            ])->get("{$this->apiUrl}/captions/{$caption->id}/status");

            if (!$response->successful()) {
                throw new \Exception("Failed to get caption status: {$response->body()}");
            }

            return $response->json();
        } catch (\Exception $e) {
            Log::error('Failed to get caption status', [
                'caption_id' => $caption->id,
                'error' => $e->getMessage()
            ]);

            return [
                'status' => 'error',
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Delete a caption and its associated files.
     */
    public function deleteCaption(Caption $caption): bool
    {
        try {
            if ($caption->caption_file_url) {
                Storage::delete($caption->caption_file_url);
            }

            return $caption->delete();
        } catch (\Exception $e) {
            Log::error('Failed to delete caption', [
                'caption_id' => $caption->id,
                'error' => $e->getMessage()
            ]);

            return false;
        }
    }
} 