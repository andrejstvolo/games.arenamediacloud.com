<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class GameAccess extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'game_id',
        'expires_at',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
    ];

    /**
     * Get the user that owns the access grant
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the game that the access grant is for
     */
    public function game()
    {
        return $this->belongsTo(Game::class);
    }

    /**
     * Check if the access grant is expired
     */
    public function isExpired()
    {
        return $this->expires_at->isPast();
    }

    /**
     * Get the remaining time for the access grant
     */
    public function remainingTime()
    {
        if ($this->isExpired()) {
            return 0;
        }

        return now()->diffInSeconds($this->expires_at);
    }
} 