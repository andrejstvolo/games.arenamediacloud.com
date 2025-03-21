<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Highlight extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'game_id',
        'title',
        'description',
        'start_time',
        'duration',
        'clip_url',
        'thumbnail_url',
        'detection_confidence',
        'event_type',
        'status',
        'processing_data',
        'export_data',
        'metadata',
    ];

    protected $casts = [
        'start_time' => 'datetime',
        'duration' => 'integer',
        'detection_confidence' => 'float',
        'processing_data' => 'array',
        'export_data' => 'array',
        'metadata' => 'array',
    ];

    /**
     * Get the game that owns the highlight.
     */
    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    /**
     * Check if the highlight is ready for export
     */
    public function isReadyForExport(): bool
    {
        return $this->status === 'processed';
    }

    /**
     * Check if the highlight has been exported to a specific platform
     */
    public function isExportedTo(string $platform): bool
    {
        return isset($this->export_data[$platform]) && 
               $this->export_data[$platform]['status'] === 'completed';
    }

    /**
     * Get the export URL for a specific platform
     */
    public function getExportUrl(string $platform): ?string
    {
        return $this->export_data[$platform]['url'] ?? null;
    }

    /**
     * Get formatted duration
     */
    public function getFormattedDuration(): string
    {
        $minutes = floor($this->duration / 60);
        $seconds = $this->duration % 60;
        return sprintf('%02d:%02d', $minutes, $seconds);
    }

    /**
     * Get event type label
     */
    public function getEventTypeLabel(): string
    {
        $labels = [
            'scoring' => 'Score',
            'fouls' => 'Foul',
            'timeouts' => 'Timeout',
            'crowd_reaction' => 'Crowd Reaction',
            'player_reactions' => 'Player Reaction',
            'celebrations' => 'Celebration',
        ];

        return $labels[$this->event_type] ?? $this->event_type;
    }
} 