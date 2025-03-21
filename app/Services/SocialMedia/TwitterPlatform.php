<?php
namespace App\Services\SocialMedia;

use Abraham\TwitterOAuth\TwitterOAuth;
use Illuminate\Support\Facades\Log;

class TwitterPlatform extends AbstractPlatform
{
    protected function initializeClient()
    {
        $this->validateConfig();
        
        try {
            $this->client = new TwitterOAuth(
                $this->config['consumer_key'],
                $this->config['consumer_secret'],
                $this->config['access_token'],
                $this->config['access_token_secret']
            );
        } catch (\Exception $e) {
            Log::error('Twitter Client Error: ' . $e->getMessage());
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

            // Prepare tweet data
            $tweetData = [
                'text' => $content['text'],
                'media' => ['media_ids' => $mediaIds],
            ];

            // Create tweet
            $response = $this->client->post('tweets', $tweetData);

            return [
                'success' => true,
                'tweet_id' => $response->data->id,
                'platform' => 'twitter',
                'url' => 'https://twitter.com/user/status/' . $response->data->id,
            ];
        } catch (\Exception $e) {
            Log::error('Twitter Share Error: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'platform' => 'twitter',
            ];
        }
    }

    protected function uploadMedia(string $filePath, array $options = []): string
    {
        try {
            // Upload media to Twitter
            $media = $this->client->upload('media/upload', ['media' => $filePath], true);
            return $media->media_id_string;
        } catch (\Exception $e) {
            Log::error('Twitter Media Upload Error: ' . $e->getMessage());
            throw $e;
        }
    }

    protected function getRequiredConfig(): array
    {
        return [
            'consumer_key',
            'consumer_secret',
            'access_token',
            'access_token_secret',
        ];
    }

    protected function formatText(string $text): string
    {
        // Twitter has a 280 character limit for tweets
        return substr($text, 0, 280);
    }
} 