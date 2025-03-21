namespace App\Policies;

use App\Models\League;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class LeaguePolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any leagues.
     */
    public function viewAny(User $user): bool
    {
        return true; // All authenticated users can view leagues
    }

    /**
     * Determine whether the user can view the league.
     */
    public function view(User $user, League $league): bool
    {
        return true; // All authenticated users can view league details
    }

    /**
     * Determine whether the user can create leagues.
     */
    public function create(User $user): bool
    {
        return $user->can('league-manager');
    }

    /**
     * Determine whether the user can update the league.
     */
    public function update(User $user, League $league): bool
    {
        // League managers can only update their own leagues
        if ($user->role === 'league_manager') {
            return $league->manager_id === $user->id;
        }

        return $user->can('admin');
    }

    /**
     * Determine whether the user can delete the league.
     */
    public function delete(User $user, League $league): bool
    {
        return $user->can('admin');
    }

    /**
     * Determine whether the user can restore the league.
     */
    public function restore(User $user, League $league): bool
    {
        return $user->can('admin');
    }

    /**
     * Determine whether the user can permanently delete the league.
     */
    public function forceDelete(User $user, League $league): bool
    {
        return $user->can('super-admin');
    }

    /**
     * Determine whether the user can manage teams in the league.
     */
    public function manageTeams(User $user, League $league): bool
    {
        if ($user->role === 'league_manager') {
            return $league->manager_id === $user->id;
        }

        return $user->can('admin');
    }

    /**
     * Determine whether the user can manage games in the league.
     */
    public function manageGames(User $user, League $league): bool
    {
        if ($user->role === 'league_manager') {
            return $league->manager_id === $user->id;
        }

        return $user->can('admin');
    }

    /**
     * Determine whether the user can view league statistics.
     */
    public function viewStatistics(User $user, League $league): bool
    {
        return $user->can('view-analytics') || 
               ($user->role === 'league_manager' && $league->manager_id === $user->id);
    }

    /**
     * Determine whether the user can manage league settings.
     */
    public function manageSettings(User $user, League $league): bool
    {
        if ($user->role === 'league_manager') {
            return $league->manager_id === $user->id;
        }

        return $user->can('admin');
    }

    /**
     * Determine whether the user can sync league data with external APIs.
     */
    public function syncExternalData(User $user, League $league): bool
    {
        if ($user->role === 'league_manager') {
            return $league->manager_id === $user->id;
        }

        return $user->can('admin');
    }
} 