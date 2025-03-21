<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Team extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'league_id',
        'name',
        'city',
        'country',
        'venue',
        'external_id',
        'logo_url',
        'settings',
        'wins',
        'losses',
        'points_for',
        'points_against'
    ];

    protected $casts = [
        'settings' => 'array',
        'wins' => 'integer',
        'losses' => 'integer',
        'points_for' => 'integer',
        'points_against' => 'integer'
    ];

    /**
     * Get the league this team belongs to
     */
    public function league()
    {
        return $this->belongsTo(League::class);
    }

    /**
     * Get home games for this team
     */
    public function homeGames()
    {
        return $this->hasMany(Game::class, 'home_team_id');
    }

    /**
     * Get away games for this team
     */
    public function awayGames()
    {
        return $this->hasMany(Game::class, 'away_team_id');
    }

    /**
     * Get all games for this team
     */
    public function games()
    {
        return Game::where(function ($query) {
            $query->where('home_team_id', $this->id)
                  ->orWhere('away_team_id', $this->id);
        });
    }

    /**
     * Get upcoming games for this team
     */
    public function upcomingGames()
    {
        return $this->games()
            ->where('status', 'scheduled')
            ->where('start_time', '>', now())
            ->orderBy('start_time');
    }

    /**
     * Get the win percentage for this team
     */
    public function getWinPercentageAttribute()
    {
        $totalGames = $this->wins + $this->losses;
        return $totalGames > 0 ? $this->wins / $totalGames : 0;
    }

    /**
     * Get the average points scored per game
     */
    public function getAveragePointsForAttribute()
    {
        $totalGames = $this->wins + $this->losses;
        return $totalGames > 0 ? $this->points_for / $totalGames : 0;
    }

    /**
     * Get the average points allowed per game
     */
    public function getAveragePointsAgainstAttribute()
    {
        $totalGames = $this->wins + $this->losses;
        return $totalGames > 0 ? $this->points_against / $totalGames : 0;
    }

    /**
     * Get the point differential
     */
    public function getPointDifferentialAttribute()
    {
        return $this->points_for - $this->points_against;
    }

    /**
     * Update team statistics after a game
     */
    public function updateStats($pointsScored, $pointsAllowed, $won = null)
    {
        $this->points_for += $pointsScored;
        $this->points_against += $pointsAllowed;
        
        if ($won !== null) {
            if ($won) {
                $this->wins++;
            } else {
                $this->losses++;
            }
        }
        
        $this->save();
    }
} 