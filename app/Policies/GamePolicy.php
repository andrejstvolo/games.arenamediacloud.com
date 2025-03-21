<?php

namespace App\Policies;

use App\Models\Game;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class GamePolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can manage the game's stream.
     */
    public function manageStream(User $user, Game $game): bool
    {
        // Check if user is an admin or has streaming permissions
        if ($user->isAdmin() || $user->hasPermission('manage_streams')) {
            return true;
        }

        // Check if user is assigned to manage this game
        return $game->managers()->where('user_id', $user->id)->exists();
    }

    /**
     * Determine whether the user can view the game's stream.
     */
    public function viewStream(User $user, Game $game): bool
    {
        // Check if user has streaming permissions
        if ($user->isAdmin() || $user->hasPermission('view_streams')) {
            return true;
        }

        // Check if user has valid subscription
        if ($user->hasActiveSubscription()) {
            return true;
        }

        // Check if user has purchased pay-per-view access
        return $game->hasUserAccess($user);
    }

    /**
     * Determine whether the user can manage stream recordings.
     */
    public function manageRecordings(User $user, Game $game): bool
    {
        // Check if user has recording permissions
        if ($user->isAdmin() || $user->hasPermission('manage_recordings')) {
            return true;
        }

        // Check if user is assigned to manage this game
        return $game->managers()->where('user_id', $user->id)->exists();
    }

    /**
     * Determine if the user can manage event detection for the game.
     */
    public function manageEventDetection(User $user, Game $game): bool
    {
        return $user->hasRole(['admin', 'broadcaster', 'producer']) &&
               $game->league->organization_id === $user->organization_id;
    }

    /**
     * Determine if the user can view event detection for the game.
     */
    public function viewEventDetection(User $user, Game $game): bool
    {
        return $user->hasRole(['admin', 'broadcaster', 'producer', 'commentator', 'analyst']) &&
               $game->league->organization_id === $user->organization_id;
    }
} 