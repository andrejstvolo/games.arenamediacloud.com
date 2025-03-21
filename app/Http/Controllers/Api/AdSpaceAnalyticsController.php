<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AdSpace;
use App\Services\AdSpaceAnalyticsService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;

class AdSpaceAnalyticsController extends Controller
{
    protected $analyticsService;

    public function __construct(AdSpaceAnalyticsService $analyticsService)
    {
        $this->analyticsService = $analyticsService;
    }

    /**
     * Get analytics for a specific ad space.
     */
    public function index(Request $request, AdSpace $adSpace): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'start_date' => 'required|date',
                'end_date' => 'required|date|after_or_equal:start_date'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $analytics = $this->analyticsService->generateAnalytics(
                $adSpace,
                $request->start_date,
                $request->end_date
            );

            return response()->json([
                'data' => $analytics
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error retrieving analytics',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get daily analytics for a specific ad space.
     */
    public function daily(Request $request, AdSpace $adSpace): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'start_date' => 'required|date',
                'end_date' => 'required|date|after_or_equal:start_date'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $dailyAnalytics = $this->analyticsService->getDailyBreakdown(
                $adSpace,
                $request->start_date,
                $request->end_date
            );

            return response()->json([
                'data' => $dailyAnalytics
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error retrieving daily analytics',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Generate a custom report for a specific ad space.
     */
    public function customReport(Request $request, AdSpace $adSpace): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'start_date' => 'required|date',
                'end_date' => 'required|date|after_or_equal:start_date',
                'metrics' => 'required|array',
                'metrics.*' => 'required|string|in:impressions,clicks,revenue,ctr,cpc,placements,audience,engagement,performance'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $report = $this->analyticsService->generateCustomReport(
                $adSpace,
                $request->metrics,
                $request->start_date,
                $request->end_date
            );

            return response()->json([
                'data' => $report
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error generating custom report',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get audience metrics for a specific ad space.
     */
    public function audience(Request $request, AdSpace $adSpace): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'start_date' => 'required|date',
                'end_date' => 'required|date|after_or_equal:start_date'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $analytics = $this->analyticsService->generateAnalytics(
                $adSpace,
                $request->start_date,
                $request->end_date
            );

            return response()->json([
                'data' => $analytics['audience']
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error retrieving audience metrics',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get engagement metrics for a specific ad space.
     */
    public function engagement(Request $request, AdSpace $adSpace): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'start_date' => 'required|date',
                'end_date' => 'required|date|after_or_equal:start_date'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $analytics = $this->analyticsService->generateAnalytics(
                $adSpace,
                $request->start_date,
                $request->end_date
            );

            return response()->json([
                'data' => $analytics['engagement']
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error retrieving engagement metrics',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get performance metrics for a specific ad space.
     */
    public function performance(Request $request, AdSpace $adSpace): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'start_date' => 'required|date',
                'end_date' => 'required|date|after_or_equal:start_date'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $analytics = $this->analyticsService->generateAnalytics(
                $adSpace,
                $request->start_date,
                $request->end_date
            );

            return response()->json([
                'data' => $analytics['performance']
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error retrieving performance metrics',
                'error' => $e->getMessage()
            ], 500);
        }
    }
} 