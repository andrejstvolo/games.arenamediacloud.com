<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AdSpace;
use App\Services\AdSpaceTargetingService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;

class AdSpaceTargetingController extends Controller
{
    protected $targetingService;

    public function __construct(AdSpaceTargetingService $targetingService)
    {
        $this->targetingService = $targetingService;
    }

    /**
     * Update targeting for an ad space.
     */
    public function updateTargeting(Request $request, AdSpace $adSpace): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'audience_demographics' => 'nullable|array',
                'audience_demographics.age_range' => 'nullable|array',
                'audience_demographics.gender' => 'nullable|array',
                'audience_demographics.location' => 'nullable|array',
                'audience_interests' => 'nullable|array',
                'audience_interests.*' => 'required|string',
                'device_targeting' => 'nullable|array',
                'device_targeting.device_types' => 'nullable|array',
                'device_targeting.browsers' => 'nullable|array',
                'device_targeting.os' => 'nullable|array',
                'time_targeting' => 'nullable|array',
                'time_targeting.days' => 'nullable|array',
                'time_targeting.time_slots' => 'nullable|array',
                'time_targeting.days.*' => 'required|string|in:monday,tuesday,wednesday,thursday,friday,saturday,sunday',
                'time_targeting.time_slots.*' => 'required|string|in:morning,afternoon,evening,night',
                'location_targeting' => 'nullable|array',
                'location_targeting.countries' => 'nullable|array',
                'location_targeting.regions' => 'nullable|array',
                'location_targeting.cities' => 'nullable|array',
                'behavioral_targeting' => 'nullable|array',
                'behavioral_targeting.*' => 'required|string',
                'custom_criteria' => 'nullable|array',
                'custom_criteria.*.field' => 'required|string',
                'custom_criteria.*.operator' => 'required|string|in:equals,not_equals,contains,not_contains,greater_than,less_than,greater_than_equals,less_than_equals',
                'custom_criteria.*.value' => 'required',
                'is_active' => 'nullable|boolean'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $targeting = $this->targetingService->updateTargeting($adSpace, $request->all());

            return response()->json([
                'message' => 'Targeting updated successfully',
                'data' => $targeting
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error updating targeting',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get targeting for an ad space.
     */
    public function getTargeting(AdSpace $adSpace): JsonResponse
    {
        try {
            $targeting = $this->targetingService->getTargeting($adSpace);

            if (!$targeting) {
                return response()->json([
                    'message' => 'No targeting found for this ad space'
                ], 404);
            }

            return response()->json([
                'data' => $targeting
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error retrieving targeting',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Check if a user matches targeting criteria for an ad space.
     */
    public function checkUserMatch(Request $request, AdSpace $adSpace): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'user_data' => 'required|array',
                'user_data.age' => 'required|integer',
                'user_data.gender' => 'required|string',
                'user_data.location' => 'required|array',
                'user_data.interests' => 'required|array',
                'user_data.device' => 'required|array',
                'user_data.behaviors' => 'required|array'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $matches = $this->targetingService->checkUserMatch($adSpace, $request->user_data);
            $matchScore = $this->targetingService->calculateMatchScore(
                $this->targetingService->getTargeting($adSpace),
                $request->user_data
            );

            return response()->json([
                'data' => [
                    'matches' => $matches,
                    'match_score' => $matchScore
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error checking user match',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get matching ad spaces for a user.
     */
    public function getMatchingSpaces(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'user_data' => 'required|array',
                'user_data.age' => 'required|integer',
                'user_data.gender' => 'required|string',
                'user_data.location' => 'required|array',
                'user_data.interests' => 'required|array',
                'user_data.device' => 'required|array',
                'user_data.behaviors' => 'required|array',
                'limit' => 'nullable|integer|min:1|max:100'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $matchingSpaces = $this->targetingService->getMatchingSpaces(
                $request->user_data,
                $request->limit ?? 10
            );

            return response()->json([
                'data' => $matchingSpaces
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error getting matching spaces',
                'error' => $e->getMessage()
            ], 500);
        }
    }
} 