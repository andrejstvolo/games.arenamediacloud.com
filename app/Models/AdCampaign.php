<?php


namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AdCampaign extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'advertiser_id',
        'name',
        'description',
        'budget',
        'daily_budget',
        'start_date',
        'end_date',
        'status',
        'targeting',
        'creative_assets',
        'performance_metrics'
    ];

    protected $casts = [
        'budget' => 'decimal:2',
        'daily_budget' => 'decimal:2',
        'start_date' => 'datetime',
        'end_date' => 'datetime',
        'targeting' => 'array',
        'creative_assets' => 'array',
        'performance_metrics' => 'array'
    ];

    public function advertiser(): BelongsTo
    {
        return $this->belongsTo(Advertiser::class);
    }

    public function placements(): HasMany
    {
        return $this->hasMany(AdPlacement::class);
    }

    public function activePlacements(): HasMany
    {
        return $this->placements()->where('status', 'active');
    }

    public function getSpentBudgetAttribute(): float
    {
        return $this->placements()
            ->where('status', 'completed')
            ->sum('bid_amount');
    }

    public function getRemainingBudgetAttribute(): float
    {
        return $this->budget - $this->spent_budget;
    }

    public function getDailySpentAttribute(): float
    {
        return $this->placements()
            ->where('status', 'completed')
            ->whereDate('end_time', today())
            ->sum('bid_amount');
    }
} 