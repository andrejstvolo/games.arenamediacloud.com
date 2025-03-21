<?php

namespace App\Http\Controllers;

use App\Models\League;
use App\Models\Game;
use App\Services\FibaApiService;
use App\Services\BroadcastService;
use App\Services\OverlayService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Exception;

class LeagueDashboardController extends Controller
{
    private $fibaApi;
    private $broadcast;
    private $overlay;

    public function __construct(
        FibaApiService $fibaApi,
        BroadcastService $broadcast,
        OverlayService $overlay
    ) {
        $this->fibaApi = $fibaApi;
        $this->broadcast = $broadcast;
        $this->overlay = $overlay;
    }

    /**
     * Display league dashboard
     */
    public function show(League $league)
    {
        try {
            // Get league data from FIBA API
            $leagueData = $this->fibaApi->getLeague($league->external_id);
            
            // Get active and upcoming games
            $activeGames = Game::where('league_id', $league->id)
                ->where('status', 'live')
                ->with(['homeTeam', 'awayTeam'])
                ->get();
                
            $upcomingGames = Game::where('league_id', $league->id)
                ->where('status', 'scheduled')
                ->where('start_time', '>', now())
                ->with(['homeTeam', 'awayTeam'])
                ->orderBy('start_time')
                ->take(5)
                ->get();

            // Get league statistics
            $statistics = $this->getLeagueStatistics($league);

            return view('leagues.dashboard', [
                'league' => $league,
                'leagueData' => $leagueData,
                'activeGames' => $activeGames,
                'upcomingGames' => $upcomingGames,
                'statistics' => $statistics,
                'overlayTemplates' => $this->overlay->getTemplates()
            ]);
        } catch (Exception $e) {
            return back()->with('error', 'Failed to load league dashboard: ' . $e->getMessage());
        }
    }

    /**
     * Display league settings
     */
    public function settings(League $league)
    {
        return view('leagues.settings', [
            'league' => $league,
            'settings' => json_decode($league->settings, true)
        ]);
    }

    /**
     * Update league settings
     */
    public function updateSettings(Request $request, League $league)
    {
        try {
            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'sport_type' => 'required|string',
                'country' => 'nullable|string',
                'settings' => 'required|array'
            ]);

            $league->update($validated);

            return back()->with('success', 'League settings updated successfully');
        } catch (Exception $e) {
            return back()->with('error', 'Failed to update league settings: ' . $e->getMessage());
        }
    }

    /**
     * Display league teams
     */
    public function teams(League $league)
    {
        try {
            // Get teams data from FIBA API
            $teamsData = $this->fibaApi->getLeagueTeams($league->external_id);
            
            return view('leagues.teams', [
                'league' => $league,
                'teams' => $league->teams()->with(['homeGames', 'awayGames'])->get(),
                'teamsData' => $teamsData
            ]);
        } catch (Exception $e) {
            return back()->with('error', 'Failed to load league teams: ' . $e->getMessage());
        }
    }

    /**
     * Display league schedule
     */
    public function schedule(League $league)
    {
        try {
            // Get schedule from FIBA API
            $scheduleData = $this->fibaApi->getUpcomingGames($league->external_id);
            
            return view('leagues.schedule', [
                'league' => $league,
                'schedule' => $scheduleData,
                'games' => $league->games()
                    ->where('start_time', '>', now())
                    ->orderBy('start_time')
                    ->with(['homeTeam', 'awayTeam'])
                    ->paginate(20)
            ]);
        } catch (Exception $e) {
            return back()->with('error', 'Failed to load league schedule: ' . $e->getMessage());
        }
    }

    /**
     * Display league statistics
     */
    public function statistics(League $league)
    {
        try {
            $statistics = $this->getLeagueStatistics($league);
            
            return view('leagues.statistics', [
                'league' => $league,
                'statistics' => $statistics
            ]);
        } catch (Exception $e) {
            return back()->with('error', 'Failed to load league statistics: ' . $e->getMessage());
        }
    }

    /**
     * Get league statistics
     */
    private function getLeagueStatistics(League $league): array
    {
        $cacheKey = 'league_statistics_' . $league->id;
        
        return Cache::remember($cacheKey, 3600, function () use ($league) {
            $games = $league->games()
                ->with(['homeTeam', 'awayTeam'])
                ->where('status', 'finished')
                ->get();

            $totalGames = $games->count();
            $totalPoints = $games->sum(function ($game) {
                return $game->home_score + $game->away_score;
            });

            return [
                'total_games' => $totalGames,
                'average_points' => $totalGames > 0 ? round($totalPoints / $totalGames, 2) : 0,
                'highest_scoring_game' => $games->sortByDesc(function ($game) {
                    return $game->home_score + $game->away_score;
                })->first(),
                'most_wins' => $league->teams()
                    ->withCount(['homeGames as wins' => function ($query) {
                        $query->where('status', 'finished')
                            ->whereColumn('home_score', '>', 'away_score');
                    }])
                    ->orderByDesc('wins')
                    ->first(),
                'broadcast_stats' => [
                    'total_viewers' => $games->sum('analytics->total_viewers'),
                    'average_viewers' => $games->avg('analytics->average_viewers'),
                    'peak_viewers' => $games->max('analytics->peak_viewers')
                ]
            ];
        });
    }

    /**
     * Sync league data with FIBA API
     */
    public function sync(League $league)
    {
        try {
            if ($this->fibaApi->syncLeagueData($league->external_id)) {
                return back()->with('success', 'League data synchronized successfully');
            }
            
            throw new Exception('Failed to synchronize league data');
        } catch (Exception $e) {
            return back()->with('error', 'Sync failed: ' . $e->getMessage());
        }
    }
} 