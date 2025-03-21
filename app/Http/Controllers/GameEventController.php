<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Models\GameEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class GameEventController extends Controller
{
    /**
     * Display a listing of events for a game
     */
    public function index(Game $game, Request $request)
    {
        $query = $game->events();

        // Apply type filter
        if ($request->has('type')) {
            $query->where('type', $request->type);
        }

        // Apply highlight filter
        if ($request->has('highlights')) {
            $query->where('is_highlight', true);
        }

        // Apply period filter
        if ($request->has('period')) {
            $query->where('period', $request->period);
        }

        // Apply time range filter
        if ($request->has('start_time')) {
            $query->where('timestamp', '>=', $request->start_time);
        }
        if ($request->has('end_time')) {
            $query->where('timestamp', '<=', $request->end_time);
        }

        $events = $query->orderBy('timestamp', 'desc')->paginate(50);

        return view('game_events.index', compact('game', 'events'));
    }

    /**
     * Store a newly created event
     */
    public function store(Game $game, Request $request)
    {
        $validator = Validator::make($request->all(), [
            'type' => 'required|string',
            'description' => 'required|string',
            'data' => 'nullable|array',
            'period' => 'required|integer|min:1',
            'is_highlight' => 'boolean',
            'clip_url' => 'nullable|url',
            'metadata' => 'nullable|array'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            if ($game->status !== 'live') {
                throw new \Exception('Cannot create events for non-live games');
            }

            $event = GameEvent::createEvent(
                $game->id,
                $request->type,
                $request->description,
                $request->data ?? [],
                [
                    'period' => $request->period,
                    'is_highlight' => $request->is_highlight ?? false,
                    'clip_url' => $request->clip_url,
                    'metadata' => $request->metadata
                ]
            );

            // Clear game cache
            Cache::forget("game.{$game->id}.data");

            return response()->json([
                'success' => true,
                'message' => 'Event created successfully',
                'event' => $event
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to create game event: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to create event: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified event
     */
    public function show(Game $game, GameEvent $event)
    {
        if ($event->game_id !== $game->id) {
            abort(404);
        }

        return view('game_events.show', compact('game', 'event'));
    }

    /**
     * Update the specified event
     */
    public function update(Game $game, GameEvent $event, Request $request)
    {
        if ($event->game_id !== $game->id) {
            abort(404);
        }

        $validator = Validator::make($request->all(), [
            'description' => 'required|string',
            'data' => 'nullable|array',
            'is_highlight' => 'boolean',
            'clip_url' => 'nullable|url',
            'metadata' => 'nullable|array'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $event->update($request->all());

            // Clear game cache
            Cache::forget("game.{$game->id}.data");

            return response()->json([
                'success' => true,
                'message' => 'Event updated successfully',
                'event' => $event
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to update game event: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to update event'
            ], 500);
        }
    }

    /**
     * Remove the specified event
     */
    public function destroy(Game $game, GameEvent $event)
    {
        if ($event->game_id !== $game->id) {
            abort(404);
        }

        try {
            $event->delete();

            // Clear game cache
            Cache::forget("game.{$game->id}.data");

            return response()->json([
                'success' => true,
                'message' => 'Event deleted successfully'
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to delete game event: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete event'
            ], 500);
        }
    }

    /**
     * Get highlights for a game
     */
    public function highlights(Game $game)
    {
        $highlights = $game->events()
            ->where('is_highlight', true)
            ->orderBy('timestamp', 'desc')
            ->get();

        return view('game_events.highlights', compact('game', 'highlights'));
    }

    /**
     * Toggle highlight status for an event
     */
    public function toggleHighlight(Game $game, GameEvent $event)
    {
        if ($event->game_id !== $game->id) {
            abort(404);
        }

        try {
            $event->update([
                'is_highlight' => !$event->is_highlight
            ]);

            // Clear game cache
            Cache::forget("game.{$game->id}.data");

            return response()->json([
                'success' => true,
                'message' => 'Highlight status toggled successfully',
                'is_highlight' => $event->is_highlight
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to toggle highlight status: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to toggle highlight status'
            ], 500);
        }
    }

    /**
     * Get events by period
     */
    public function period(Game $game, $period)
    {
        $events = $game->events()
            ->where('period', $period)
            ->orderBy('timestamp')
            ->get();

        return view('game_events.period', compact('game', 'events', 'period'));
    }

    /**
     * Export game events
     */
    public function export(Game $game)
    {
        try {
            $events = $game->events()
                ->orderBy('timestamp')
                ->get()
                ->map(function ($event) {
                    return [
                        'type' => $event->type,
                        'description' => $event->description,
                        'timestamp' => $event->timestamp->format('Y-m-d H:i:s'),
                        'period' => $event->period,
                        'data' => $event->data,
                        'is_highlight' => $event->is_highlight,
                        'clip_url' => $event->clip_url,
                        'metadata' => $event->metadata
                    ];
                });

            $filename = "game_{$game->id}_events_" . now()->format('Y-m-d') . '.json';
            
            return response()->json($events)
                ->header('Content-Disposition', "attachment; filename={$filename}");
        } catch (\Exception $e) {
            Log::error('Failed to export game events: ' . $e->getMessage());
            return redirect()
                ->route('games.events.index', $game)
                ->with('error', 'Failed to export events. Please try again.');
        }
    }
} 