<?php

namespace App\Http\Controllers;

use App\Models\League;
use App\Services\FibaApiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class LeagueController extends Controller
{
    protected $fibaApi;

    public function __construct(FibaApiService $fibaApi)
    {
        $this->fibaApi = $fibaApi;
    }

    /**
     * Display a listing of leagues
     */
    public function index(Request $request)
    {
        $query = League::query();

        // Apply filters
        if ($request->has('sport_type')) {
            $query->where('sport_type', $request->sport_type);
        }
        if ($request->has('country')) {
            $query->where('country', $request->country);
        }

        // Apply search
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('display_name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $leagues = $query->paginate(10);

        return view('leagues.index', compact('leagues'));
    }

    /**
     * Show the form for creating a new league
     */
    public function create()
    {
        return view('leagues.create');
    }

    /**
     * Store a newly created league
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255|unique:leagues',
            'display_name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'sport_type' => 'required|string',
            'country' => 'required|string',
            'timezone' => 'required|string',
            'logo_url' => 'nullable|url',
            'external_id' => 'nullable|string|unique:leagues',
            'broadcast_settings' => 'nullable|array',
            'ad_settings' => 'nullable|array',
            'integration_settings' => 'nullable|array'
        ]);

        if ($validator->fails()) {
            return redirect()
                ->route('leagues.create')
                ->withErrors($validator)
                ->withInput();
        }

        try {
            $league = League::create($request->all());

            // If FIBA API key is provided, sync league data
            if (!empty($league->integration_settings['fiba_api_key'])) {
                $this->fibaApi->syncLeagueData($league);
            }

            return redirect()
                ->route('leagues.show', $league)
                ->with('success', 'League created successfully.');
        } catch (\Exception $e) {
            Log::error('Failed to create league: ' . $e->getMessage());
            return redirect()
                ->route('leagues.create')
                ->with('error', 'Failed to create league. Please try again.');
        }
    }

    /**
     * Display the specified league
     */
    public function show(League $league)
    {
        // Get cached statistics or compute them
        $statistics = Cache::remember("league.{$league->id}.stats", 3600, function () use ($league) {
            return [
                'total_teams' => $league->teams()->count(),
                'total_games' => $league->games()->count(),
                'live_games' => $league->activeGames()->count(),
                'upcoming_games' => $league->upcomingGames()->count(),
                'total_events' => $league->gameEvents()->count(),
                'total_highlights' => $league->gameEvents()->where('is_highlight', true)->count()
            ];
        });

        return view('leagues.show', compact('league', 'statistics'));
    }

    /**
     * Show the form for editing the specified league
     */
    public function edit(League $league)
    {
        return view('leagues.edit', compact('league'));
    }

    /**
     * Update the specified league
     */
    public function update(Request $request, League $league)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255|unique:leagues,name,' . $league->id,
            'display_name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'sport_type' => 'required|string',
            'country' => 'required|string',
            'timezone' => 'required|string',
            'logo_url' => 'nullable|url',
            'external_id' => 'nullable|string|unique:leagues,external_id,' . $league->id,
            'broadcast_settings' => 'nullable|array',
            'ad_settings' => 'nullable|array',
            'integration_settings' => 'nullable|array'
        ]);

        if ($validator->fails()) {
            return redirect()
                ->route('leagues.edit', $league)
                ->withErrors($validator)
                ->withInput();
        }

        try {
            $league->update($request->all());

            // Clear cached statistics
            Cache::forget("league.{$league->id}.stats");

            return redirect()
                ->route('leagues.show', $league)
                ->with('success', 'League updated successfully.');
        } catch (\Exception $e) {
            Log::error('Failed to update league: ' . $e->getMessage());
            return redirect()
                ->route('leagues.edit', $league)
                ->with('error', 'Failed to update league. Please try again.');
        }
    }

    /**
     * Remove the specified league
     */
    public function destroy(League $league)
    {
        try {
            // This will use soft deletes
            $league->delete();

            // Clear cached statistics
            Cache::forget("league.{$league->id}.stats");

            return redirect()
                ->route('leagues.index')
                ->with('success', 'League deleted successfully.');
        } catch (\Exception $e) {
            Log::error('Failed to delete league: ' . $e->getMessage());
            return redirect()
                ->route('leagues.show', $league)
                ->with('error', 'Failed to delete league. Please try again.');
        }
    }

    /**
     * Sync league data with FIBA API
     */
    public function sync(League $league)
    {
        try {
            if (empty($league->integration_settings['fiba_api_key'])) {
                return redirect()
                    ->route('leagues.show', $league)
                    ->with('error', 'FIBA API key not configured.');
            }

            $this->fibaApi->syncLeagueData($league);

            // Clear cached statistics
            Cache::forget("league.{$league->id}.stats");

            return redirect()
                ->route('leagues.show', $league)
                ->with('success', 'League data synced successfully.');
        } catch (\Exception $e) {
            Log::error('Failed to sync league data: ' . $e->getMessage());
            return redirect()
                ->route('leagues.show', $league)
                ->with('error', 'Failed to sync league data. Please try again.');
        }
    }

    /**
     * Export league statistics
     */
    public function export(League $league)
    {
        try {
            $statistics = [
                'league_info' => $league->toArray(),
                'teams' => $league->teams()->with(['homeGames', 'awayGames'])->get(),
                'games' => $league->games()->with(['events'])->get(),
                'events' => $league->gameEvents()->get(),
                'advertisements' => $league->advertisements()->get()
            ];

            $filename = "league_{$league->id}_stats_" . now()->format('Y-m-d') . '.json';
            
            return response()->json($statistics)
                ->header('Content-Disposition', "attachment; filename={$filename}");
        } catch (\Exception $e) {
            Log::error('Failed to export league statistics: ' . $e->getMessage());
            return redirect()
                ->route('leagues.show', $league)
                ->with('error', 'Failed to export statistics. Please try again.');
        }
    }
} 