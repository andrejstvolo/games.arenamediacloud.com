<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Advertiser extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'company_name',
        'description',
        'website',
        'logo_url',
        'balance',
        'is_active',
        'settings'
    ];

    protected $casts = [
        'balance' => 'decimal:2',
        'is_active' => 'boolean',
        'settings' => 'array'
    ];

    public function campaigns(): HasMany
    {
        return $this->hasMany(AdCampaign::class);
    }

    public function activeCampaigns(): HasMany
    {
        return $this->campaigns()->where('status', 'active');
    }

    public function getActiveBalanceAttribute(): float
    {
        return $this->balance - $this->campaigns()
            ->where('status', 'active')
            ->sum('budget');
    }
} 