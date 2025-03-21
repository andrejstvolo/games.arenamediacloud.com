<?php

namespace App\Http\Controllers;

use App\Models\Team;
use App\Models\League;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class TeamController extends Controller
{
    /**
     * Display a listing of teams
     */
    public function index(Request $request)
    {
        $query = Team::query();

        // Apply league filter
        if ($request->has('league_id')) {
            $query->where('league_id', $request->league_id);
        }

        // Apply country filter
        if ($request->has('country')) {
            $query->where('country', $request->country);
        }

        // Apply search
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('city', 'like', "%{$search}%");
            });
        }

        // Apply sorting
        $sortField = $request->get('sort', 'name');
        $sortDirection = $request->get('direction', 'asc');
        
        switch ($sortField) {
            case 'win_percentage':
                $query->orderByRaw('CASE WHEN (wins + losses) = 0 THEN 0 ELSE wins::float / (wins + losses) END ' . $sortDirection);
                break;
            case 'points_for':
                $query->orderBy('points_for', $sortDirection);
                break;
            case 'points_against':
                $query->orderBy('points_against', $sortDirection);
                break;
            default:
                $query->orderBy($sortField, $sortDirection);
        }

        $teams = $query->paginate(15);

        return view('teams.index', compact('teams'));
    }

    /**
     * Show the form for creating a new team
     */
    public function create(Request $request)
    {
        $leagues = League::all();
        $league = $request->has('league_id') ? League::find($request->league_id) : null;
        
        return view('teams.create', compact('leagues', 'league'));
    }

    /**
     * Store a newly created team
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'league_id' => 'required|exists:leagues,id',
            'name' => 'required|string|max:255',
            'city' => 'required|string|max:255',
            'country' => 'required|string|max:255',
            'venue' => 'nullable|string|max:255',
            'logo_url' => 'nullable|url',
            'external_id' => 'nullable|string|unique:teams',
            'settings' => 'nullable|array'
        ]);

        if ($validator->fails()) {
            return redirect()
                ->route('teams.create')
                ->withErrors($validator)
                ->withInput();
        }

        try {
            $team = Team::create($request->all());

            return redirect()
                ->route('teams.show', $team)
                ->with('success', 'Team created successfully.');
        } catch (\Exception $e) {
            Log::error('Failed to create team: ' . $e->getMessage());
            return redirect()
                ->route('teams.create')
                ->with('error', 'Failed to create team. Please try again.');
        }
    }

    /**
     * Display the specified team
     */
    public function show(Team $team)
    {
        // Get cached statistics or compute them
        $statistics = Cache::remember("team.{$team->id}.stats", 1800, function () use ($team) {
            $totalGames = $team->wins + $team->losses;
            
            return [
                'total_games' => $totalGames,
                'win_percentage' => $team->win_percentage,
                'average_points_for' => $team->average_points_for,
                'average_points_against' => $team->average_points_against,
                'point_differential' => $team->point_differential,
                'upcoming_games' => $team->upcomingGames()->count(),
                'home_games' => $team->homeGames()->count(),
                'away_games' => $team->awayGames()->count()
            ];
        });

        // Get recent games
        $recentGames = $team->games()
            ->where('status', 'finished')
            ->orderBy('end_time', 'desc')
            ->limit(5)
            ->get();

        // Get upcoming games
        $upcomingGames = $team->upcomingGames()
            ->limit(5)
            ->get();

        return view('teams.show', compact('team', 'statistics', 'recentGames', 'upcomingGames'));
    }

    /**
     * Show the form for editing the specified team
     */
    public function edit(Team $team)
    {
        $leagues = League::all();
        return view('teams.edit', compact('team', 'leagues'));
    }

    /**
     * Update the specified team
     */
    public function update(Request $request, Team $team)
    {
        $validator = Validator::make($request->all(), [
            'league_id' => 'required|exists:leagues,id',
            'name' => 'required|string|max:255',
            'city' => 'required|string|max:255',
            'country' => 'required|string|max:255',
            'venue' => 'nullable|string|max:255',
            'logo_url' => 'nullable|url',
            'external_id' => 'nullable|string|unique:teams,external_id,' . $team->id,
            'settings' => 'nullable|array'
        ]);

        if ($validator->fails()) {
            return redirect()
                ->route('teams.edit', $team)
                ->withErrors($validator)
                ->withInput();
        }

        try {
            $team->update($request->all());

            // Clear cached statistics
            Cache::forget("team.{$team->id}.stats");

            return redirect()
                ->route('teams.show', $team)
                ->with('success', 'Team updated successfully.');
        } catch (\Exception $e) {
            Log::error('Failed to update team: ' . $e->getMessage());
            return redirect()
                ->route('teams.edit', $team)
                ->with('error', 'Failed to update team. Please try again.');
        }
    }

    /**
     * Remove the specified team
     */
    public function destroy(Team $team)
    {
        try {
            // This will use soft deletes
            $team->delete();

            // Clear cached statistics
            Cache::forget("team.{$team->id}.stats");

            return redirect()
                ->route('teams.index')
                ->with('success', 'Team deleted successfully.');
        } catch (\Exception $e) {
            Log::error('Failed to delete team: ' . $e->getMessage());
            return redirect()
                ->route('teams.show', $team)
                ->with('error', 'Failed to delete team. Please try again.');
        }
    }

    /**
     * Display team statistics
     */
    public function statistics(Team $team)
    {
        $statistics = [
            'overall' => [
                'games_played' => $team->wins + $team->losses,
                'wins' => $team->wins,
                'losses' => $team->losses,
                'win_percentage' => $team->win_percentage,
                'points_for' => $team->points_for,
                'points_against' => $team->points_against,
                'point_differential' => $team->point_differential,
                'average_points_for' => $team->average_points_for,
                'average_points_against' => $team->average_points_against
            ],
            'home' => $this->getHomeAwayStats($team, 'home'),
            'away' => $this->getHomeAwayStats($team, 'away'),
            'recent_form' => $this->getRecentForm($team)
        ];

        return view('teams.statistics', compact('team', 'statistics'));
    }

    /**
     * Get home/away statistics for a team
     */
    private function getHomeAwayStats(Team $team, $type)
    {
        $games = $type === 'home' ? $team->homeGames() : $team->awayGames();
        $finishedGames = $games->where('status', 'finished')->get();
        
        $wins = 0;
        $losses = 0;
        $pointsFor = 0;
        $pointsAgainst = 0;

        foreach ($finishedGames as $game) {
            $isHome = $type === 'home';
            $teamScore = $isHome ? $game->home_score : $game->away_score;
            $opponentScore = $isHome ? $game->away_score : $game->home_score;
            
            if ($teamScore > $opponentScore) {
                $wins++;
            } else {
                $losses++;
            }
            
            $pointsFor += $teamScore;
            $pointsAgainst += $opponentScore;
        }

        $totalGames = $wins + $losses;
        
        return [
            'games_played' => $totalGames,
            'wins' => $wins,
            'losses' => $losses,
            'win_percentage' => $totalGames > 0 ? ($wins / $totalGames) : 0,
            'points_for' => $pointsFor,
            'points_against' => $pointsAgainst,
            'average_points_for' => $totalGames > 0 ? ($pointsFor / $totalGames) : 0,
            'average_points_against' => $totalGames > 0 ? ($pointsAgainst / $totalGames) : 0
        ];
    }

    /**
     * Get recent form (last 10 games)
     */
    private function getRecentForm(Team $team)
    {
        return $team->games()
            ->where('status', 'finished')
            ->orderBy('end_time', 'desc')
            ->limit(10)
            ->get()
            ->map(function ($game) use ($team) {
                $isHome = $game->home_team_id === $team->id;
                $teamScore = $isHome ? $game->home_score : $game->away_score;
                $opponentScore = $isHome ? $game->away_score : $game->home_score;
                $opponent = $isHome ? $game->awayTeam : $game->homeTeam;
                
                return [
                    'date' => $game->end_time->format('Y-m-d'),
                    'opponent' => $opponent->name,
                    'result' => $teamScore > $opponentScore ? 'W' : 'L',
                    'score' => "{$teamScore}-{$opponentScore}",
                    'venue' => $isHome ? 'home' : 'away'
                ];
            });
    }
} 