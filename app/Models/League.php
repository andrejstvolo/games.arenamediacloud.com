<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class League extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'display_name',
        'description',
        'sport_type',
        'country',
        'timezone',
        'external_id',
        'logo_url',
        'settings',
        'broadcast_settings',
        'ad_settings',
        'integration_settings'
    ];

    protected $casts = [
        'settings' => 'array',
        'broadcast_settings' => 'array',
        'ad_settings' => 'array',
        'integration_settings' => 'array'
    ];

    /**
     * Get the teams in this league
     */
    public function teams()
    {
        return $this->hasMany(Team::class);
    }

    /**
     * Get the games in this league
     */
    public function games()
    {
        return $this->hasMany(Game::class);
    }

    /**
     * Get active games in this league
     */
    public function activeGames()
    {
        return $this->games()->where('status', 'live');
    }

    /**
     * Get upcoming games in this league
     */
    public function upcomingGames()
    {
        return $this->games()
            ->where('status', 'scheduled')
            ->where('start_time', '>', now())
            ->orderBy('start_time');
    }

    /**
     * Get the advertisements associated with this league
     */
    public function advertisements()
    {
        return $this->hasMany(Advertisement::class);
    }

    /**
     * Get the game events for this league
     */
    public function gameEvents()
    {
        return $this->hasManyThrough(GameEvent::class, Game::class);
    }

    /**
     * Get the default broadcast settings
     */
    public function getDefaultBroadcastSettingsAttribute()
    {
        return [
            'default_stream_quality' => '1080p',
            'max_bitrate' => 8000,
            'enable_dvr' => true,
            'enable_chat' => true,
            'low_latency' => true,
            'chat_moderation' => true
        ];
    }

    /**
     * Get the default ad settings
     */
    public function getDefaultAdSettingsAttribute()
    {
        return [
            'frequency' => 15, // minutes
            'max_duration' => 30, // seconds
            'skippable' => true,
            'skip_delay' => 5 // seconds
        ];
    }

    /**
     * Get the default integration settings
     */
    public function getDefaultIntegrationSettingsAttribute()
    {
        return [
            'fiba_api_key' => null,
            'sync_interval' => 5, // minutes
            'auto_sync' => false
        ];
    }

    /**
     * Boot the model
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($league) {
            // Set default settings if not provided
            if (empty($league->broadcast_settings)) {
                $league->broadcast_settings = $league->default_broadcast_settings;
            }
            if (empty($league->ad_settings)) {
                $league->ad_settings = $league->default_ad_settings;
            }
            if (empty($league->integration_settings)) {
                $league->integration_settings = $league->default_integration_settings;
            }
        });
    }
} 