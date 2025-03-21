<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Game;
use App\Models\Highlight;
use App\Models\SocialMediaPost;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Auth\Access\Response;

class SocialMediaPolicy
{
    use HandlesAuthorization;

    /**
     * Determine if the user can share game content
     */
    public function shareGame(User $user, Game $game): Response
    {
        if ($user->hasRole('admin')) {
            return Response::allow();
        }

        if ($user->hasRole('league_admin') && $user->organization_id === $game->league->organization_id) {
            return Response::allow();
        }

        if ($user->hasRole('broadcaster') && $user->organization_id === $game->league->organization_id) {
            return Response::allow();
        }

        return Response::deny('You do not have permission to share this game.');
    }

    /**
     * Determine if the user can share highlight
     */
    public function shareHighlight(User $user, Highlight $highlight): Response
    {
        if ($user->hasRole('admin')) {
            return Response::allow();
        }

        if ($user->hasRole('league_admin') && $user->organization_id === $highlight->game->league->organization_id) {
            return Response::allow();
        }

        if ($user->hasRole('broadcaster') && $user->organization_id === $highlight->game->league->organization_id) {
            return Response::allow();
        }

        return Response::deny('You do not have permission to share this highlight.');
    }

    /**
     * Determine if the user can view social media post
     */
    public function viewPost(User $user, SocialMediaPost $post): Response
    {
        if ($user->hasRole('admin')) {
            return Response::allow();
        }

        if ($user->hasRole('league_admin') && $user->organization_id === $post->organization_id) {
            return Response::allow();
        }

        if ($user->hasRole('broadcaster') && $user->organization_id === $post->organization_id) {
            return Response::allow();
        }

        return Response::deny('You do not have permission to view this post.');
    }

    /**
     * Determine if the user can delete social media post
     */
    public function deletePost(User $user, SocialMediaPost $post): Response
    {
        if ($user->hasRole('admin')) {
            return Response::allow();
        }

        if ($user->hasRole('league_admin') && $user->organization_id === $post->organization_id) {
            return Response::allow();
        }

        if ($user->hasRole('broadcaster') && $user->organization_id === $post->organization_id) {
            return Response::allow();
        }

        return Response::deny('You do not have permission to delete this post.');
    }
} 