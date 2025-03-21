<?php

namespace App\Http\Controllers;

use App\Models\Advertisement;
use App\Models\Game;
use App\Models\League;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class AdvertisementController extends Controller
{
    /**
     * Display a listing of advertisements
     */
    public function index(Request $request)
    {
        $query = Advertisement::query();

        // Apply league filter
        if ($request->has('league_id')) {
            $query->where('league_id', $request->league_id);
        }

        // Apply type filter
        if ($request->has('type')) {
            $query->where('type', $request->type);
        }

        // Apply status filter
        if ($request->has('status')) {
            switch ($request->status) {
                case 'active':
                    $query->active();
                    break;
                case 'pending':
                    $query->where('start_date', '>', now());
                    break;
                case 'expired':
                    $query->where('end_date', '<', now());
                    break;
                case 'inactive':
                    $query->where('is_active', false);
                    break;
            }
        }

        // Apply search
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('media_url', 'like', "%{$search}%");
            });
        }

        // Include relationships
        $query->with('league');

        // Apply sorting
        $sortField = $request->get('sort', 'created_at');
        $sortDirection = $request->get('direction', 'desc');
        $query->orderBy($sortField, $sortDirection);

        $advertisements = $query->paginate(15);

        return view('advertisements.index', compact('advertisements'));
    }

    /**
     * Show the form for creating a new advertisement
     */
    public function create(Request $request)
    {
        $leagues = League::all();
        $league = $request->has('league_id') ? League::find($request->league_id) : null;
        $types = Advertisement::TYPES;

        return view('advertisements.create', compact('leagues', 'league', 'types'));
    }

    /**
     * Store a newly created advertisement
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'league_id' => 'required|exists:leagues,id',
            'name' => 'required|string|max:255',
            'type' => 'required|string|in:' . implode(',', Advertisement::TYPES),
            'media_url' => 'required|url',
            'click_url' => 'nullable|url',
            'dimensions' => 'nullable|array',
            'duration' => 'required|integer|min:1',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after:start_date',
            'is_active' => 'boolean',
            'targeting' => 'nullable|array',
            'schedule' => 'nullable|array'
        ]);

        if ($validator->fails()) {
            return redirect()
                ->route('advertisements.create')
                ->withErrors($validator)
                ->withInput();
        }

        try {
            $advertisement = Advertisement::create(array_merge(
                $request->all(),
                [
                    'impressions' => 0,
                    'clicks' => 0
                ]
            ));

            return redirect()
                ->route('advertisements.show', $advertisement)
                ->with('success', 'Advertisement created successfully.');
        } catch (\Exception $e) {
            Log::error('Failed to create advertisement: ' . $e->getMessage());
            return redirect()
                ->route('advertisements.create')
                ->with('error', 'Failed to create advertisement. Please try again.');
        }
    }

    /**
     * Display the specified advertisement
     */
    public function show(Advertisement $advertisement)
    {
        // Get performance metrics
        $metrics = [
            'impressions' => $advertisement->impressions,
            'clicks' => $advertisement->clicks,
            'click_through_rate' => $advertisement->click_through_rate,
            'scheduled_games' => $advertisement->games()->count(),
            'active_schedules' => $advertisement->games()
                ->where('status', 'scheduled')
                ->count()
        ];

        return view('advertisements.show', compact('advertisement', 'metrics'));
    }

    /**
     * Show the form for editing the specified advertisement
     */
    public function edit(Advertisement $advertisement)
    {
        $leagues = League::all();
        $types = Advertisement::TYPES;
        return view('advertisements.edit', compact('advertisement', 'leagues', 'types'));
    }

    /**
     * Update the specified advertisement
     */
    public function update(Request $request, Advertisement $advertisement)
    {
        $validator = Validator::make($request->all(), [
            'league_id' => 'required|exists:leagues,id',
            'name' => 'required|string|max:255',
            'type' => 'required|string|in:' . implode(',', Advertisement::TYPES),
            'media_url' => 'required|url',
            'click_url' => 'nullable|url',
            'dimensions' => 'nullable|array',
            'duration' => 'required|integer|min:1',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after:start_date',
            'is_active' => 'boolean',
            'targeting' => 'nullable|array',
            'schedule' => 'nullable|array'
        ]);

        if ($validator->fails()) {
            return redirect()
                ->route('advertisements.edit', $advertisement)
                ->withErrors($validator)
                ->withInput();
        }

        try {
            $advertisement->update($request->all());

            return redirect()
                ->route('advertisements.show', $advertisement)
                ->with('success', 'Advertisement updated successfully.');
        } catch (\Exception $e) {
            Log::error('Failed to update advertisement: ' . $e->getMessage());
            return redirect()
                ->route('advertisements.edit', $advertisement)
                ->with('error', 'Failed to update advertisement. Please try again.');
        }
    }

    /**
     * Remove the specified advertisement
     */
    public function destroy(Advertisement $advertisement)
    {
        try {
            // This will use soft deletes
            $advertisement->delete();

            return redirect()
                ->route('advertisements.index')
                ->with('success', 'Advertisement deleted successfully.');
        } catch (\Exception $e) {
            Log::error('Failed to delete advertisement: ' . $e->getMessage());
            return redirect()
                ->route('advertisements.show', $advertisement)
                ->with('error', 'Failed to delete advertisement. Please try again.');
        }
    }

    /**
     * Schedule advertisement for a game
     */
    public function scheduleForGame(Advertisement $advertisement, Game $game, Request $request)
    {
        $validator = Validator::make($request->all(), [
            'scheduled_time' => 'required|date',
            'duration' => 'nullable|integer|min:1'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            if (!$advertisement->isActive()) {
                throw new \Exception('Advertisement is not active');
            }

            $advertisement->scheduleForGame(
                $game,
                $request->scheduled_time,
                $request->duration
            );

            return response()->json([
                'success' => true,
                'message' => 'Advertisement scheduled successfully'
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to schedule advertisement: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to schedule advertisement: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Record an impression
     */
    public function recordImpression(Advertisement $advertisement)
    {
        try {
            $advertisement->recordImpression();

            return response()->json([
                'success' => true,
                'impressions' => $advertisement->impressions
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to record impression: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to record impression'
            ], 500);
        }
    }

    /**
     * Record a click
     */
    public function recordClick(Advertisement $advertisement)
    {
        try {
            $advertisement->recordClick();

            return response()->json([
                'success' => true,
                'clicks' => $advertisement->clicks,
                'click_through_rate' => $advertisement->click_through_rate
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to record click: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to record click'
            ], 500);
        }
    }

    /**
     * Get advertisement performance metrics
     */
    public function metrics(Advertisement $advertisement)
    {
        $metrics = [
            'impressions' => $advertisement->impressions,
            'clicks' => $advertisement->clicks,
            'click_through_rate' => $advertisement->click_through_rate,
            'scheduled_games' => $advertisement->games()->count(),
            'active_schedules' => $advertisement->games()
                ->where('status', 'scheduled')
                ->count(),
            'game_metrics' => $advertisement->games()
                ->select('games.id', 'games.start_time', DB::raw('COUNT(*) as shows'))
                ->join('advertisement_game', 'games.id', '=', 'advertisement_game.game_id')
                ->groupBy('games.id', 'games.start_time')
                ->get()
        ];

        return view('advertisements.metrics', compact('advertisement', 'metrics'));
    }

    /**
     * Export advertisement data
     */
    public function export(Advertisement $advertisement)
    {
        try {
            $data = [
                'advertisement' => $advertisement->toArray(),
                'metrics' => [
                    'impressions' => $advertisement->impressions,
                    'clicks' => $advertisement->clicks,
                    'click_through_rate' => $advertisement->click_through_rate
                ],
                'schedules' => $advertisement->games()
                    ->with(['league', 'homeTeam', 'awayTeam'])
                    ->get()
                    ->map(function ($game) {
                        return [
                            'game_id' => $game->id,
                            'league' => $game->league->name,
                            'teams' => $game->homeTeam->name . ' vs ' . $game->awayTeam->name,
                            'start_time' => $game->start_time->format('Y-m-d H:i:s'),
                            'status' => $game->status,
                            'scheduled_time' => $game->pivot->scheduled_time,
                            'duration' => $game->pivot->duration
                        ];
                    })
            ];

            $filename = "advertisement_{$advertisement->id}_data_" . now()->format('Y-m-d') . '.json';
            
            return response()->json($data)
                ->header('Content-Disposition', "attachment; filename={$filename}");
        } catch (\Exception $e) {
            Log::error('Failed to export advertisement data: ' . $e->getMessage());
            return redirect()
                ->route('advertisements.show', $advertisement)
                ->with('error', 'Failed to export data. Please try again.');
        }
    }
} 