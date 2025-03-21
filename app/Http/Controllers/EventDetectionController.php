<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Services\EventDetectionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class EventDetectionController extends Controller
{
    protected $eventDetectionService;

    public function __construct(EventDetectionService $eventDetectionService)
    {
        $this->eventDetectionService = $eventDetectionService;
    }

    /**
     * Start event detection for a game
     */
    public function start(Request $request, Game $game)
    {
        try {
            $this->authorize('manageEventDetection', $game);
            
            $result = $this->eventDetectionService->startDetection($game);
            
            return response()->json([
                'message' => 'Event detection started successfully',
                'data' => $result
            ]);
        } catch (Exception $e) {
            Log::error("Failed to start event detection for game {$game->id}: " . $e->getMessage());
            
            return response()->json([
                'message' => 'Failed to start event detection',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Stop event detection for a game
     */
    public function stop(Request $request, Game $game)
    {
        try {
            $this->authorize('manageEventDetection', $game);
            
            $result = $this->eventDetectionService->stopDetection($game);
            
            return response()->json([
                'message' => 'Event detection stopped successfully',
                'data' => $result
            ]);
        } catch (Exception $e) {
            Log::error("Failed to stop event detection for game {$game->id}: " . $e->getMessage());
            
            return response()->json([
                'message' => 'Failed to stop event detection',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get event detection status for a game
     */
    public function status(Request $request, Game $game)
    {
        try {
            $this->authorize('viewEventDetection', $game);
            
            $status = $this->eventDetectionService->getDetectionStatus($game);
            
            return response()->json([
                'data' => $status
            ]);
        } catch (Exception $e) {
            Log::error("Failed to get event detection status for game {$game->id}: " . $e->getMessage());
            
            return response()->json([
                'message' => 'Failed to get event detection status',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Handle webhook for detected events
     */
    public function handleDetectedEvent(Request $request)
    {
        try {
            $data = $request->validate([
                'game_id' => 'required|exists:games,id',
                'event_type' => 'required|string',
                'description' => 'required|string',
                'event_data' => 'array',
                'period' => 'nullable|integer',
                'is_highlight' => 'boolean',
                'confidence' => 'required|numeric',
                'detection_data' => 'array'
            ]);
            
            $event = $this->eventDetectionService->handleDetectedEvent($data);
            
            if (!$event) {
                throw new Exception('Failed to process detected event');
            }
            
            return response()->json([
                'message' => 'Event processed successfully',
                'data' => $event
            ]);
        } catch (Exception $e) {
            Log::error('Failed to handle detected event: ' . $e->getMessage());
            
            return response()->json([
                'message' => 'Failed to process event',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Handle webhook for detection failures
     */
    public function handleDetectionFailed(Request $request)
    {
        try {
            $data = $request->validate([
                'game_id' => 'required|exists:games,id',
                'error' => 'required|string'
            ]);
            
            $result = $this->eventDetectionService->handleDetectionFailed($data);
            
            if (!$result) {
                throw new Exception('Failed to handle detection failure');
            }
            
            return response()->json([
                'message' => 'Detection failure handled successfully'
            ]);
        } catch (Exception $e) {
            Log::error('Failed to handle detection failure: ' . $e->getMessage());
            
            return response()->json([
                'message' => 'Failed to handle detection failure',
                'error' => $e->getMessage()
            ], 500);
        }
    }
} 