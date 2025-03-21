<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Caption extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<string>
     */
    protected $fillable = [
        'game_id',
        'video_url',
        'caption_file_url',
        'status',
        'settings',
        'metadata',
        'error_message',
        'processed_at'
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'settings' => 'array',
        'metadata' => 'array',
        'processed_at' => 'datetime'
    ];

    /**
     * Get the game that owns the caption.
     */
    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    /**
     * Scope a query to only include pending captions.
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /**
     * Scope a query to only include processing captions.
     */
    public function scopeProcessing($query)
    {
        return $query->where('status', 'processing');
    }

    /**
     * Scope a query to only include completed captions.
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    /**
     * Scope a query to only include failed captions.
     */
    public function scopeFailed($query)
    {
        return $query->where('status', 'failed');
    }

    /**
     * Get the caption language.
     */
    public function getLanguage(): ?string
    {
        return $this->metadata['language'] ?? null;
    }

    /**
     * Get the caption format.
     */
    public function getFormat(): ?string
    {
        return $this->metadata['format'] ?? null;
    }

    /**
     * Check if the caption is ready for download.
     */
    public function isReady(): bool
    {
        return $this->status === 'completed' && !empty($this->caption_file_url);
    }

    /**
     * Mark the caption as processed.
     */
    public function markAsProcessed(): bool
    {
        return $this->update([
            'status' => 'completed',
            'processed_at' => now()
        ]);
    }

    /**
     * Mark the caption as failed.
     */
    public function markAsFailed(string $errorMessage): bool
    {
        return $this->update([
            'status' => 'failed',
            'error_message' => $errorMessage
        ]);
    }

    /**
     * Update the caption file URL.
     */
    public function updateCaptionFileUrl(string $url): bool
    {
        return $this->update([
            'caption_file_url' => $url
        ]);
    }
} 