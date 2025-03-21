<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SocialMediaPost extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'game_id',
        'highlight_id',
        'platform',
        'post_id',
        'status',
        'content',
        'media_urls',
        'platform_metadata',
        'scheduled_for',
        'published_at',
        'error_message'
    ];

    protected $casts = [
        'media_urls' => 'array',
        'platform_metadata' => 'array',
        'scheduled_for' => 'datetime',
        'published_at' => 'datetime'
    ];

    // Relationships
    public function game()
    {
        return $this->belongsTo(Game::class);
    }

    public function highlight()
    {
        return $this->belongsTo(Highlight::class);
    }

    // Query Scopes
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeProcessing($query)
    {
        return $query->where('status', 'processing');
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'published');
    }

    public function scopeFailed($query)
    {
        return $query->where('status', 'failed');
    }

    public function scopeScheduled($query)
    {
        return $query->whereNotNull('scheduled_for')
            ->where('scheduled_for', '>', now());
    }

    public function scopeForPlatform($query, $platform)
    {
        return $query->where('platform', $platform);
    }

    // Helper Methods
    public function isPending()
    {
        return $this->status === 'pending';
    }

    public function isProcessing()
    {
        return $this->status === 'processing';
    }

    public function isPublished()
    {
        return $this->status === 'published';
    }

    public function isFailed()
    {
        return $this->status === 'failed';
    }

    public function isScheduled()
    {
        return $this->scheduled_for && $this->scheduled_for->isFuture();
    }

    public function getMediaUrl($type = 'video')
    {
        return $this->media_urls[$type] ?? null;
    }

    public function getPlatformMetadata($key = null)
    {
        if ($key) {
            return $this->platform_metadata[$key] ?? null;
        }
        return $this->platform_metadata;
    }

    public function markAsProcessing()
    {
        $this->update(['status' => 'processing']);
    }

    public function markAsPublished($postId = null)
    {
        $this->update([
            'status' => 'published',
            'post_id' => $postId,
            'published_at' => now()
        ]);
    }

    public function markAsFailed($errorMessage)
    {
        $this->update([
            'status' => 'failed',
            'error_message' => $errorMessage
        ]);
    }

    public function reschedule($scheduledFor)
    {
        $this->update([
            'status' => 'pending',
            'scheduled_for' => $scheduledFor,
            'error_message' => null
        ]);
    }
} 