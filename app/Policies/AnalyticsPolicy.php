<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Game;
use App\Models\League;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Auth\Access\Response;

class AnalyticsPolicy
{
    use HandlesAuthorization;

    /**
     * Determine if the user can view game analytics
     */
    public function viewAnalytics(User $user, Game $game): Response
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

        return Response::deny('You do not have permission to view analytics for this game.');
    }

    /**
     * Determine if the user can view league analytics
     */
    public function viewLeagueAnalytics(User $user, League $league): Response
    {
        if ($user->hasRole('admin')) {
            return Response::allow();
        }

        if ($user->hasRole('league_admin') && $user->organization_id === $league->organization_id) {
            return Response::allow();
        }

        return Response::deny('You do not have permission to view analytics for this league.');
    }

    /**
     * Determine if the user can view system metrics
     */
    public function viewSystemMetrics(User $user): Response
    {
        if ($user->hasRole('admin')) {
            return Response::allow();
        }

        return Response::deny('You do not have permission to view system metrics.');
    }

    /**
     * Determine if the user can generate reports
     */
    public function generateReports(User $user): Response
    {
        if ($user->hasRole('admin')) {
            return Response::allow();
        }

        if ($user->hasRole('league_admin')) {
            return Response::allow();
        }

        return Response::deny('You do not have permission to generate reports.');
    }

    /**
     * Determine if the user can export reports
     */
    public function exportReports(User $user): Response
    {
        if ($user->hasRole('admin')) {
            return Response::allow();
        }

        if ($user->hasRole('league_admin')) {
            return Response::allow();
        }

        return Response::deny('You do not have permission to export reports.');
    }
} 