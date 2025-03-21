<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Models\League;
use App\Models\Team;
use App\Models\GameEvent;
use App\Services\FibaApiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class GameController extends Controller
{
    protected $fibaApi;

    public function __construct(FibaApiService $fibaApi)
    {
        $this->fibaApi = $fibaApi;
    }

    /**
     * Display a listing of games
     */
    public function index(Request $request)
    {
        $query = Game::query();

        // Apply league filter
        if ($request->has('league_id')) {
            $query->where('league_id', $request->league_id);
        }

        // Apply team filter
        if ($request->has('team_id')) {
            $teamId = $request->team_id;
            $query->where(function ($q) use ($teamId) {
                $q->where('home_team_id', $teamId)
                  ->orWhere('away_team_id', $teamId);
            });
        }

        // Apply status filter
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Apply date range filter
        if ($request->has('start_date')) {
            $query->where('start_time', '>=', $request->start_date);
        }
        if ($request->has('end_date')) {
            $query->where('start_time', '<=', $request->end_date);
        }

        // Include relationships
        $query->with(['league', 'homeTeam', 'awayTeam']);

        // Apply sorting
        $sortField = $request->get('sort', 'start_time');
        $sortDirection = $request->get('direction', 'desc');
        $query->orderBy($sortField, $sortDirection);

        $games = $query->paginate(20);

        return view('games.index', compact('games'));
    }

    /**
     * Show the form for creating a new game
     */
    public function create(Request $request)
    {
        $leagues = League::all();
        $league = $request->has('league_id') ? League::find($request->league_id) : null;
        $teams = $league ? $league->teams : collect();

        return view('games.create', compact('leagues', 'league', 'teams'));
    }

    /**
     * Store a newly created game
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'league_id' => 'required|exists:leagues,id',
            'home_team_id' => 'required|exists:teams,id',
            'away_team_id' => 'required|exists:teams,id|different:home_team_id',
            'start_time' => 'required|date|after:now',
            'venue' => 'required|string|max:255',
            'broadcast_url' => 'nullable|url',
            'external_id' => 'nullable|string|unique:games',
            'settings' => 'nullable|array'
        ]);

        if ($validator->fails()) {
            return redirect()
                ->route('games.create')
                ->withErrors($validator)
                ->withInput();
        }

        try {
            DB::transaction(function () use ($request) {
                $game = Game::create(array_merge($request->all(), [
                    'status' => 'scheduled',
                    'home_score' => 0,
                    'away_score' => 0
                ]));

                // Create initial game event
                GameEvent::createEvent(
                    $game->id,
                    'game_scheduled',
                    'Game scheduled',
                    [
                        'home_team' => $game->homeTeam->name,
                        'away_team' => $game->awayTeam->name,
                        'start_time' => $game->start_time->format('Y-m-d H:i:s')
                    ]
                );

                return $game;
            });

            return redirect()
                ->route('games.show', $game)
                ->with('success', 'Game created successfully.');
        } catch (\Exception $e) {
            Log::error('Failed to create game: ' . $e->getMessage());
            return redirect()
                ->route('games.create')
                ->with('error', 'Failed to create game. Please try again.');
        }
    }

    /**
     * Display the specified game
     */
    public function show(Game $game)
    {
        // Get cached game data or compute it
        $gameData = Cache::remember("game.{$game->id}.data", 60, function () use ($game) {
            return [
                'events' => $game->events()
                    ->orderBy('timestamp', 'desc')
                    ->limit(10)
                    ->get(),
                'highlights' => $game->events()
                    ->where('is_highlight', true)
                    ->orderBy('timestamp', 'desc')
                    ->get(),
                'statistics' => [
                    'total_events' => $game->events()->count(),
                    'total_highlights' => $game->events()->where('is_highlight', true)->count(),
                    'period_scores' => $this->getPeriodScores($game)
                ]
            ];
        });

        return view('games.show', array_merge(
            compact('game'),
            $gameData
        ));
    }

    /**
     * Show the form for editing the specified game
     */
    public function edit(Game $game)
    {
        $leagues = League::all();
        $teams = $game->league->teams;
        return view('games.edit', compact('game', 'leagues', 'teams'));
    }

    /**
     * Update the specified game
     */
    public function update(Request $request, Game $game)
    {
        $validator = Validator::make($request->all(), [
            'league_id' => 'required|exists:leagues,id',
            'home_team_id' => 'required|exists:teams,id',
            'away_team_id' => 'required|exists:teams,id|different:home_team_id',
            'start_time' => 'required|date',
            'venue' => 'required|string|max:255',
            'broadcast_url' => 'nullable|url',
            'external_id' => 'nullable|string|unique:games,external_id,' . $game->id,
            'settings' => 'nullable|array'
        ]);

        if ($validator->fails()) {
            return redirect()
                ->route('games.edit', $game)
                ->withErrors($validator)
                ->withInput();
        }

        try {
            $game->update($request->all());

            // Clear cached game data
            Cache::forget("game.{$game->id}.data");

            return redirect()
                ->route('games.show', $game)
                ->with('success', 'Game updated successfully.');
        } catch (\Exception $e) {
            Log::error('Failed to update game: ' . $e->getMessage());
            return redirect()
                ->route('games.edit', $game)
                ->with('error', 'Failed to update game. Please try again.');
        }
    }

    /**
     * Remove the specified game
     */
    public function destroy(Game $game)
    {
        try {
            // This will use soft deletes
            $game->delete();

            // Clear cached game data
            Cache::forget("game.{$game->id}.data");

            return redirect()
                ->route('games.index')
                ->with('success', 'Game deleted successfully.');
        } catch (\Exception $e) {
            Log::error('Failed to delete game: ' . $e->getMessage());
            return redirect()
                ->route('games.show', $game)
                ->with('error', 'Failed to delete game. Please try again.');
        }
    }

    /**
     * Start the game
     */
    public function start(Game $game)
    {
        try {
            if ($game->status !== 'scheduled') {
                throw new \Exception('Game is not in scheduled status');
            }

            DB::transaction(function () use ($game) {
                $game->status = 'live';
                $game->period = 1;
                $game->save();

                GameEvent::createEvent(
                    $game->id,
                    'game_started',
                    'Game started',
                    [
                        'home_team' => $game->homeTeam->name,
                        'away_team' => $game->awayTeam->name
                    ]
                );
            });

            return redirect()
                ->route('games.show', $game)
                ->with('success', 'Game started successfully.');
        } catch (\Exception $e) {
            Log::error('Failed to start game: ' . $e->getMessage());
            return redirect()
                ->route('games.show', $game)
                ->with('error', 'Failed to start game. ' . $e->getMessage());
        }
    }

    /**
     * End the game
     */
    public function end(Game $game)
    {
        try {
            if ($game->status !== 'live') {
                throw new \Exception('Game is not live');
            }

            $game->endGame();

            return redirect()
                ->route('games.show', $game)
                ->with('success', 'Game ended successfully.');
        } catch (\Exception $e) {
            Log::error('Failed to end game: ' . $e->getMessage());
            return redirect()
                ->route('games.show', $game)
                ->with('error', 'Failed to end game. ' . $e->getMessage());
        }
    }

    /**
     * Update game score
     */
    public function updateScore(Request $request, Game $game)
    {
        $validator = Validator::make($request->all(), [
            'home_score' => 'required|integer|min:0',
            'away_score' => 'required|integer|min:0',
            'period' => 'required|integer|min:1'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            if ($game->status !== 'live') {
                throw new \Exception('Game is not live');
            }

            $game->updateScore(
                $request->home_score,
                $request->away_score,
                $request->period
            );

            return response()->json([
                'success' => true,
                'message' => 'Score updated successfully'
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to update score: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to update score'
            ], 500);
        }
    }

    /**
     * Get period-by-period scores
     */
    private function getPeriodScores(Game $game)
    {
        $events = $game->events()
            ->where('type', 'period_end')
            ->orderBy('period')
            ->get();

        $scores = [];
        foreach ($events as $event) {
            $scores[] = [
                'period' => $event->period,
                'home_score' => $event->data['home_score'],
                'away_score' => $event->data['away_score']
            ];
        }

        return $scores;
    }

    /**
     * Sync game data with FIBA API
     */
    public function sync(Game $game)
    {
        try {
            if (empty($game->league->integration_settings['fiba_api_key'])) {
                throw new \Exception('FIBA API key not configured');
            }

            $this->fibaApi->syncGameData($game);

            // Clear cached game data
            Cache::forget("game.{$game->id}.data");

            return redirect()
                ->route('games.show', $game)
                ->with('success', 'Game data synced successfully.');
        } catch (\Exception $e) {
            Log::error('Failed to sync game data: ' . $e->getMessage());
            return redirect()
                ->route('games.show', $game)
                ->with('error', 'Failed to sync game data. ' . $e->getMessage());
        }
    }

    /**
     * Show the pay-per-view purchase page for a game
     */
    public function showPurchase(Game $game)
    {
        $user = Auth::user();
        $paymentMethods = $user->paymentMethods();

        // Check if user already has access
        if ($game->hasUserAccess($user)) {
            return redirect()->route('games.show', $game)
                ->with('info', 'You already have access to this game.');
        }

        return view('games.pay-per-view', [
            'game' => $game,
            'paymentMethods' => $paymentMethods,
        ]);
    }

    /**
     * Process the pay-per-view purchase
     */
    public function purchase(Request $request, Game $game)
    {
        $request->validate([
            'payment_method_id' => 'required|string',
        ]);

        $user = Auth::user();

        // Check if user already has access
        if ($game->hasUserAccess($user)) {
            return response()->json(['error' => 'You already have access to this game.'], 400);
        }

        try {
            $transaction = $this->paymentService->processPayPerView(
                $user,
                $game->id,
                $request->payment_method_id
            );

            // Grant access to the game
            $game->grantAccess($user, now()->addHours(config('payment.pay_per_view.replay_access_hours')));

            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }
    }

    /**
     * Check if the authenticated user has access to the game
     */
    public function checkAccess(Game $game)
    {
        $user = Auth::user();
        $hasAccess = $game->hasUserAccess($user);
        $subscriptionAccess = $user->hasActiveSubscription();

        return response()->json([
            'has_access' => $hasAccess || $subscriptionAccess,
            'subscription_access' => $subscriptionAccess,
            'pay_per_view_access' => $hasAccess,
            'pay_per_view_price' => $game->pay_per_view_price,
        ]);
    }

    /**
     * Show the streaming view for a game.
     */
    public function showStream(Game $game)
    {
        return view('games.stream', [
            'game' => $game->load(['homeTeam', 'awayTeam', 'league'])
        ]);
    }
} 