<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Models\League;
use App\Services\AnalyticsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Exception;
use Carbon\Carbon;

class AnalyticsController extends Controller
{
    protected $analyticsService;

    public function __construct(AnalyticsService $analyticsService)
    {
        $this->analyticsService = $analyticsService;
    }

    /**
     * Get game analytics
     */
    public function getGameAnalytics(Request $request, Game $game)
    {
        try {
            $this->authorize('viewAnalytics', $game);
            
            $analytics = $this->analyticsService->getGameAnalytics($game);
            
            return response()->json([
                'success' => true,
                'data' => $analytics
            ]);
        } catch (Exception $e) {
            Log::error("Failed to get game analytics for game {$game->id}: " . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to get game analytics',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get league analytics
     */
    public function getLeagueAnalytics(Request $request, League $league)
    {
        try {
            $this->authorize('viewAnalytics', $league);
            
            $request->validate([
                'start_date' => 'required|date',
                'end_date' => 'required|date|after_or_equal:start_date'
            ]);
            
            $analytics = $this->analyticsService->getLeagueAnalytics(
                $league,
                Carbon::parse($request->start_date),
                Carbon::parse($request->end_date)
            );
            
            return response()->json([
                'success' => true,
                'data' => $analytics
            ]);
        } catch (Exception $e) {
            Log::error("Failed to get league analytics for league {$league->id}: " . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to get league analytics',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get system metrics
     */
    public function getSystemMetrics(Request $request)
    {
        try {
            $this->authorize('viewSystemMetrics');
            
            $metrics = $this->analyticsService->getSystemMetrics();
            
            return response()->json([
                'success' => true,
                'data' => $metrics
            ]);
        } catch (Exception $e) {
            Log::error('Failed to get system metrics: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to get system metrics',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Generate analytics report
     */
    public function generateReport(Request $request)
    {
        try {
            $this->authorize('generateReports');
            
            $request->validate([
                'scope' => 'required|in:league,game,system',
                'start_date' => 'required|date',
                'end_date' => 'required|date|after_or_equal:start_date',
                'metrics' => 'required|array',
                'league_id' => 'required_if:scope,league|exists:leagues,id',
                'game_id' => 'required_if:scope,game|exists:games,id'
            ]);
            
            $report = $this->analyticsService->generateReport($request->all());
            
            return response()->json([
                'success' => true,
                'data' => $report
            ]);
        } catch (Exception $e) {
            Log::error('Failed to generate analytics report: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to generate report',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Export analytics report
     */
    public function exportReport(Request $request)
    {
        try {
            $this->authorize('exportReports');
            
            $request->validate([
                'format' => 'required|in:pdf,csv,excel',
                'report_id' => 'required|exists:analytics_reports,id'
            ]);
            
            // Implementation will be added later
            return response()->json([
                'success' => true,
                'message' => 'Report export started'
            ]);
        } catch (Exception $e) {
            Log::error('Failed to export analytics report: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to export report',
                'error' => $e->getMessage()
            ], 500);
        }
    }
} 