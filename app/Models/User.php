namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * User roles
     */
    public const ROLE_SUPER_ADMIN = 'super_admin';
    public const ROLE_ADMIN = 'admin';
    public const ROLE_LEAGUE_MANAGER = 'league_manager';
    public const ROLE_TEAM_MANAGER = 'team_manager';
    public const ROLE_GAME_OFFICIAL = 'game_official';
    public const ROLE_ADVERTISER = 'advertiser';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'api_enabled',
        'last_login_at',
        'last_login_ip',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'api_enabled' => 'boolean',
        'last_login_at' => 'datetime',
    ];

    /**
     * Get all available roles
     */
    public static function getRoles(): array
    {
        return [
            self::ROLE_SUPER_ADMIN => 'Super Administrator',
            self::ROLE_ADMIN => 'Administrator',
            self::ROLE_LEAGUE_MANAGER => 'League Manager',
            self::ROLE_TEAM_MANAGER => 'Team Manager',
            self::ROLE_GAME_OFFICIAL => 'Game Official',
            self::ROLE_ADVERTISER => 'Advertiser',
        ];
    }

    /**
     * Check if user has a specific role
     */
    public function hasRole(string $role): bool
    {
        return $this->role === $role;
    }

    /**
     * Check if user has any of the given roles
     */
    public function hasAnyRole(array $roles): bool
    {
        return in_array($this->role, $roles);
    }

    /**
     * Get managed leagues
     */
    public function managedLeagues()
    {
        return $this->hasMany(League::class, 'manager_id');
    }

    /**
     * Get managed teams
     */
    public function managedTeams()
    {
        return $this->hasMany(Team::class, 'manager_id');
    }

    /**
     * Get officiated games
     */
    public function officiatedGames()
    {
        return $this->hasMany(Game::class, 'official_id');
    }

    /**
     * Get user's advertisements
     */
    public function advertisements()
    {
        return $this->hasMany(Advertisement::class, 'advertiser_id');
    }

    /**
     * Check if user can access API
     */
    public function canAccessApi(): bool
    {
        return $this->api_enabled;
    }

    /**
     * Get user's role display name
     */
    public function getRoleDisplayName(): string
    {
        return self::getRoles()[$this->role] ?? 'Unknown Role';
    }

    /**
     * Update last login information
     */
    public function updateLastLogin(string $ip): void
    {
        $this->update([
            'last_login_at' => now(),
            'last_login_ip' => $ip,
        ]);
    }
} 