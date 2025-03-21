<?php
namespace App\Services\SocialMedia;

use Google_Client;
use Google_Service_YouTube;
use Google_Service_YouTube_Video;
use Google_Service_YouTube_VideoSnippet;
use Google_Service_YouTube_VideoStatus;
use Illuminate\Support\Facades\Log;

class YoutubePlatform extends AbstractPlatform
{
    protected function initializeClient()
    {
        $this->validateConfig();
        
        try {
            $client = new Google_Client();
            $client->setClientId($this->config['client_id']);
            $client->setClientSecret($this->config['client_secret']);
            $client->setAccessToken($this->config['access_token']);
            $client->setScopes([
                'https://www.googleapis.com/auth/youtube.upload',
                'https://www.googleapis.com/auth/youtube',
            ]);

            $this->client = new Google_Service_YouTube($client);
        } catch (\Exception $e) {
            Log::error('YouTube Client Error: ' . $e->getMessage());
            throw $e;
        }
    }

    public function share(array $content): array
    {
        try {
            $content = $this->formatContent($content);
            
            // YouTube requires at least one video
            if (empty($content['media'])) {
                throw new \Exception('YouTube posts require at least one video');
            }

            // Upload video to YouTube
            $videoId = $this->uploadMedia($content['media'][0]);

            // Update video metadata
            $video = new Google_Service_YouTube_Video();
            
            // Set video status
            $videoStatus = new Google_Service_YouTube_VideoStatus();
            $videoStatus->setPrivacyStatus('public');
            $video->setStatus($videoStatus);
            
            // Set video snippet
            $videoSnippet = new Google_Service_YouTube_VideoSnippet();
            $videoSnippet->setTitle($content['text']);
            $videoSnippet->setDescription($content['text']);
            $videoSnippet->setTags(['sports', 'basketball', 'game', 'highlight']);
            $video->setSnippet($videoSnippet);

            // Update video
            $response = $this->client->videos->update('snippet,status', $videoId, $video);

            return [
                'success' => true,
                'video_id' => $response->getId(),
                'platform' => 'youtube',
                'url' => 'https://youtube.com/watch?v=' . $response->getId(),
            ];
        } catch (\Exception $e) {
            Log::error('YouTube Share Error: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'platform' => 'youtube',
            ];
        }
    }

    protected function uploadMedia(string $filePath, array $options = []): string
    {
        try {
            // Upload video to YouTube
            $response = $this->client->videos->insert(
                'snippet,status',
                [
                    'snippet' => [
                        'title' => $options['title'] ?? 'Game Highlight',
                        'description' => $options['description'] ?? '',
                    ],
                    'status' => [
                        'privacyStatus' => 'public',
                    ],
                ],
                [
                    'data' => file_get_contents($filePath),
                    'mimeType' => 'video/*',
                    'uploadType' => 'resumable',
                ]
            );

            return $response->getId();
        } catch (\Exception $e) {
            Log::error('YouTube Media Upload Error: ' . $e->getMessage());
            throw $e;
        }
    }

    protected function getRequiredConfig(): array
    {
        return [
            'client_id',
            'client_secret',
            'access_token',
        ];
    }

    protected function formatText(string $text): string
    {
        // YouTube has a 100 character limit for titles
        return substr($text, 0, 100);
    }
} 