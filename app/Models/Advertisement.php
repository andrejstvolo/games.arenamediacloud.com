<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Advertisement extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'league_id',
        'name',
        'type',
        'media_url',
        'click_url',
        'dimensions',
        'duration',
        'start_date',
        'end_date',
        'is_active',
        'targeting',
        'schedule',
        'impressions',
        'clicks',
        'settings'
    ];

    protected $casts = [
        'dimensions' => 'array',
        'targeting' => 'array',
        'schedule' => 'array',
        'settings' => 'array',
        'start_date' => 'datetime',
        'end_date' => 'datetime',
        'is_active' => 'boolean',
        'impressions' => 'integer',
        'clicks' => 'integer'
    ];

    /**
     * The advertisement types available
     */
    const TYPES = [
        'banner',
        'video',
        'overlay'
    ];

    /**
     * Get the league this advertisement belongs to
     */
    public function league()
    {
        return $this->belongsTo(League::class);
    }

    /**
     * Get the games this advertisement is scheduled for
     */
    public function games()
    {
        return $this->belongsToMany(Game::class)
            ->withPivot(['scheduled_time', 'duration', 'status'])
            ->withTimestamps();
    }

    /**
     * Check if the advertisement is currently active
     */
    public function isActive()
    {
        if (!$this->is_active) {
            return false;
        }

        $now = now();
        return $this->start_date <= $now && 
               ($this->end_date === null || $this->end_date >= $now);
    }

    /**
     * Record an impression
     */
    public function recordImpression()
    {
        $this->increment('impressions');
    }

    /**
     * Record a click
     */
    public function recordClick()
    {
        $this->increment('clicks');
    }

    /**
     * Get the click-through rate
     */
    public function getClickThroughRateAttribute()
    {
        if ($this->impressions === 0) {
            return 0;
        }
        return ($this->clicks / $this->impressions) * 100;
    }

    /**
     * Schedule the advertisement for a game
     */
    public function scheduleForGame(Game $game, $scheduledTime, $duration = null)
    {
        return $this->games()->attach($game->id, [
            'scheduled_time' => $scheduledTime,
            'duration' => $duration ?? $this->duration,
            'status' => 'scheduled'
        ]);
    }

    /**
     * Check if the advertisement matches targeting criteria
     */
    public function matchesTargeting($criteria)
    {
        foreach ($criteria as $key => $value) {
            if (!isset($this->targeting[$key]) || $this->targeting[$key] !== $value) {
                return false;
            }
        }
        return true;
    }

    /**
     * Scope a query to only include active advertisements
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true)
            ->where(function ($query) {
                $query->where('start_date', '<=', now())
                    ->where(function ($query) {
                        $query->whereNull('end_date')
                            ->orWhere('end_date', '>=', now());
                    });
            });
    }

    /**
     * Scope a query to only include advertisements of a specific type
     */
    public function scopeOfType($query, $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Get the formatted duration
     */
    public function getFormattedDurationAttribute()
    {
        return $this->duration . ' seconds';
    }

    /**
     * Get the status of the advertisement
     */
    public function getStatusAttribute()
    {
        if (!$this->is_active) {
            return 'inactive';
        }

        $now = now();
        if ($this->start_date > $now) {
            return 'pending';
        }
        if ($this->end_date && $this->end_date < $now) {
            return 'expired';
        }
        return 'active';
    }
} 