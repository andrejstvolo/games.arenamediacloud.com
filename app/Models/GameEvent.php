<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class GameEvent extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'game_id',
        'type',
        'description',
        'data',
        'timestamp',
        'period',
        'is_highlight',
        'clip_url',
        'metadata'
    ];

    protected $casts = [
        'data' => 'array',
        'metadata' => 'array',
        'timestamp' => 'datetime',
        'is_highlight' => 'boolean'
    ];

    /**
     * The event types that are considered highlights
     */
    const HIGHLIGHT_TYPES = [
        'score',
        'three_pointer',
        'dunk',
        'block',
        'steal',
        'assist'
    ];

    /**
     * Get the game this event belongs to
     */
    public function game()
    {
        return $this->belongsTo(Game::class);
    }

    /**
     * Get the league this event belongs to through the game
     */
    public function league()
    {
        return $this->hasOneThrough(
            League::class,
            Game::class,
            'id',
            'id',
            'game_id',
            'league_id'
        );
    }

    /**
     * Create a new game event
     */
    public static function createEvent($gameId, $type, $description, $data = [], $options = [])
    {
        $event = new static([
            'game_id' => $gameId,
            'type' => $type,
            'description' => $description,
            'data' => $data,
            'timestamp' => $options['timestamp'] ?? now(),
            'period' => $options['period'] ?? null,
            'is_highlight' => $options['is_highlight'] ?? in_array($type, self::HIGHLIGHT_TYPES),
            'clip_url' => $options['clip_url'] ?? null,
            'metadata' => $options['metadata'] ?? []
        ]);

        $event->save();

        // Broadcast event if it's a highlight
        if ($event->is_highlight) {
            broadcast(new GameHighlight($event))->toOthers();
        }

        return $event;
    }

    /**
     * Scope a query to only include highlights
     */
    public function scopeHighlights($query)
    {
        return $query->where('is_highlight', true);
    }

    /**
     * Scope a query to only include events of a specific type
     */
    public function scopeOfType($query, $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Scope a query to only include events from a specific period
     */
    public function scopeInPeriod($query, $period)
    {
        return $query->where('period', $period);
    }

    /**
     * Get the formatted timestamp
     */
    public function getFormattedTimestampAttribute()
    {
        return $this->timestamp->format('H:i:s');
    }

    /**
     * Get the event icon based on type
     */
    public function getIconAttribute()
    {
        return match($this->type) {
            'score' => 'basketball',
            'three_pointer' => 'target',
            'dunk' => 'trending-up',
            'block' => 'shield',
            'steal' => 'zap',
            'assist' => 'users',
            'timeout' => 'clock',
            'foul' => 'alert-triangle',
            'substitution' => 'refresh-cw',
            default => 'activity'
        };
    }

    /**
     * Get the event color based on type
     */
    public function getColorAttribute()
    {
        return match($this->type) {
            'score', 'three_pointer', 'dunk' => 'green',
            'block', 'steal' => 'blue',
            'foul' => 'red',
            'timeout' => 'yellow',
            default => 'gray'
        };
    }
} 