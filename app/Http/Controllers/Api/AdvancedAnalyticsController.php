<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Game;
use App\Models\League;
use App\Services\AdvancedAnalyticsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AdvancedAnalyticsController extends Controller
{
    protected $analyticsService;

    public function __construct(AdvancedAnalyticsService $analyticsService)
    {
        $this->analyticsService = $analyticsService;
    }

    public function getDashboard(Request $request): JsonResponse
    {
        try {
            $startDate = $request->input('start_date');
            $endDate = $request->input('end_date');

            $dashboard = $this->analyticsService->getAnalyticsDashboard($startDate, $endDate);

            return response()->json([
                'data' => $dashboard
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to get analytics dashboard', [
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'message' => 'Failed to get analytics dashboard',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function getGameAnalytics(Game $game, Request $request): JsonResponse
    {
        try {
            $startDate = $request->input('start_date');
            $endDate = $request->input('end_date');

            $analytics = $this->analyticsService->getGameAnalytics($game, $startDate, $endDate);

            return response()->json([
                'data' => $analytics
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to get game analytics', [
                'game_id' => $game->id,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'message' => 'Failed to get game analytics',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function getLeagueAnalytics(League $league, Request $request): JsonResponse
    {
        try {
            $startDate = $request->input('start_date');
            $endDate = $request->input('end_date');

            $analytics = $this->analyticsService->getLeagueAnalytics($league, $startDate, $endDate);

            return response()->json([
                'data' => $analytics
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to get league analytics', [
                'league_id' => $league->id,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'message' => 'Failed to get league analytics',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function processGameAnalytics(Game $game): JsonResponse
    {
        try {
            $this->analyticsService->processGameAnalytics($game);

            return response()->json([
                'message' => 'Game analytics processed successfully'
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to process game analytics', [
                'game_id' => $game->id,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'message' => 'Failed to process game analytics',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function getMetricTypes(): JsonResponse
    {
        try {
            $types = \App\Models\AdvancedAnalytics::getMetricTypes();

            return response()->json([
                'data' => $types
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to get metric types', [
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'message' => 'Failed to get metric types',
                'error' => $e->getMessage()
            ], 500);
        }
    }
} 