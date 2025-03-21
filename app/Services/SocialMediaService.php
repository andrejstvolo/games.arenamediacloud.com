<?php

namespace App\Services;

use App\Models\Game;
use App\Models\Highlight;
use App\Models\SocialMediaPost;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Cache;
use Exception;
use Carbon\Carbon;
use Facebook\Facebook;
use Abraham\TwitterOAuth\TwitterOAuth;
use Google_Client;
use Google_Service_YouTube;

class SocialMediaService
{
    protected $platforms = [
        'facebook' => [
            'name' => 'Facebook',
            'enabled' => true,
            'api_version' => 'v18.0',
            'max_post_length' => 63206,
            'supported_media' => ['image', 'video', 'link']
        ],
        'twitter' => [
            'name' => 'Twitter',
            'enabled' => true,
            'api_version' => '2',
            'max_post_length' => 280,
            'supported_media' => ['image', 'video']
        ],
        'instagram' => [
            'name' => 'Instagram',
            'enabled' => true,
            'api_version' => 'v18.0',
            'max_post_length' => 2200,
            'supported_media' => ['image', 'video']
        ],
        'youtube' => [
            'name' => 'YouTube',
            'enabled' => true,
            'api_version' => 'v3',
            'max_post_length' => 5000,
            'supported_media' => ['video']
        ]
    ];

    protected $facebook;
    protected $twitter;
    protected $youtube;
    protected $config;

    public function __construct()
    {
        $this->config = config('services.social_media');
        $this->initializeClients();
    }

    protected function initializeClients()
    {
        // Initialize Facebook client
        $this->facebook = new Facebook([
            'app_id' => $this->config['facebook']['app_id'],
            'app_secret' => $this->config['facebook']['app_secret'],
            'default_graph_version' => 'v12.0',
        ]);

        // Initialize Twitter client
        $this->twitter = new TwitterOAuth(
            $this->config['twitter']['consumer_key'],
            $this->config['twitter']['consumer_secret'],
            $this->config['twitter']['access_token'],
            $this->config['twitter']['access_token_secret']
        );

        // Initialize YouTube client
        $client = new Google_Client();
        $client->setClientId($this->config['youtube']['client_id']);
        $client->setClientSecret($this->config['youtube']['client_secret']);
        $client->setAccessToken($this->config['youtube']['access_token']);
        $this->youtube = new Google_Service_YouTube($client);
    }

    /**
     * Share game content to social media
     */
    public function shareGame(Game $game, array $platforms, array $content)
    {
        try {
            $posts = [];
            foreach ($platforms as $platform) {
                if (!$this->isPlatformEnabled($platform)) {
                    continue;
                }

                $post = $this->createGamePost($game, $platform, $content);
                if ($post) {
                    $posts[] = $post;
                }
            }

            return $posts;
        } catch (Exception $e) {
            Log::error("Failed to share game {$game->id} to social media: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Share highlight to social media
     */
    public function shareHighlight(Highlight $highlight, array $platforms, array $content)
    {
        try {
            $posts = [];
            foreach ($platforms as $platform) {
                if (!$this->isPlatformEnabled($platform)) {
                    continue;
                }

                $post = $this->createHighlightPost($highlight, $platform, $content);
                if ($post) {
                    $posts[] = $post;
                }
            }

            return $posts;
        } catch (Exception $e) {
            Log::error("Failed to share highlight {$highlight->id} to social media: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Schedule social media posts
     */
    public function schedulePosts(array $posts, Carbon $scheduledTime)
    {
        try {
            $scheduledPosts = [];
            foreach ($posts as $post) {
                $scheduledPost = SocialMediaPost::create([
                    'platform' => $post['platform'],
                    'content' => $post['content'],
                    'media_url' => $post['media_url'] ?? null,
                    'scheduled_time' => $scheduledTime,
                    'status' => 'scheduled'
                ]);

                $scheduledPosts[] = $scheduledPost;
            }

            return $scheduledPosts;
        } catch (Exception $e) {
            Log::error('Failed to schedule social media posts: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Get social media post status
     */
    public function getPostStatus(SocialMediaPost $post)
    {
        try {
            $platform = $post->platform;
            $postId = $post->platform_post_id;

            if (!$postId) {
                return 'failed';
            }

            $status = $this->getPlatformPostStatus($platform, $postId);
            $post->update(['status' => $status]);

            return $status;
        } catch (Exception $e) {
            Log::error("Failed to get post status for post {$post->id}: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Delete social media post
     */
    public function deletePost(SocialMediaPost $post)
    {
        try {
            if ($post->platform_post_id) {
                $this->deletePlatformPost($post->platform, $post->platform_post_id);
            }

            $post->delete();
            return true;
        } catch (Exception $e) {
            Log::error("Failed to delete post {$post->id}: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Get available social media platforms
     */
    public function getAvailablePlatforms()
    {
        return array_filter($this->platforms, function ($platform) {
            return $platform['enabled'];
        });
    }

    /**
     * Check if platform is enabled
     */
    protected function isPlatformEnabled(string $platform): bool
    {
        return isset($this->platforms[$platform]) && $this->platforms[$platform]['enabled'];
    }

    /**
     * Create game post for platform
     */
    protected function createGamePost(Game $game, string $platform, array $content)
    {
        // Implementation will be added later
        return null;
    }

    /**
     * Create highlight post for platform
     */
    protected function createHighlightPost(Highlight $highlight, string $platform, array $content)
    {
        // Implementation will be added later
        return null;
    }

    /**
     * Get platform post status
     */
    protected function getPlatformPostStatus(string $platform, string $postId)
    {
        // Implementation will be added later
        return 'unknown';
    }

    /**
     * Delete platform post
     */
    protected function deletePlatformPost(string $platform, string $postId)
    {
        // Implementation will be added later
    }

    public function createPost(Game $game, Highlight $highlight, array $platforms, array $content = [])
    {
        $posts = [];
        foreach ($platforms as $platform) {
            $post = SocialMediaPost::create([
                'game_id' => $game->id,
                'highlight_id' => $highlight->id,
                'platform' => $platform,
                'status' => 'pending',
                'content' => $content[$platform] ?? $this->generateDefaultContent($game, $highlight),
                'media_urls' => $this->prepareMediaUrls($highlight),
                'scheduled_for' => now()->addMinutes(5) // Default delay for processing
            ]);
            $posts[] = $post;
        }
        return $posts;
    }

    protected function generateDefaultContent(Game $game, Highlight $highlight)
    {
        return sprintf(
            "🏀 %s vs %s\n\n%s\n\n#Basketball #Sports #Highlights",
            $game->homeTeam->name,
            $game->awayTeam->name,
            $highlight->description
        );
    }

    protected function prepareMediaUrls(Highlight $highlight)
    {
        return [
            'video' => $highlight->video_url,
            'thumbnail' => $highlight->thumbnail_url
        ];
    }

    public function processPendingPosts()
    {
        $pendingPosts = SocialMediaPost::pending()
            ->where('scheduled_for', '<=', now())
            ->get();

        foreach ($pendingPosts as $post) {
            try {
                $this->processPost($post);
            } catch (\Exception $e) {
                Log::error("Failed to process social media post: {$e->getMessage()}", [
                    'post_id' => $post->id,
                    'platform' => $post->platform
                ]);
                $post->markAsFailed($e->getMessage());
            }
        }
    }

    protected function processPost(SocialMediaPost $post)
    {
        $post->markAsProcessing();

        switch ($post->platform) {
            case 'facebook':
                $this->postToFacebook($post);
                break;
            case 'twitter':
                $this->postToTwitter($post);
                break;
            case 'youtube':
                $this->postToYouTube($post);
                break;
            default:
                throw new \Exception("Unsupported platform: {$post->platform}");
        }
    }

    protected function postToFacebook(SocialMediaPost $post)
    {
        $data = [
            'message' => $post->content,
            'source' => $this->downloadVideo($post->getMediaUrl('video')),
            'privacy' => ['value' => 'PUBLIC']
        ];

        $response = $this->facebook->post("/{$this->config['facebook']['page_id']}/videos", $data);
        $post->markAsPublished($response->getGraphNode()->getId());
    }

    protected function postToTwitter(SocialMediaPost $post)
    {
        // Upload media first
        $media = $this->twitter->upload('media/upload', [
            'media' => $this->downloadVideo($post->getMediaUrl('video')),
            'media_type' => 'video/mp4'
        ]);

        // Create tweet with media
        $tweet = $this->twitter->post('tweets', [
            'text' => $post->content,
            'media' => ['media_ids' => [$media->media_id_string]]
        ]);

        $post->markAsPublished($tweet->data->id);
    }

    protected function postToYouTube(SocialMediaPost $post)
    {
        $snippet = new \Google_Service_YouTube_VideoSnippet([
            'title' => $post->game->homeTeam->name . ' vs ' . $post->game->awayTeam->name,
            'description' => $post->content,
            'tags' => ['basketball', 'sports', 'highlights'],
            'categoryId' => '17' // Sports category
        ]);

        $status = new \Google_Service_YouTube_VideoStatus([
            'privacyStatus' => 'public'
        ]);

        $video = new \Google_Service_YouTube_Video([
            'snippet' => $snippet,
            'status' => $status
        ]);

        $response = $this->youtube->videos->insert(
            'snippet,status',
            $video,
            [
                'data' => file_get_contents($this->downloadVideo($post->getMediaUrl('video'))),
                'mimeType' => 'video/mp4',
                'uploadType' => 'multipart'
            ]
        );

        $post->markAsPublished($response->getId());
    }

    protected function downloadVideo($url)
    {
        $tempPath = storage_path('app/temp/' . uniqid() . '.mp4');
        Storage::makeDirectory('temp');
        
        file_put_contents($tempPath, file_get_contents($url));
        return $tempPath;
    }

    public function cleanupTempFiles()
    {
        $files = Storage::files('temp');
        foreach ($files as $file) {
            if (Storage::lastModified($file) < now()->subHours(1)->timestamp) {
                Storage::delete($file);
            }
        }
    }
} 