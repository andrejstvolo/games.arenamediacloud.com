<?php

namespace App\Policies;

use App\Models\Highlight;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Auth\Access\Response;

class HighlightPolicy
{
    use HandlesAuthorization;

    /**
     * Determine if the user can process the highlight.
     */
    public function process(User $user, Highlight $highlight): bool
    {
        // Only users with broadcast management permissions can process highlights
        return $user->hasPermission('manage_broadcasts') &&
               $user->hasAccessToGame($highlight->game);
    }

    /**
     * Determine if the user can export the highlight.
     */
    public function export(User $user, Highlight $highlight): bool
    {
        // Only users with broadcast management permissions can export highlights
        return $user->hasPermission('manage_broadcasts') &&
               $user->hasAccessToGame($highlight->game);
    }

    /**
     * Determine if the user can share the highlight.
     */
    public function share(User $user, Highlight $highlight): bool
    {
        // Users with broadcast management or social media management permissions can share highlights
        return ($user->hasPermission('manage_broadcasts') || $user->hasPermission('manage_social_media')) &&
               $user->hasAccessToGame($highlight->game);
    }
} 