<?php

namespace App\Services\SocialMedia;

use Facebook\Facebook;
use Facebook\Exceptions\FacebookResponseException;
use Facebook\Exceptions\FacebookSDKException;
use Illuminate\Support\Facades\Log;

class FacebookPlatform extends AbstractPlatform
{
    protected function initializeClient()
    {
        $this->validateConfig();
        
        try {
            $this->client = new Facebook([
                'app_id' => $this->config['app_id'],
                'app_secret' => $this->config['app_secret'],
                'default_graph_version' => 'v18.0',
                'default_access_token' => $this->config['access_token'],
            ]);
        } catch (FacebookSDKException $e) {
            Log::error('Facebook SDK Error: ' . $e->getMessage());
            throw $e;
        }
    }

    public function share(array $content): array
    {
        try {
            $content = $this->formatContent($content);
            
            // Upload media if present
            $mediaIds = [];
            foreach ($content['media'] as $mediaUrl) {
                $mediaIds[] = $this->uploadMedia($mediaUrl);
            }

            // Prepare post data
            $postData = [
                'message' => $content['text'],
                'attached_media' => array_map(function($mediaId) {
                    return ['media_fbid' => $mediaId];
                }, $mediaIds),
            ];

            // Create post
            $response = $this->client->post(
                '/' . $this->config['page_id'] . '/feed',
                $postData
            );

            return [
                'success' => true,
                'post_id' => $response->getGraphNode()['id'],
                'platform' => 'facebook',
                'url' => 'https://facebook.com/' . $response->getGraphNode()['id'],
            ];
        } catch (FacebookResponseException $e) {
            Log::error('Facebook Response Error: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'platform' => 'facebook',
            ];
        } catch (FacebookSDKException $e) {
            Log::error('Facebook SDK Error: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'platform' => 'facebook',
            ];
        }
    }

    protected function uploadMedia(string $filePath, array $options = []): string
    {
        try {
            // Upload media to Facebook
            $response = $this->client->post(
                '/' . $this->config['page_id'] . '/photos',
                [
                    'source' => new \CURLFile($filePath),
                    'published' => false,
                ]
            );

            return $response->getGraphNode()['id'];
        } catch (FacebookResponseException $e) {
            Log::error('Facebook Media Upload Error: ' . $e->getMessage());
            throw $e;
        }
    }

    protected function getRequiredConfig(): array
    {
        return [
            'app_id',
            'app_secret',
            'access_token',
            'page_id',
        ];
    }

    protected function formatText(string $text): string
    {
        // Facebook has a 63,206 character limit for posts
        return substr($text, 0, 63206);
    }
} 