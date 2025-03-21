<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Advertiser;
use App\Models\AdCampaign;
use App\Models\AdSpace;
use App\Models\AdPlacement;
use App\Models\Game;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Auth\Access\Response;

class AdvertisingPolicy
{
    use HandlesAuthorization;

    /**
     * Determine if the user can create advertisers
     */
    public function createAdvertiser(User $user): bool
    {
        return $user->hasRole('admin');
    }

    /**
     * Determine if the user can view advertiser details
     */
    public function viewAdvertiser(User $user, Advertiser $advertiser): bool
    {
        return $user->hasRole('admin') || 
               ($user->hasRole('advertiser') && $user->id === $advertiser->id);
    }

    /**
     * Determine if the user can update advertiser details
     */
    public function updateAdvertiser(User $user, Advertiser $advertiser): bool
    {
        return $user->hasRole('admin') || 
               ($user->hasRole('advertiser') && $user->id === $advertiser->id);
    }

    /**
     * Determine if the user can delete advertiser
     */
    public function deleteAdvertiser(User $user, Advertiser $advertiser): bool
    {
        return $user->hasRole('admin');
    }

    /**
     * Determine if the user can create campaigns
     */
    public function createCampaign(User $user, Advertiser $advertiser): bool
    {
        return $user->hasRole('admin') || 
               ($user->hasRole('advertiser') && $user->id === $advertiser->id);
    }

    /**
     * Determine if the user can view campaign details
     */
    public function viewCampaign(User $user, AdCampaign $campaign): bool
    {
        return $user->hasRole('admin') || 
               ($user->hasRole('advertiser') && $user->id === $campaign->advertiser_id);
    }

    /**
     * Determine if the user can update campaign details
     */
    public function updateCampaign(User $user, AdCampaign $campaign): bool
    {
        return $user->hasRole('admin') || 
               ($user->hasRole('advertiser') && $user->id === $campaign->advertiser_id);
    }

    /**
     * Determine if the user can delete campaign
     */
    public function deleteCampaign(User $user, AdCampaign $campaign): bool
    {
        return $user->hasRole('admin') || 
               ($user->hasRole('advertiser') && $user->id === $campaign->advertiser_id);
    }

    /**
     * Determine if the user can create ad spaces
     */
    public function createAdSpace(User $user): bool
    {
        return $user->hasRole('admin');
    }

    /**
     * Determine if the user can view ad space details
     */
    public function viewAdSpace(User $user, AdSpace $space): bool
    {
        return true; // Ad spaces are publicly viewable
    }

    /**
     * Determine if the user can update ad space details
     */
    public function updateAdSpace(User $user, AdSpace $space): bool
    {
        return $user->hasRole('admin');
    }

    /**
     * Determine if the user can delete ad space
     */
    public function deleteAdSpace(User $user, AdSpace $space): bool
    {
        return $user->hasRole('admin');
    }

    /**
     * Determine if the user can place bids
     */
    public function placeBid(User $user, AdCampaign $campaign): bool
    {
        return $user->hasRole('admin') || 
               ($user->hasRole('advertiser') && $user->id === $campaign->advertiser_id);
    }

    /**
     * Determine if the user can view placement details
     */
    public function viewPlacement(User $user, AdPlacement $placement): bool
    {
        return $user->hasRole('admin') || 
               ($user->hasRole('advertiser') && $user->id === $placement->campaign->advertiser_id);
    }

    /**
     * Determine if the user can update placement status
     */
    public function updatePlacementStatus(User $user, AdPlacement $placement): bool
    {
        return $user->hasRole('admin') || 
               ($user->hasRole('advertiser') && $user->id === $placement->campaign->advertiser_id);
    }

    /**
     * Determine if the user can delete placement
     */
    public function deletePlacement(User $user, AdPlacement $placement): bool
    {
        return $user->hasRole('admin') || 
               ($user->hasRole('advertiser') && $user->id === $placement->campaign->advertiser_id);
    }

    /**
     * Determine if the user can view campaign metrics
     */
    public function viewCampaignMetrics(User $user, AdCampaign $campaign): bool
    {
        return $user->hasRole('admin') || 
               ($user->hasRole('advertiser') && $user->id === $campaign->advertiser_id);
    }
} 