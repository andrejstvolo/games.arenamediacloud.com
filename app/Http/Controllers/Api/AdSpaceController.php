<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AdSpace;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class AdSpaceController extends Controller
{
    /**
     * Display a listing of ad spaces.
     */
    public function index(): JsonResponse
    {
        try {
            $spaces = AdSpace::with(['activePlacements', 'pendingPlacements'])
                ->orderBy('name')
                ->paginate(10);

            return response()->json([
                'data' => $spaces
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error retrieving ad spaces',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Store a newly created ad space.
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255|unique:ad_spaces',
                'type' => 'required|string|max:50',
                'description' => 'nullable|string',
                'base_price' => 'required|numeric|min:0',
                'min_bid' => 'required|numeric|min:0',
                'max_bid' => 'required|numeric|gt:min_bid',
                'duration' => 'required|integer|min:1',
                'specifications' => 'nullable|array',
                'targeting_options' => 'nullable|array',
                'settings' => 'nullable|array',
                'is_active' => 'boolean'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $space = AdSpace::create($request->all());

            return response()->json([
                'message' => 'Ad space created successfully',
                'data' => $space
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error creating ad space',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified ad space.
     */
    public function show(AdSpace $adSpace): JsonResponse
    {
        try {
            $adSpace->load(['activePlacements', 'pendingPlacements', 'completedPlacements']);

            return response()->json([
                'data' => $adSpace
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error retrieving ad space',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update the specified ad space.
     */
    public function update(Request $request, AdSpace $adSpace): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'name' => ['required', 'string', 'max:255', Rule::unique('ad_spaces')->ignore($adSpace->id)],
                'type' => 'required|string|max:50',
                'description' => 'nullable|string',
                'base_price' => 'required|numeric|min:0',
                'min_bid' => 'required|numeric|min:0',
                'max_bid' => 'required|numeric|gt:min_bid',
                'duration' => 'required|integer|min:1',
                'specifications' => 'nullable|array',
                'targeting_options' => 'nullable|array',
                'settings' => 'nullable|array',
                'is_active' => 'boolean'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $adSpace->update($request->all());

            return response()->json([
                'message' => 'Ad space updated successfully',
                'data' => $adSpace
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error updating ad space',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified ad space.
     */
    public function destroy(AdSpace $adSpace): JsonResponse
    {
        try {
            if ($adSpace->activePlacements()->exists()) {
                return response()->json([
                    'message' => 'Cannot delete ad space with active placements'
                ], 422);
            }

            $adSpace->delete();

            return response()->json([
                'message' => 'Ad space deleted successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error deleting ad space',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get performance metrics for the specified ad space.
     */
    public function metrics(Request $request, AdSpace $adSpace): JsonResponse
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

            $metrics = $adSpace->getPerformanceMetrics(
                $request->start_date,
                $request->end_date
            );

            return response()->json([
                'data' => $metrics
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error retrieving metrics',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get current active placement for the specified ad space.
     */
    public function currentPlacement(AdSpace $adSpace): JsonResponse
    {
        try {
            $placement = $adSpace->getCurrentPlacement();

            if (!$placement) {
                return response()->json([
                    'message' => 'No active placement found'
                ], 404);
            }

            return response()->json([
                'data' => $placement
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error retrieving current placement',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get upcoming placements for the specified ad space.
     */
    public function upcomingPlacements(AdSpace $adSpace): JsonResponse
    {
        try {
            $placements = $adSpace->getUpcomingPlacements();

            return response()->json([
                'data' => $placements
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error retrieving upcoming placements',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Check availability of the ad space for a specific time slot.
     */
    public function checkAvailability(Request $request, AdSpace $adSpace): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'start_time' => 'required|date',
                'end_time' => 'required|date|after:start_time'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $isAvailable = $adSpace->isAvailable(
                $request->start_time,
                $request->end_time
            );

            return response()->json([
                'data' => [
                    'is_available' => $isAvailable
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error checking availability',
                'error' => $e->getMessage()
            ], 500);
        }
    }
} 