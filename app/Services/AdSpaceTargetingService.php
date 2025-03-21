<?php

namespace App\Services;

use App\Models\AdSpace;
use App\Models\AdSpaceTargeting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AdSpaceTargetingService
{
    /**
     * Create or update targeting for an ad space.
     */
    public function updateTargeting(AdSpace $adSpace, array $targetingData): AdSpaceTargeting
    {
        try {
            DB::beginTransaction();

            $targeting = $adSpace->targeting()->updateOrCreate(
                ['ad_space_id' => $adSpace->id],
                [
                    'audience_demographics' => $targetingData['audience_demographics'] ?? null,
                    'audience_interests' => $targetingData['audience_interests'] ?? null,
                    'device_targeting' => $targetingData['device_targeting'] ?? null,
                    'time_targeting' => $targetingData['time_targeting'] ?? null,
                    'location_targeting' => $targetingData['location_targeting'] ?? null,
                    'behavioral_targeting' => $targetingData['behavioral_targeting'] ?? null,
                    'custom_criteria' => $targetingData['custom_criteria'] ?? null,
                    'is_active' => $targetingData['is_active'] ?? true,
                    'last_updated_at' => now()
                ]
            );

            DB::commit();
            return $targeting;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error updating ad space targeting: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Get targeting for an ad space.
     */
    public function getTargeting(AdSpace $adSpace): ?AdSpaceTargeting
    {
        return $adSpace->targeting;
    }

    /**
     * Check if a user matches targeting criteria for an ad space.
     */
    public function checkUserMatch(AdSpace $adSpace, array $userData): bool
    {
        $targeting = $this->getTargeting($adSpace);
        
        if (!$targeting || !$targeting->is_active) {
            return true;
        }

        return $targeting->matchesUser($userData);
    }

    /**
     * Get matching ad spaces for a user.
     */
    public function getMatchingSpaces(array $userData, int $limit = 10): array
    {
        $spaces = AdSpace::with('targeting')
            ->whereHas('targeting', function ($query) {
                $query->where('is_active', true);
            })
            ->get();

        $matchingSpaces = [];
        foreach ($spaces as $space) {
            if ($this->checkUserMatch($space, $userData)) {
                $matchingSpaces[] = [
                    'id' => $space->id,
                    'name' => $space->name,
                    'description' => $space->description,
                    'type' => $space->type,
                    'location' => $space->location,
                    'match_score' => $this->calculateMatchScore($space->targeting, $userData)
                ];
            }
        }

        // Sort by match score and limit results
        usort($matchingSpaces, function ($a, $b) {
            return $b['match_score'] <=> $a['match_score'];
        });

        return array_slice($matchingSpaces, 0, $limit);
    }

    /**
     * Calculate match score between targeting and user data.
     */
    protected function calculateMatchScore(?AdSpaceTargeting $targeting, array $userData): float
    {
        if (!$targeting) {
            return 1.0;
        }

        $scores = [];
        $weights = [
            'demographics' => 0.3,
            'interests' => 0.2,
            'device' => 0.15,
            'time' => 0.15,
            'location' => 0.1,
            'behavior' => 0.1
        ];

        // Demographics match score
        $demographicsScore = $this->calculateDemographicsScore(
            $targeting->getAudienceDemographics(),
            $userData
        );
        $scores['demographics'] = $demographicsScore;

        // Interests match score
        $interestsScore = $this->calculateInterestsScore(
            $targeting->getAudienceInterests(),
            $userData['interests'] ?? []
        );
        $scores['interests'] = $interestsScore;

        // Device match score
        $deviceScore = $this->calculateDeviceScore(
            $targeting->getDeviceTargeting(),
            $userData['device'] ?? []
        );
        $scores['device'] = $deviceScore;

        // Time match score
        $timeScore = $this->calculateTimeScore(
            $targeting->getTimeTargeting(),
            $userData['time'] ?? []
        );
        $scores['time'] = $timeScore;

        // Location match score
        $locationScore = $this->calculateLocationScore(
            $targeting->getLocationTargeting(),
            $userData['location'] ?? []
        );
        $scores['location'] = $locationScore;

        // Behavior match score
        $behaviorScore = $this->calculateBehaviorScore(
            $targeting->getBehavioralTargeting(),
            $userData['behaviors'] ?? []
        );
        $scores['behavior'] = $behaviorScore;

        // Calculate weighted average
        $totalScore = 0;
        foreach ($scores as $key => $score) {
            $totalScore += $score * $weights[$key];
        }

        return round($totalScore, 2);
    }

    /**
     * Calculate demographics match score.
     */
    protected function calculateDemographicsScore(array $targeting, array $userData): float
    {
        if (empty($targeting)) {
            return 1.0;
        }

        $matches = 0;
        $total = count($targeting);

        foreach ($targeting as $key => $value) {
            if (isset($userData[$key]) && in_array($userData[$key], $value)) {
                $matches++;
            }
        }

        return $total > 0 ? $matches / $total : 0;
    }

    /**
     * Calculate interests match score.
     */
    protected function calculateInterestsScore(array $targeting, array $userInterests): float
    {
        if (empty($targeting)) {
            return 1.0;
        }

        $matches = 0;
        foreach ($targeting as $interest) {
            if (in_array($interest, $userInterests)) {
                $matches++;
            }
        }

        return count($targeting) > 0 ? $matches / count($targeting) : 0;
    }

    /**
     * Calculate device match score.
     */
    protected function calculateDeviceScore(array $targeting, array $userDevice): float
    {
        if (empty($targeting)) {
            return 1.0;
        }

        $matches = 0;
        $total = count($targeting);

        foreach ($targeting as $key => $value) {
            if (isset($userDevice[$key]) && in_array($userDevice[$key], $value)) {
                $matches++;
            }
        }

        return $total > 0 ? $matches / $total : 0;
    }

    /**
     * Calculate time match score.
     */
    protected function calculateTimeScore(array $targeting, array $userTime): float
    {
        if (empty($targeting)) {
            return 1.0;
        }

        $currentTime = now();
        $currentDay = strtolower($currentTime->format('l'));
        $currentHour = (int) $currentTime->format('H');
        $currentSlot = $this->getTimeSlot($currentHour);

        $score = 0;
        $factors = 0;

        // Check day match
        if (isset($targeting['days'])) {
            $factors++;
            if (in_array($currentDay, $targeting['days'])) {
                $score++;
            }
        }

        // Check time slot match
        if (isset($targeting['time_slots'])) {
            $factors++;
            if (in_array($currentSlot, $targeting['time_slots'])) {
                $score++;
            }
        }

        return $factors > 0 ? $score / $factors : 0;
    }

    /**
     * Calculate location match score.
     */
    protected function calculateLocationScore(array $targeting, array $userLocation): float
    {
        if (empty($targeting)) {
            return 1.0;
        }

        $matches = 0;
        $total = count($targeting);

        foreach ($targeting as $key => $value) {
            if (isset($userLocation[$key]) && in_array($userLocation[$key], $value)) {
                $matches++;
            }
        }

        return $total > 0 ? $matches / $total : 0;
    }

    /**
     * Calculate behavior match score.
     */
    protected function calculateBehaviorScore(array $targeting, array $userBehaviors): float
    {
        if (empty($targeting)) {
            return 1.0;
        }

        $matches = 0;
        foreach ($targeting as $behavior) {
            if (isset($userBehaviors[$behavior])) {
                $matches++;
            }
        }

        return count($targeting) > 0 ? $matches / count($targeting) : 0;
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
} 