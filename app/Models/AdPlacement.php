<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdPlacement extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'ad_campaign_id',
        'ad_space_id',
        'game_id',
        'bid_amount',
        'status',
        'scheduled_time',
        'start_time',
        'end_time',
        'performance_metrics',
        'targeting_criteria'
    ];

    protected $casts = [
        'bid_amount' => 'decimal:2',
        'scheduled_time' => 'datetime',
        'start_time' => 'datetime',
        'end_time' => 'datetime',
        'performance_metrics' => 'array',
        'targeting_criteria' => 'array'
    ];

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(AdCampaign::class);
    }

    public function space(): BelongsTo
    {
        return $this->belongsTo(AdSpace::class);
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    public function getDurationAttribute(): int
    {
        return $this->space->duration ?? 0;
    }

    public function getPerformanceAttribute(): array
    {
        return $this->performance_metrics ?? [
            'impressions' => 0,
            'clicks' => 0,
            'ctr' => 0,
            'cost' => 0,
            'cpc' => 0
        ];
    }

    public function getIsActiveAttribute(): bool
    {
        return $this->status === 'active' && 
               $this->start_time <= now() && 
               $this->end_time >= now();
    }

    public function getIsCompletedAttribute(): bool
    {
        return $this->status === 'completed' || 
               ($this->end_time && $this->end_time < now());
    }
} 