<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdSpaceTargeting extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<string>
     */
    protected $fillable = [
        'ad_space_id',
        'audience_demographics',
        'audience_interests',
        'device_targeting',
        'time_targeting',
        'location_targeting',
        'behavioral_targeting',
        'custom_criteria',
        'is_active',
        'last_updated_at'
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'audience_demographics' => 'array',
        'audience_interests' => 'array',
        'device_targeting' => 'array',
        'time_targeting' => 'array',
        'location_targeting' => 'array',
        'behavioral_targeting' => 'array',
        'custom_criteria' => 'array',
        'is_active' => 'boolean',
        'last_updated_at' => 'datetime'
    ];

    /**
     * Get the ad space that owns the targeting.
     */
    public function adSpace(): BelongsTo
    {
        return $this->belongsTo(AdSpace::class);
    }

    /**
     * Scope a query to only include active targeting.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope a query to only include targeting updated within a specific period.
     */
    public function scopeRecentlyUpdated($query, int $days = 7)
    {
        return $query->where('last_updated_at', '>=', now()->subDays($days));
    }

    /**
     * Get audience demographics.
     */
    public function getAudienceDemographics(): array
    {
        return $this->audience_demographics ?? [];
    }

    /**
     * Get audience interests.
     */
    public function getAudienceInterests(): array
    {
        return $this->audience_interests ?? [];
    }

    /**
     * Get device targeting.
     */
    public function getDeviceTargeting(): array
    {
        return $this->device_targeting ?? [];
    }

    /**
     * Get time targeting.
     */
    public function getTimeTargeting(): array
    {
        return $this->time_targeting ?? [];
    }

    /**
     * Get location targeting.
     */
    public function getLocationTargeting(): array
    {
        return $this->location_targeting ?? [];
    }

    /**
     * Get behavioral targeting.
     */
    public function getBehavioralTargeting(): array
    {
        return $this->behavioral_targeting ?? [];
    }

    /**
     * Get custom criteria.
     */
    public function getCustomCriteria(): array
    {
        return $this->custom_criteria ?? [];
    }

    /**
     * Update targeting criteria.
     */
    public function updateTargeting(array $data): void
    {
        $this->update(array_merge($data, [
            'last_updated_at' => now()
        ]));
    }

    /**
     * Check if targeting matches user criteria.
     */
    public function matchesUser(array $userData): bool
    {
        // Check demographics
        if (!$this->matchesDemographics($userData)) {
            return false;
        }

        // Check interests
        if (!$this->matchesInterests($userData)) {
            return false;
        }

        // Check device
        if (!$this->matchesDevice($userData)) {
            return false;
        }

        // Check time
        if (!$this->matchesTime($userData)) {
            return false;
        }

        // Check location
        if (!$this->matchesLocation($userData)) {
            return false;
        }

        // Check behavior
        if (!$this->matchesBehavior($userData)) {
            return false;
        }

        // Check custom criteria
        if (!$this->matchesCustomCriteria($userData)) {
            return false;
        }

        return true;
    }

    /**
     * Check if targeting matches user demographics.
     */
    protected function matchesDemographics(array $userData): bool
    {
        $demographics = $this->getAudienceDemographics();
        if (empty($demographics)) {
            return true;
        }

        foreach ($demographics as $key => $value) {
            if (!isset($userData[$key]) || !in_array($userData[$key], $value)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Check if targeting matches user interests.
     */
    protected function matchesInterests(array $userData): bool
    {
        $interests = $this->getAudienceInterests();
        if (empty($interests)) {
            return true;
        }

        foreach ($interests as $interest) {
            if (!in_array($interest, $userData['interests'] ?? [])) {
                return false;
            }
        }

        return true;
    }

    /**
     * Check if targeting matches user device.
     */
    protected function matchesDevice(array $userData): bool
    {
        $deviceTargeting = $this->getDeviceTargeting();
        if (empty($deviceTargeting)) {
            return true;
        }

        foreach ($deviceTargeting as $key => $value) {
            if (!isset($userData['device'][$key]) || !in_array($userData['device'][$key], $value)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Check if targeting matches user time.
     */
    protected function matchesTime(array $userData): bool
    {
        $timeTargeting = $this->getTimeTargeting();
        if (empty($timeTargeting)) {
            return true;
        }

        $currentTime = now();
        $currentDay = strtolower($currentTime->format('l'));
        $currentHour = (int) $currentTime->format('H');

        // Check day targeting
        if (isset($timeTargeting['days']) && !in_array($currentDay, $timeTargeting['days'])) {
            return false;
        }

        // Check time slot targeting
        if (isset($timeTargeting['time_slots'])) {
            $currentSlot = $this->getTimeSlot($currentHour);
            if (!in_array($currentSlot, $timeTargeting['time_slots'])) {
                return false;
            }
        }

        return true;
    }

    /**
     * Check if targeting matches user location.
     */
    protected function matchesLocation(array $userData): bool
    {
        $locationTargeting = $this->getLocationTargeting();
        if (empty($locationTargeting)) {
            return true;
        }

        foreach ($locationTargeting as $key => $value) {
            if (!isset($userData['location'][$key]) || !in_array($userData['location'][$key], $value)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Check if targeting matches user behavior.
     */
    protected function matchesBehavior(array $userData): bool
    {
        $behavioralTargeting = $this->getBehavioralTargeting();
        if (empty($behavioralTargeting)) {
            return true;
        }

        foreach ($behavioralTargeting as $behavior) {
            if (!isset($userData['behaviors'][$behavior])) {
                return false;
            }
        }

        return true;
    }

    /**
     * Check if targeting matches custom criteria.
     */
    protected function matchesCustomCriteria(array $userData): bool
    {
        $customCriteria = $this->getCustomCriteria();
        if (empty($customCriteria)) {
            return true;
        }

        foreach ($customCriteria as $criterion) {
            if (!$this->evaluateCustomCriterion($criterion, $userData)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Get time slot based on hour.
     */
    protected function getTimeSlot(int $hour): string
    {
        if ($hour >= 5 && $hour < 12) {
            return 'morning';
        } elseif ($hour >= 12 && $hour < 17) {
            return 'afternoon';
        } elseif ($hour >= 17 && $hour < 22) {
            return 'evening';
        } else {
            return 'night';
        }
    }

    /**
     * Evaluate a custom criterion against user data.
     */
    protected function evaluateCustomCriterion(array $criterion, array $userData): bool
    {
        $field = $criterion['field'] ?? '';
        $operator = $criterion['operator'] ?? '';
        $value = $criterion['value'] ?? null;

        if (!isset($userData[$field])) {
            return false;
        }

        switch ($operator) {
            case 'equals':
                return $userData[$field] == $value;
            case 'not_equals':
                return $userData[$field] != $value;
            case 'contains':
                return in_array($value, $userData[$field]);
            case 'not_contains':
                return !in_array($value, $userData[$field]);
            case 'greater_than':
                return $userData[$field] > $value;
            case 'less_than':
                return $userData[$field] < $value;
            case 'greater_than_equals':
                return $userData[$field] >= $value;
            case 'less_than_equals':
                return $userData[$field] <= $value;
            default:
                return false;
        }
    }
} 