<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class ClipDownload extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'highlight_id',
        'download_token',
        'format',
        'quality',
        'status',
        'file_path',
        'file_size',
        'expires_at',
        'downloaded_at',
        'error_message'
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'downloaded_at' => 'datetime'
    ];

    // Relationships
    public function user()
    {
        return $this->belongsTo(User::class);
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

    public function scopeReady($query)
    {
        return $query->where('status', 'ready');
    }

    public function scopeFailed($query)
    {
        return $query->where('status', 'failed');
    }

    public function scopeExpired($query)
    {
        return $query->where('expires_at', '<', now());
    }

    public function scopeValid($query)
    {
        return $query->where(function ($q) {
            $q->whereNull('expires_at')
              ->orWhere('expires_at', '>', now());
        });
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

    public function isReady()
    {
        return $this->status === 'ready';
    }

    public function isFailed()
    {
        return $this->status === 'failed';
    }

    public function isExpired()
    {
        return $this->expires_at && $this->expires_at->isPast();
    }

    public function isDownloaded()
    {
        return !is_null($this->downloaded_at);
    }

    public function getDownloadUrl()
    {
        return route('api.clips.download', ['token' => $this->download_token]);
    }

    public function markAsProcessing()
    {
        $this->update(['status' => 'processing']);
    }

    public function markAsReady($filePath, $fileSize)
    {
        $this->update([
            'status' => 'ready',
            'file_path' => $filePath,
            'file_size' => $fileSize
        ]);
    }

    public function markAsFailed($errorMessage)
    {
        $this->update([
            'status' => 'failed',
            'error_message' => $errorMessage
        ]);
    }

    public function markAsDownloaded()
    {
        $this->update(['downloaded_at' => now()]);
    }

    // Static Methods
    public static function generateToken()
    {
        return Str::random(32);
    }

    public static function createDownloadRequest($userId, $highlightId, $format = 'mp4', $quality = 'high', $expiresIn = null)
    {
        return self::create([
            'user_id' => $userId,
            'highlight_id' => $highlightId,
            'download_token' => self::generateToken(),
            'format' => $format,
            'quality' => $quality,
            'expires_at' => $expiresIn ? now()->add($expiresIn) : null
        ]);
    }
} 