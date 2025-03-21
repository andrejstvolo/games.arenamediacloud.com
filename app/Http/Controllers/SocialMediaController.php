<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Models\Highlight;
use App\Models\SocialMediaPost;
use App\Services\SocialMediaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Exception;
use Carbon\Carbon;

class SocialMediaController extends Controller
{
    protected $socialMediaService;

    public function __construct(SocialMediaService $socialMediaService)
    {
        $this->socialMediaService = $socialMediaService;
    }

    /**
     * Share game content to social media
     */
    public function shareGame(Request $request, Game $game)
    {
        try {
            $this->authorize('shareGame', $game);
            
            $request->validate([
                'platforms' => 'required|array',
                'platforms.*' => 'required|string|in:facebook,twitter,instagram,youtube',
                'content' => 'required|array',
                'content.text' => 'required|string',
                'content.media' => 'nullable|array',
                'content.media.*' => 'required|string|url',
                'scheduled_time' => 'nullable|date|after:now'
            ]);
            
            $posts = $this->socialMediaService->shareGame(
                $game,
                $request->platforms,
                $request->content
            );
            
            if ($request->scheduled_time) {
                $posts = $this->socialMediaService->schedulePosts(
                    $posts,
                    Carbon::parse($request->scheduled_time)
                );
            }
            
            return response()->json([
                'success' => true,
                'data' => $posts
            ]);
        } catch (Exception $e) {
            Log::error("Failed to share game {$game->id} to social media: " . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to share game content',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Share highlight to social media
     */
    public function shareHighlight(Request $request, Highlight $highlight)
    {
        try {
            $this->authorize('shareHighlight', $highlight);
            
            $request->validate([
                'platforms' => 'required|array',
                'platforms.*' => 'required|string|in:facebook,twitter,instagram,youtube',
                'content' => 'required|array',
                'content.text' => 'required|string',
                'content.media' => 'nullable|array',
                'content.media.*' => 'required|string|url',
                'scheduled_time' => 'nullable|date|after:now'
            ]);
            
            $posts = $this->socialMediaService->shareHighlight(
                $highlight,
                $request->platforms,
                $request->content
            );
            
            if ($request->scheduled_time) {
                $posts = $this->socialMediaService->schedulePosts(
                    $posts,
                    Carbon::parse($request->scheduled_time)
                );
            }
            
            return response()->json([
                'success' => true,
                'data' => $posts
            ]);
        } catch (Exception $e) {
            Log::error("Failed to share highlight {$highlight->id} to social media: " . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to share highlight',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get social media post status
     */
    public function getPostStatus(Request $request, SocialMediaPost $post)
    {
        try {
            $this->authorize('viewPost', $post);
            
            $status = $this->socialMediaService->getPostStatus($post);
            
            return response()->json([
                'success' => true,
                'data' => [
                    'post_id' => $post->id,
                    'platform' => $post->platform,
                    'status' => $status
                ]
            ]);
        } catch (Exception $e) {
            Log::error("Failed to get post status for post {$post->id}: " . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to get post status',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete social media post
     */
    public function deletePost(Request $request, SocialMediaPost $post)
    {
        try {
            $this->authorize('deletePost', $post);
            
            $this->socialMediaService->deletePost($post);
            
            return response()->json([
                'success' => true,
                'message' => 'Post deleted successfully'
            ]);
        } catch (Exception $e) {
            Log::error("Failed to delete post {$post->id}: " . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete post',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get available social media platforms
     */
    public function getPlatforms(Request $request)
    {
        try {
            $platforms = $this->socialMediaService->getAvailablePlatforms();
            
            return response()->json([
                'success' => true,
                'data' => $platforms
            ]);
        } catch (Exception $e) {
            Log::error('Failed to get available platforms: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to get available platforms',
                'error' => $e->getMessage()
            ], 500);
        }
    }
} 