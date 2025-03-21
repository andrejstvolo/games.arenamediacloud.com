namespace App\Providers;

use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;
use App\Models\{League, Team, Game, Advertisement, User, GameEvent};
use App\Policies\{LeaguePolicy, TeamPolicy, GamePolicy, AdvertisementPolicy, UserPolicy, GameEventPolicy};

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        League::class => LeaguePolicy::class,
        Team::class => TeamPolicy::class,
        Game::class => GamePolicy::class,
        Advertisement::class => AdvertisementPolicy::class,
        User::class => UserPolicy::class,
        GameEvent::class => GameEventPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        $this->registerPolicies();

        // Define roles
        Gate::define('super-admin', function (User $user) {
            return $user->role === 'super_admin';
        });

        Gate::define('admin', function (User $user) {
            return in_array($user->role, ['super_admin', 'admin']);
        });

        Gate::define('league-manager', function (User $user) {
            return in_array($user->role, ['super_admin', 'admin', 'league_manager']);
        });

        Gate::define('team-manager', function (User $user) {
            return in_array($user->role, ['super_admin', 'admin', 'league_manager', 'team_manager']);
        });

        Gate::define('game-official', function (User $user) {
            return in_array($user->role, ['super_admin', 'admin', 'league_manager', 'game_official']);
        });

        Gate::define('advertiser', function (User $user) {
            return in_array($user->role, ['super_admin', 'admin', 'advertiser']);
        });

        // Define specific abilities
        Gate::define('manage-system', function (User $user) {
            return $user->can('admin');
        });

        Gate::define('view-analytics', function (User $user) {
            return $user->can('admin') || $user->can('league-manager');
        });

        Gate::define('manage-users', function (User $user) {
            return $user->can('admin');
        });

        Gate::define('manage-leagues', function (User $user) {
            return $user->can('league-manager');
        });

        Gate::define('manage-teams', function (User $user) {
            return $user->can('team-manager');
        });

        Gate::define('manage-games', function (User $user) {
            return $user->can('game-official') || $user->can('league-manager');
        });

        Gate::define('manage-advertisements', function (User $user) {
            return $user->can('advertiser') || $user->can('admin');
        });

        Gate::define('access-api', function (User $user) {
            return $user->api_enabled;
        });
    }
} 