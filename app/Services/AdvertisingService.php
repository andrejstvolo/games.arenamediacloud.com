<?php

namespace App\Services;

use App\Models\Advertiser;
use App\Models\AdCampaign;
use App\Models\AdSpace;
use App\Models\AdPlacement;
use App\Models\Game;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Exception;
use Carbon\Carbon;

class AdvertisingService
{
    /**
     * Create a new advertiser
     */
    public function createAdvertiser(array $data): Advertiser
    {
        try {
            return DB::transaction(function () use ($data) {
                $advertiser = Advertiser::create($data);
                
                Log::info("Created new advertiser: {$advertiser->id}");
                
                return $advertiser;
            });
        } catch (Exception $e) {
            Log::error("Failed to create advertiser: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Create a new ad campaign
     */
    public function createCampaign(array $data): AdCampaign
    {
        try {
            return DB::transaction(function () use ($data) {
                $advertiser = Advertiser::findOrFail($data['advertiser_id']);
                
                if ($advertiser->active_balance < $data['budget']) {
                    throw new Exception("Insufficient balance for campaign budget");
                }
                
                $campaign = AdCampaign::create($data);
                
                Log::info("Created new campaign: {$campaign->id}");
                
                return $campaign;
            });
        } catch (Exception $e) {
            Log::error("Failed to create campaign: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Place a bid for an ad space
     */
    public function placeBid(array $data): AdPlacement
    {
        try {
            return DB::transaction(function () use ($data) {
                $campaign = AdCampaign::findOrFail($data['ad_campaign_id']);
                $space = AdSpace::findOrFail($data['ad_space_id']);
                
                // Validate bid amount
                if ($data['bid_amount'] < $space->min_bid) {
                    throw new Exception("Bid amount below minimum bid");
                }
                if ($data['bid_amount'] > $space->max_bid) {
                    throw new Exception("Bid amount above maximum bid");
                }
                
                // Validate campaign budget
                if ($campaign->remaining_budget < $data['bid_amount']) {
                    throw new Exception("Insufficient campaign budget");
                }
                
                // Validate daily budget
                if ($campaign->daily_budget && $campaign->daily_spent + $data['bid_amount'] > $campaign->daily_budget) {
                    throw new Exception("Exceeds daily budget limit");
                }
                
                // Validate slot availability
                if (!in_array($data['scheduled_time'], $space->available_slots)) {
                    throw new Exception("Selected time slot is not available");
                }
                
                $placement = AdPlacement::create($data);
                
                Log::info("Created new ad placement: {$placement->id}");
                
                return $placement;
            });
        } catch (Exception $e) {
            Log::error("Failed to place bid: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Update ad placement status
     */
    public function updatePlacementStatus(AdPlacement $placement, string $status): void
    {
        try {
            DB::transaction(function () use ($placement, $status) {
                $placement->update(['status' => $status]);
                
                if ($status === 'completed') {
                    $this->processPlacementCompletion($placement);
                }
                
                Log::info("Updated placement {$placement->id} status to: {$status}");
            });
        } catch (Exception $e) {
            Log::error("Failed to update placement status: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Process placement completion
     */
    protected function processPlacementCompletion(AdPlacement $placement): void
    {
        try {
            $campaign = $placement->campaign;
            $advertiser = $campaign->advertiser;
            
            // Update advertiser balance
            $advertiser->decrement('balance', $placement->bid_amount);
            
            // Update campaign metrics
            $metrics = $placement->performance_metrics ?? [];
            $campaign->update([
                'performance_metrics' => array_merge(
                    $campaign->performance_metrics ?? [],
                    [
                        'total_impressions' => ($campaign->performance_metrics['total_impressions'] ?? 0) + ($metrics['impressions'] ?? 0),
                        'total_clicks' => ($campaign->performance_metrics['total_clicks'] ?? 0) + ($metrics['clicks'] ?? 0),
                        'total_cost' => ($campaign->performance_metrics['total_cost'] ?? 0) + $placement->bid_amount
                    ]
                )
            ]);
            
            Log::info("Processed completion for placement {$placement->id}");
        } catch (Exception $e) {
            Log::error("Failed to process placement completion: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Get available ad spaces for a game
     */
    public function getAvailableSpaces(Game $game): array
    {
        try {
            $spaces = AdSpace::where('is_active', true)
                ->whereJsonContains('available_slots', $game->start_time)
                ->get();
            
            return $spaces->map(function ($space) use ($game) {
                return [
                    'id' => $space->id,
                    'name' => $space->name,
                    'type' => $space->type,
                    'description' => $space->description,
                    'base_price' => $space->base_price,
                    'min_bid' => $space->min_bid,
                    'max_bid' => $space->max_bid,
                    'duration' => $space->duration,
                    'specifications' => $space->specifications,
                    'targeting_options' => $space->targeting_options
                ];
            })->toArray();
        } catch (Exception $e) {
            Log::error("Failed to get available spaces: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Get campaign performance metrics
     */
    public function getCampaignMetrics(AdCampaign $campaign, Carbon $startDate, Carbon $endDate): array
    {
        try {
            $placements = $campaign->placements()
                ->whereBetween('end_time', [$startDate, $endDate])
                ->where('status', 'completed')
                ->get();
            
            $metrics = [
                'total_impressions' => 0,
                'total_clicks' => 0,
                'total_cost' => 0,
                'average_ctr' => 0,
                'average_cpc' => 0,
                'daily_metrics' => []
            ];
            
            foreach ($placements as $placement) {
                $performance = $placement->performance;
                
                $metrics['total_impressions'] += $performance['impressions'];
                $metrics['total_clicks'] += $performance['clicks'];
                $metrics['total_cost'] += $placement->bid_amount;
                
                $date = $placement->end_time->format('Y-m-d');
                if (!isset($metrics['daily_metrics'][$date])) {
                    $metrics['daily_metrics'][$date] = [
                        'impressions' => 0,
                        'clicks' => 0,
                        'cost' => 0
                    ];
                }
                
                $metrics['daily_metrics'][$date]['impressions'] += $performance['impressions'];
                $metrics['daily_metrics'][$date]['clicks'] += $performance['clicks'];
                $metrics['daily_metrics'][$date]['cost'] += $placement->bid_amount;
            }
            
            if ($metrics['total_impressions'] > 0) {
                $metrics['average_ctr'] = ($metrics['total_clicks'] / $metrics['total_impressions']) * 100;
            }
            
            if ($metrics['total_clicks'] > 0) {
                $metrics['average_cpc'] = $metrics['total_cost'] / $metrics['total_clicks'];
            }
            
            return $metrics;
        } catch (Exception $e) {
            Log::error("Failed to get campaign metrics: " . $e->getMessage());
            throw $e;
        }
    }
} 