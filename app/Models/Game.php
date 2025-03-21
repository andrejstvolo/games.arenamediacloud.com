<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class Game extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'league_id',
        'home_team_id',
        'away_team_id',
        'start_time',
        'end_time',
        'venue',
        'status',
        'period',
        'home_score',
        'away_score',
        'broadcast_url',
        'external_id',
        'settings',
        'analytics',
        'stream_id',
        'stream_url',
        'stream_status',
        'ingest_id',
        'ingest_url',
        'ingest_status',
    ];

    protected $casts = [
        'start_time' => 'datetime',
        'end_time' => 'datetime',
        'settings' => 'array',
        'analytics' => 'array',
        'home_score' => 'integer',
        'away_score' => 'integer',
        'stream_status' => 'string',
        'ingest_status' => 'string',
    ];

    /**
     * The attributes that should be appended to arrays.
     */
    protected $appends = ['winner', 'loser'];

    /**
     * Get the league this game belongs to
     */
    public function league()
    {
        return $this->belongsTo(League::class);
    }

    /**
     * Get the home team
     */
    public function homeTeam()
    {
        return $this->belongsTo(Team::class, 'home_team_id');
    }

    /**
     * Get the away team
     */
    public function awayTeam()
    {
        return $this->belongsTo(Team::class, 'away_team_id');
    }

    /**
     * Get the events for this game
     */
    public function events()
    {
        return $this->hasMany(GameEvent::class)->orderBy('timestamp');
    }

    /**
     * Get the advertisements scheduled for this game
     */
    public function advertisements()
    {
        return $this->belongsToMany(Advertisement::class)
            ->withPivot(['scheduled_time', 'duration', 'status'])
            ->withTimestamps();
    }

    /**
     * Get the winning team
     */
    public function getWinnerAttribute()
    {
        if ($this->status !== 'finished') {
            return null;
        }
        return $this->home_score > $this->away_score ? $this->homeTeam : $this->awayTeam;
    }

    /**
     * Get the losing team
     */
    public function getLoserAttribute()
    {
        if ($this->status !== 'finished') {
            return null;
        }
        return $this->home_score < $this->away_score ? $this->homeTeam : $this->awayTeam;
    }

    /**
     * Check if the game is live
     */
    public function getIsLiveAttribute()
    {
        return $this->status === 'live';
    }

    /**
     * Get the game duration in minutes
     */
    public function getDurationAttribute()
    {
        if (!$this->end_time) {
            return null;
        }
        return $this->end_time->diffInMinutes($this->start_time);
    }

    /**
     * Update game score
     */
    public function updateScore($homeScore, $awayScore, $period = null)
    {
        $this->home_score = $homeScore;
        $this->away_score = $awayScore;
        
        if ($period) {
            $this->period = $period;
        }
        
        $this->save();

        // Broadcast score update
        broadcast(new GameScoreUpdated($this))->toOthers();
    }

    /**
     * End the game and update team statistics
     */
    public function endGame()
    {
        $this->status = 'finished';
        $this->end_time = now();
        $this->save();

        // Update team statistics
        $this->homeTeam->updateStats(
            $this->home_score,
            $this->away_score,
            $this->home_score > $this->away_score
        );

        $this->awayTeam->updateStats(
            $this->away_score,
            $this->home_score,
            $this->away_score > $this->home_score
        );

        // Broadcast game ended
        broadcast(new GameEnded($this))->toOthers();
    }

    /**
     * Scope a query to only include live games
     */
    public function scopeLive($query)
    {
        return $query->where('status', 'live');
    }

    /**
     * Scope a query to only include upcoming games
     */
    public function scopeUpcoming($query)
    {
        return $query->where('status', 'scheduled')
            ->where('start_time', '>', now())
            ->orderBy('start_time');
    }

    /**
     * Scope a query to only include finished games
     */
    public function scopeFinished($query)
    {
        return $query->where('status', 'finished')
            ->orderBy('start_time', 'desc');
    }

    /**
     * Get the pay-per-view price for this game
     */
    public function getPayPerViewPriceAttribute()
    {
        return $this->custom_price ?? config('payment.pay_per_view.default_price');
    }

    /**
     * Check if a user has access to this game
     */
    public function hasUserAccess(User $user)
    {
        return $this->accessGrants()
            ->where('user_id', $user->id)
            ->where('expires_at', '>', now())
            ->exists();
    }

    /**
     * Grant access to a user
     */
    public function grantAccess(User $user, Carbon $expiresAt)
    {
        return $this->accessGrants()->create([
            'user_id' => $user->id,
            'expires_at' => $expiresAt,
        ]);
    }

    /**
     * Get the access grants for this game
     */
    public function accessGrants()
    {
        return $this->hasMany(GameAccess::class);
    }

    /**
     * Check if the game is currently streaming
     */
    public function isStreaming(): bool
    {
        return $this->stream_status === 'live';
    }

    /**
     * Check if the game has an active ingest point
     */
    public function hasActiveIngest(): bool
    {
        return $this->ingest_status === 'active';
    }

    /**
     * Get the streaming URL for the game
     */
    public function getStreamingUrl(): ?string
    {
        if (!$this->isStreaming()) {
            return null;
        }

        return $this->stream_url;
    }
} 