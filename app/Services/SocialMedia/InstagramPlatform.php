<?php
namespace App\Services\SocialMedia;

use Facebook\Facebook;
use Facebook\Exceptions\FacebookResponseException;
use Facebook\Exceptions\FacebookSDKException;
use Illuminate\Support\Facades\Log;

class InstagramPlatform extends AbstractPlatform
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
            Log::error('Instagram SDK Error: ' . $e->getMessage());
            throw $e;
        }
    }

    public function share(array $content): array
    {
        try {
            $content = $this->formatContent($content);
            
            // Instagram requires at least one media item
            if (empty($content['media'])) {
                throw new \Exception('Instagram posts require at least one media item');
            }

            // Upload media to Instagram
            $mediaIds = [];
            foreach ($content['media'] as $mediaUrl) {
                $mediaIds[] = $this->uploadMedia($mediaUrl);
            }

            // Create container
            $containerResponse = $this->client->post(
                '/' . $this->config['instagram_business_account_id'] . '/media',
                [
                    'image_url' => $mediaIds[0], // Use first media as main image
                    'caption' => $content['text'],
                    'access_token' => $this->config['access_token'],
                ]
            );

            $containerId = $containerResponse->getGraphNode()['id'];

            // Publish the container
            $response = $this->client->post(
                '/' . $this->config['instagram_business_account_id'] . '/media_publish',
                [
                    'creation_id' => $containerId,
                    'access_token' => $this->config['access_token'],
                ]
            );

            return [
                'success' => true,
                'post_id' => $response->getGraphNode()['id'],
                'platform' => 'instagram',
                'url' => 'https://instagram.com/p/' . $response->getGraphNode()['id'],
            ];
        } catch (FacebookResponseException $e) {
            Log::error('Instagram Response Error: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'platform' => 'instagram',
            ];
        } catch (FacebookSDKException $e) {
            Log::error('Instagram SDK Error: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'platform' => 'instagram',
            ];
        }
    }

    protected function uploadMedia(string $filePath, array $options = []): string
    {
        try {
            // Upload media to Facebook (required for Instagram)
            $response = $this->client->post(
                '/' . $this->config['instagram_business_account_id'] . '/media',
                [
                    'image_url' => $filePath,
                    'access_token' => $this->config['access_token'],
                ]
            );

            return $response->getGraphNode()['id'];
        } catch (FacebookResponseException $e) {
            Log::error('Instagram Media Upload Error: ' . $e->getMessage());
            throw $e;
        }
    }

    protected function getRequiredConfig(): array
    {
        return [
            'app_id',
            'app_secret',
            'access_token',
            'instagram_business_account_id',
        ];
    }

    protected function formatText(string $text): string
    {
        // Instagram has a 2,200 character limit for captions
        return substr($text, 0, 2200);
    }
} 