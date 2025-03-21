<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AdvertisingService;
use App\Models\Advertiser;
use App\Models\AdCampaign;
use App\Models\AdSpace;
use App\Models\AdPlacement;
use App\Models\Game;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class AdvertisingController extends Controller
{
    protected $advertisingService;

    public function __construct(AdvertisingService $advertisingService)
    {
        $this->advertisingService = $advertisingService;
    }

    /**
     * Create a new advertiser
     */
    public function createAdvertiser(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255',
                'email' => 'required|email|unique:advertisers',
                'phone' => 'nullable|string|max:20',
                'company_name' => 'nullable|string|max:255',
                'description' => 'nullable|string',
                'website' => 'nullable|url|max:255',
                'logo_url' => 'nullable|url|max:255',
                'balance' => 'required|numeric|min:0',
                'settings' => 'nullable|array'
            ]);

            if ($validator->fails()) {
                return response()->json(['errors' => $validator->errors()], 422);
            }

            $advertiser = $this->advertisingService->createAdvertiser($request->all());

            return response()->json([
                'message' => 'Advertiser created successfully',
                'data' => $advertiser
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to create advertiser',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Create a new ad campaign
     */
    public function createCampaign(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'advertiser_id' => 'required|exists:advertisers,id',
                'name' => 'required|string|max:255',
                'description' => 'nullable|string',
                'budget' => 'required|numeric|min:0',
                'daily_budget' => 'nullable|numeric|min:0',
                'start_date' => 'required|date',
                'end_date' => 'nullable|date|after:start_date',
                'status' => 'required|in:draft,active,paused,completed,cancelled',
                'targeting' => 'nullable|array',
                'creative_assets' => 'nullable|array'
            ]);

            if ($validator->fails()) {
                return response()->json(['errors' => $validator->errors()], 422);
            }

            $campaign = $this->advertisingService->createCampaign($request->all());

            return response()->json([
                'message' => 'Campaign created successfully',
                'data' => $campaign
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to create campaign',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Place a bid for an ad space
     */
    public function placeBid(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'ad_campaign_id' => 'required|exists:ad_campaigns,id',
                'ad_space_id' => 'required|exists:ad_spaces,id',
                'game_id' => 'nullable|exists:games,id',
                'bid_amount' => 'required|numeric|min:0',
                'scheduled_time' => 'required|date',
                'targeting_criteria' => 'nullable|array'
            ]);

            if ($validator->fails()) {
                return response()->json(['errors' => $validator->errors()], 422);
            }

            $placement = $this->advertisingService->placeBid($request->all());

            return response()->json([
                'message' => 'Bid placed successfully',
                'data' => $placement
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to place bid',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update ad placement status
     */
    public function updatePlacementStatus(Request $request, AdPlacement $placement): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'status' => 'required|in:pending,approved,rejected,active,completed'
            ]);

            if ($validator->fails()) {
                return response()->json(['errors' => $validator->errors()], 422);
            }

            $this->advertisingService->updatePlacementStatus($placement, $request->status);

            return response()->json([
                'message' => 'Placement status updated successfully',
                'data' => $placement->fresh()
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to update placement status',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get available ad spaces for a game
     */
    public function getAvailableSpaces(Game $game): JsonResponse
    {
        try {
            $spaces = $this->advertisingService->getAvailableSpaces($game);

            return response()->json([
                'data' => $spaces
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to get available spaces',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get campaign performance metrics
     */
    public function getCampaignMetrics(Request $request, AdCampaign $campaign): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'start_date' => 'required|date',
                'end_date' => 'required|date|after_or_equal:start_date'
            ]);

            if ($validator->fails()) {
                return response()->json(['errors' => $validator->errors()], 422);
            }

            $metrics = $this->advertisingService->getCampaignMetrics(
                $campaign,
                Carbon::parse($request->start_date),
                Carbon::parse($request->end_date)
            );

            return response()->json([
                'data' => $metrics
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to get campaign metrics',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get advertiser details
     */
    public function getAdvertiser(Advertiser $advertiser): JsonResponse
    {
        try {
            return response()->json([
                'data' => $advertiser->load('campaigns')
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to get advertiser details',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get campaign details
     */
    public function getCampaign(AdCampaign $campaign): JsonResponse
    {
        try {
            return response()->json([
                'data' => $campaign->load(['advertiser', 'placements'])
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to get campaign details',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get placement details
     */
    public function getPlacement(AdPlacement $placement): JsonResponse
    {
        try {
            return response()->json([
                'data' => $placement->load(['campaign', 'space', 'game'])
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to get placement details',
                'error' => $e->getMessage()
            ], 500);
        }
    }
} 