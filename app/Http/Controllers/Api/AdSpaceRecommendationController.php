<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AdSpace;
use App\Services\AdSpaceRecommendationService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;

class AdSpaceRecommendationController extends Controller
{
    protected $recommendationService;

    public function __construct(AdSpaceRecommendationService $recommendationService)
    {
        $this->recommendationService = $recommendationService;
    }

    /**
     * Get recommendations for ad spaces based on campaign requirements.
     */
    public function getRecommendations(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'target_audience' => 'required|array',
                'target_audience.age_range' => 'required|array',
                'target_audience.interests' => 'required|array',
                'budget' => 'required|numeric|min:0',
                'duration' => 'required|integer|min:1',
                'goals' => 'required|array',
                'goals.*' => 'required|string|in:awareness,engagement,conversion',
                'preferred_times' => 'nullable|array',
                'preferred_times.*' => 'required|string|in:morning,afternoon,evening,night',
                'excluded_categories' => 'nullable|array',
                'excluded_categories.*' => 'required|string'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $recommendations = $this->recommendationService->generateRecommendations($request->all());

            return response()->json([
                'data' => $recommendations
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error generating recommendations',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get recommendations for a specific ad space.
     */
    public function getAdSpaceRecommendations(Request $request, AdSpace $adSpace): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'start_date' => 'required|date',
                'end_date' => 'required|date|after_or_equal:start_date',
                'recommendation_type' => 'required|string|in:performance,audience,engagement,competition'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $recommendations = $adSpace->recommendations()
                ->where('recommendation_type', $request->recommendation_type)
                ->whereBetween('created_at', [$request->start_date, $request->end_date])
                ->orderBy('recommendation_score', 'desc')
                ->get();

            return response()->json([
                'data' => $recommendations
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error retrieving ad space recommendations',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get optimization suggestions for a specific ad space.
     */
    public function getOptimizationSuggestions(AdSpace $adSpace): JsonResponse
    {
        try {
            $recommendation = $adSpace->recommendations()
                ->where('recommendation_type', 'performance')
                ->latest()
                ->first();

            if (!$recommendation) {
                return response()->json([
                    'message' => 'No recommendations found for this ad space'
                ], 404);
            }

            return response()->json([
                'data' => $recommendation->getSuggestedOptimizations()
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error retrieving optimization suggestions',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get audience match analysis for a specific ad space.
     */
    public function getAudienceMatch(Request $request, AdSpace $adSpace): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'target_audience' => 'required|array',
                'target_audience.age_range' => 'required|array',
                'target_audience.interests' => 'required|array'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $recommendation = $adSpace->recommendations()
                ->where('recommendation_type', 'audience')
                ->latest()
                ->first();

            if (!$recommendation) {
                return response()->json([
                    'message' => 'No audience recommendations found for this ad space'
                ], 404);
            }

            return response()->json([
                'data' => [
                    'audience_match' => $recommendation->getAudienceMatch(),
                    'match_details' => $recommendation->getAudienceMatch()['match_details'] ?? []
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error retrieving audience match analysis',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get competition analysis for a specific ad space.
     */
    public function getCompetitionAnalysis(AdSpace $adSpace): JsonResponse
    {
        try {
            $recommendation = $adSpace->recommendations()
                ->where('recommendation_type', 'competition')
                ->latest()
                ->first();

            if (!$recommendation) {
                return response()->json([
                    'message' => 'No competition analysis found for this ad space'
                ], 404);
            }

            return response()->json([
                'data' => $recommendation->getCompetitionAnalysis()
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error retrieving competition analysis',
                'error' => $e->getMessage()
            ], 500);
        }
    }
} 