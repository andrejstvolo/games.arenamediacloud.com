<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Game;
use App\Models\Highlight;
use App\Models\SocialMediaPost;
use App\Services\SocialMediaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class SocialMediaController extends Controller
{
    protected $socialMediaService;

    public function __construct(SocialMediaService $socialMediaService)
    {
        $this->socialMediaService = $socialMediaService;
    }

    public function createPost(Request $request, Game $game, Highlight $highlight)
    {
        $request->validate([
            'platforms' => 'required|array',
            'platforms.*' => 'required|in:facebook,twitter,youtube',
            'content' => 'nullable|array',
            'content.*' => 'nullable|string|max:1000',
            'scheduled_for' => 'nullable|date|after:now'
        ]);

        try {
            $posts = $this->socialMediaService->createPost(
                $game,
                $highlight,
                $request->platforms,
                $request->content
            );

            return response()->json([
                'message' => 'Social media posts created successfully',
                'data' => $posts
            ], 201);
        } catch (\Exception $e) {
            Log::error('Failed to create social media posts: ' . $e->getMessage());
            return response()->json([
                'message' => 'Failed to create social media posts',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function getPosts(Game $game)
    {
        $posts = SocialMediaPost::where('game_id', $game->id)
            ->with(['highlight'])
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return response()->json([
            'data' => $posts
        ]);
    }

    public function getPostStatus(SocialMediaPost $post)
    {
        return response()->json([
            'data' => $post
        ]);
    }

    public function reschedulePost(Request $request, SocialMediaPost $post)
    {
        $request->validate([
            'scheduled_for' => 'required|date|after:now'
        ]);

        try {
            $post->reschedule($request->scheduled_for);
            return response()->json([
                'message' => 'Post rescheduled successfully',
                'data' => $post
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to reschedule post: ' . $e->getMessage());
            return response()->json([
                'message' => 'Failed to reschedule post',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function deletePost(SocialMediaPost $post)
    {
        try {
            $post->delete();
            return response()->json([
                'message' => 'Post deleted successfully'
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to delete post: ' . $e->getMessage());
            return response()->json([
                'message' => 'Failed to delete post',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function getPlatformStats(Game $game)
    {
        $stats = SocialMediaPost::where('game_id', $game->id)
            ->selectRaw('platform, COUNT(*) as total_posts, 
                        SUM(CASE WHEN status = "published" THEN 1 ELSE 0 END) as published_posts,
                        SUM(CASE WHEN status = "failed" THEN 1 ELSE 0 END) as failed_posts')
            ->groupBy('platform')
            ->get();

        return response()->json([
            'data' => $stats
        ]);
    }
} 