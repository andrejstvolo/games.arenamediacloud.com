<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Services\StreamingAdapter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Exception;

class StreamController extends Controller
{
    protected $streamingAdapter;

    public function __construct(StreamingAdapter $streamingAdapter)
    {
        $this->streamingAdapter = $streamingAdapter;
        $this->middleware(['auth', 'verified']);
    }

    /**
     * Start streaming for a game
     */
    public function startStream(Request $request, Game $game)
    {
        try {
            // Check if user has permission to manage streams
            $this->authorize('manageStream', $game);

            // Create the live stream
            $streamData = $this->streamingAdapter->createLiveStream($game);

            // Create ingest point based on source type
            $sourceType = $request->input('source_type', 'camera');
            $ingestData = $this->streamingAdapter->createIngestPoint($game, $sourceType);

            return response()->json([
                'message' => 'Stream started successfully',
                'stream' => $streamData,
                'ingest' => $ingestData
            ]);
        } catch (Exception $e) {
            Log::error("Failed to start stream for game {$game->id}: " . $e->getMessage());
            return response()->json([
                'error' => 'Failed to start stream',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Stop streaming for a game
     */
    public function stopStream(Game $game)
    {
        try {
            // Check if user has permission to manage streams
            $this->authorize('manageStream', $game);

            // Stop the stream
            $this->streamingAdapter->stopStream($game);

            // Stop all ingest points
            $this->streamingAdapter->stopIngest($game, 'camera');

            return response()->json([
                'message' => 'Stream stopped successfully'
            ]);
        } catch (Exception $e) {
            Log::error("Failed to stop stream for game {$game->id}: " . $e->getMessage());
            return response()->json([
                'error' => 'Failed to stop stream',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get stream status for a game
     */
    public function getStreamStatus(Game $game)
    {
        try {
            // Check if user has access to view the stream
            $this->authorize('viewStream', $game);

            $streamStatus = $this->streamingAdapter->getStreamStatus($game);
            $ingestStatus = $this->streamingAdapter->getIngestStatus($game, 'camera');

            return response()->json([
                'stream' => $streamStatus,
                'ingest' => $ingestStatus
            ]);
        } catch (Exception $e) {
            Log::error("Failed to get stream status for game {$game->id}: " . $e->getMessage());
            return response()->json([
                'error' => 'Failed to get stream status',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get stream URL with authentication token
     */
    public function getStreamUrl(Request $request, Game $game)
    {
        try {
            // Check if user has access to view the stream
            $this->authorize('viewStream', $game);

            // Check if user has valid access (subscription or pay-per-view)
            if (!$game->hasUserAccess($request->user())) {
                return response()->json([
                    'error' => 'Access denied',
                    'message' => 'You do not have access to this stream'
                ], 403);
            }

            // Get stream URL with token
            $token = $this->generateStreamToken($game, $request->user());
            $streamUrl = $game->getStreamingUrl();

            if (!$streamUrl) {
                return response()->json([
                    'error' => 'Stream not available',
                    'message' => 'The stream is not currently available'
                ], 404);
            }

            return response()->json([
                'url' => $streamUrl,
                'token' => $token,
                'qualities' => config('streaming.qualities'),
                'expires_at' => now()->addSeconds(config('streaming.token_lifetime'))
            ]);
        } catch (Exception $e) {
            Log::error("Failed to get stream URL for game {$game->id}: " . $e->getMessage());
            return response()->json([
                'error' => 'Failed to get stream URL',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Generate a secure streaming token
     */
    protected function generateStreamToken(Game $game, $user)
    {
        $token = hash('sha256', implode(':', [
            $game->id,
            $user->id,
            config('streaming.ant_media.key'),
            now()->timestamp
        ]));

        // Cache the token
        $cacheKey = config('streaming.cache.token_prefix') . $token;
        Cache::put($cacheKey, [
            'game_id' => $game->id,
            'user_id' => $user->id,
            'created_at' => now()->timestamp
        ], config('streaming.token_lifetime'));

        return $token;
    }

    /**
     * Stream the HLS playlist
     */
    public function streamPlaylist(Request $request, Game $game)
    {
        try {
            $user = Auth::user();
            $token = $request->query('token');

            // Validate the streaming token
            if (!$this->streamingAdapter->validateStreamToken($token, $game, $user)) {
                throw new \Exception('Invalid streaming token');
            }

            // Generate and return the HLS playlist
            $playlist = $this->streamingService->generateHlsPlaylist($game);

            return response($playlist)
                ->header('Content-Type', 'application/x-mpegURL')
                ->header('Access-Control-Allow-Origin', '*');
        } catch (\Exception $e) {
            Log::error('Failed to stream playlist: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to stream playlist'
            ], 403);
        }
    }

    /**
     * Stream a video segment
     */
    public function streamSegment(Request $request, Game $game, string $quality, string $segment)
    {
        try {
            $user = Auth::user();
            $token = $request->query('token');

            // Validate the streaming token
            if (!$this->streamingService->validateStreamToken($token, $game, $user)) {
                throw new \Exception('Invalid streaming token');
            }

            // Stream the video segment
            return new StreamedResponse(function () use ($game, $quality, $segment) {
                $segmentPath = storage_path("app/streams/games/{$game->id}/{$quality}/{$segment}");
                
                if (!file_exists($segmentPath)) {
                    throw new \Exception('Segment not found');
                }

                $handle = fopen($segmentPath, 'rb');
                while (!feof($handle)) {
                    echo fread($handle, 8192);
                    flush();
                }
                fclose($handle);
            }, 200, [
                'Content-Type' => 'video/MP2T',
                'Access-Control-Allow-Origin' => '*',
                'Cache-Control' => 'no-cache, no-store, must-revalidate'
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to stream segment: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to stream segment'
            ], 403);
        }
    }

    /**
     * Get stream health metrics
     */
    public function getHealth(Request $request, Game $game)
    {
        try {
            $health = $this->streamingService->getStreamHealth($game);
            return response()->json($health);
        } catch (\Exception $e) {
            Log::error('Failed to get stream health: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to get stream health'
            ], 500);
        }
    }

    /**
     * Start recording a game stream
     */
    public function startRecording(Request $request, Game $game)
    {
        try {
            $success = $this->streamingService->startRecording($game);
            
            if (!$success) {
                throw new \Exception('Failed to start recording');
            }

            return response()->json([
                'success' => true,
                'message' => 'Recording started successfully'
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to start recording: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to start recording'
            ], 500);
        }
    }

    /**
     * Stop recording a game stream
     */
    public function stopRecording(Request $request, Game $game)
    {
        try {
            $success = $this->streamingService->stopRecording($game);
            
            if (!$success) {
                throw new \Exception('Failed to stop recording');
            }

            return response()->json([
                'success' => true,
                'message' => 'Recording stopped successfully'
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to stop recording: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to stop recording'
            ], 500);
        }
    }
} 