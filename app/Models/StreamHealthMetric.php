<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class StreamHealthMetric extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'game_id',
        'stream_id',
        'server_id',
        'status',
        'viewer_count',
        'bitrate',
        'fps',
        'resolution_width',
        'resolution_height',
        'cpu_usage',
        'memory_usage',
        'network_usage',
        'latency',
        'packet_loss',
        'error_details',
        'last_updated_at'
    ];

    protected $casts = [
        'error_details' => 'array',
        'last_updated_at' => 'datetime'
    ];

    // Relationships
    public function game()
    {
        return $this->belongsTo(Game::class);
    }

    // Query Scopes
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeInactive($query)
    {
        return $query->where('status', 'inactive');
    }

    public function scopeError($query)
    {
        return $query->where('status', 'error');
    }

    public function scopeForGame($query, $gameId)
    {
        return $query->where('game_id', $gameId);
    }

    public function scopeForStream($query, $streamId)
    {
        return $query->where('stream_id', $streamId);
    }

    public function scopeForServer($query, $serverId)
    {
        return $query->where('server_id', $serverId);
    }

    public function scopeRecent($query)
    {
        return $query->where('last_updated_at', '>=', now()->subMinutes(5));
    }

    // Helper Methods
    public function isActive()
    {
        return $this->status === 'active';
    }

    public function isInactive()
    {
        return $this->status === 'inactive';
    }

    public function hasError()
    {
        return $this->status === 'error';
    }

    public function getResolution()
    {
        if ($this->resolution_width && $this->resolution_height) {
            return "{$this->resolution_width}x{$this->resolution_height}";
        }
        return null;
    }

    public function getQuality()
    {
        if ($this->bitrate) {
            if ($this->bitrate >= 4000) return '4K';
            if ($this->bitrate >= 2500) return '1080p';
            if ($this->bitrate >= 1000) return '720p';
            if ($this->bitrate >= 500) return '480p';
            return '360p';
        }
        return null;
    }

    public function getErrorDetails($key = null)
    {
        if ($key) {
            return $this->error_details[$key] ?? null;
        }
        return $this->error_details;
    }

    public function isHealthy()
    {
        return $this->isActive() &&
               $this->cpu_usage < 80 &&
               $this->memory_usage < 80 &&
               $this->network_usage < 80 &&
               $this->latency < 2000 &&
               $this->packet_loss < 5;
    }

    public function getHealthStatus()
    {
        if (!$this->isActive()) {
            return 'offline';
        }

        if ($this->isHealthy()) {
            return 'healthy';
        }

        if ($this->cpu_usage >= 90 || $this->memory_usage >= 90) {
            return 'critical';
        }

        if ($this->latency >= 5000 || $this->packet_loss >= 10) {
            return 'poor';
        }

        return 'warning';
    }

    public function getHealthScore()
    {
        if (!$this->isActive()) {
            return 0;
        }

        $score = 100;

        // CPU Usage (max 30 points)
        if ($this->cpu_usage > 80) {
            $score -= 30;
        } elseif ($this->cpu_usage > 60) {
            $score -= 15;
        }

        // Memory Usage (max 30 points)
        if ($this->memory_usage > 80) {
            $score -= 30;
        } elseif ($this->memory_usage > 60) {
            $score -= 15;
        }

        // Network Usage (max 20 points)
        if ($this->network_usage > 80) {
            $score -= 20;
        } elseif ($this->network_usage > 60) {
            $score -= 10;
        }

        // Latency (max 10 points)
        if ($this->latency > 5000) {
            $score -= 10;
        } elseif ($this->latency > 2000) {
            $score -= 5;
        }

        // Packet Loss (max 10 points)
        if ($this->packet_loss > 10) {
            $score -= 10;
        } elseif ($this->packet_loss > 5) {
            $score -= 5;
        }

        return max(0, $score);
    }
} 