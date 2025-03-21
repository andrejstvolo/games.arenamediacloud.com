<?php

namespace App\Services;

use App\Models\AdSpace;
use App\Models\AdSpaceAnalytics;
use App\Models\AdSpaceRecommendation;
use App\Models\AdPlacement;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AdSpaceRecommendationService
{
    /**
     * Generate recommendations for ad spaces based on campaign requirements.
     */
    public function generateRecommendations(array $campaignRequirements): array
    {
        try {
            $adSpaces = AdSpace::with(['analytics', 'placements'])
                ->where('status', 'active')
                ->get();

            $recommendations = [];

            foreach ($adSpaces as $adSpace) {
                $recommendation = $this->analyzeAdSpace($adSpace, $campaignRequirements);
                if ($recommendation['recommendation_score'] >= 0.6) {
                    $recommendations[] = $recommendation;
                }
            }

            // Sort recommendations by score
            usort($recommendations, function ($a, $b) {
                return $b['recommendation_score'] <=> $a['recommendation_score'];
            });

            return array_slice($recommendations, 0, 10); // Return top 10 recommendations
        } catch (\Exception $e) {
            Log::error('Error generating recommendations: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Analyze a specific ad space for recommendations.
     */
    protected function analyzeAdSpace(AdSpace $adSpace, array $requirements): array
    {
        $historicalPerformance = $this->analyzeHistoricalPerformance($adSpace);
        $audienceMatch = $this->analyzeAudienceMatch($adSpace, $requirements);
        $competitionAnalysis = $this->analyzeCompetition($adSpace);
        $optimizations = $this->generateOptimizations($adSpace, $historicalPerformance, $audienceMatch);

        $recommendation = [
            'ad_space_id' => $adSpace->id,
            'ad_space_name' => $adSpace->name,
            'historical_performance' => $historicalPerformance,
            'audience_match' => $audienceMatch,
            'competition_analysis' => $competitionAnalysis,
            'suggested_optimizations' => $optimizations,
            'recommendation_score' => $this->calculateOverallScore($historicalPerformance, $audienceMatch, $competitionAnalysis),
            'recommendation_reason' => $this->generateRecommendationReason($historicalPerformance, $audienceMatch, $competitionAnalysis)
        ];

        // Store or update the recommendation
        $this->storeRecommendation($adSpace, $recommendation);

        return $recommendation;
    }

    /**
     * Analyze historical performance of an ad space.
     */
    protected function analyzeHistoricalPerformance(AdSpace $adSpace): array
    {
        $thirtyDaysAgo = Carbon::now()->subDays(30);
        $analytics = $adSpace->analytics()
            ->where('date', '>=', $thirtyDaysAgo)
            ->get();

        $metrics = [
            'impressions' => $analytics->sum('total_impressions'),
            'clicks' => $analytics->sum('total_clicks'),
            'revenue' => $analytics->sum('total_revenue'),
            'ctr' => $analytics->avg('average_ctr'),
            'cpc' => $analytics->avg('average_cpc'),
            'success_rate' => $analytics->avg('success_rate')
        ];

        // Calculate performance score (0-100)
        $score = $this->calculatePerformanceScore($metrics);

        return [
            'metrics' => $metrics,
            'score' => $score,
            'trend' => $this->calculatePerformanceTrend($analytics)
        ];
    }

    /**
     * Analyze audience match for an ad space.
     */
    protected function analyzeAudienceMatch(AdSpace $adSpace, array $requirements): array
    {
        $analytics = $adSpace->analytics()
            ->where('date', '>=', Carbon::now()->subDays(30))
            ->get();

        $audienceMetrics = [];
        foreach ($analytics as $analytic) {
            $audienceMetrics = array_merge_recursive(
                $audienceMetrics,
                $analytic->getAudienceMetrics()
            );
        }

        // Calculate audience match score
        $score = $this->calculateAudienceMatchScore($audienceMetrics, $requirements);

        return [
            'metrics' => $audienceMetrics,
            'score' => $score,
            'match_details' => $this->generateAudienceMatchDetails($audienceMetrics, $requirements)
        ];
    }

    /**
     * Analyze competition for an ad space.
     */
    protected function analyzeCompetition(AdSpace $adSpace): array
    {
        $placements = $adSpace->placements()
            ->where('start_time', '>=', Carbon::now()->subDays(30))
            ->get();

        $competitionMetrics = [
            'total_placements' => $placements->count(),
            'unique_advertisers' => $placements->pluck('advertiser_id')->unique()->count(),
            'average_bid_amount' => $placements->avg('bid_amount'),
            'bid_competition_level' => $this->calculateBidCompetitionLevel($placements)
        ];

        // Calculate competition score
        $score = $this->calculateCompetitionScore($competitionMetrics);

        return [
            'metrics' => $competitionMetrics,
            'score' => $score,
            'competition_level' => $this->determineCompetitionLevel($competitionMetrics)
        ];
    }

    /**
     * Generate optimization suggestions.
     */
    protected function generateOptimizations(AdSpace $adSpace, array $performance, array $audienceMatch): array
    {
        $optimizations = [];

        // Performance-based optimizations
        if ($performance['score'] < 70) {
            $optimizations[] = [
                'type' => 'performance',
                'suggestion' => 'Consider adjusting bid amounts based on historical performance data',
                'priority' => 'high'
            ];
        }

        // Audience-based optimizations
        if ($audienceMatch['score'] < 70) {
            $optimizations[] = [
                'type' => 'audience',
                'suggestion' => 'Target audience segments that show better engagement',
                'priority' => 'medium'
            ];
        }

        // Add more optimization suggestions based on specific metrics
        if (isset($performance['metrics']['ctr']) && $performance['metrics']['ctr'] < 2) {
            $optimizations[] = [
                'type' => 'engagement',
                'suggestion' => 'Improve ad creative to increase click-through rate',
                'priority' => 'high'
            ];
        }

        return $optimizations;
    }

    /**
     * Calculate the overall recommendation score.
     */
    protected function calculateOverallScore(array $performance, array $audienceMatch, array $competition): float
    {
        $weights = [
            'performance' => 0.4,
            'audience' => 0.3,
            'competition' => 0.3
        ];

        return round(
            ($performance['score'] * $weights['performance']) +
            ($audienceMatch['score'] * $weights['audience']) +
            ($competition['score'] * $weights['competition']),
            2
        );
    }

    /**
     * Generate a recommendation reason based on analysis.
     */
    protected function generateRecommendationReason(array $performance, array $audienceMatch, array $competition): string
    {
        $reasons = [];

        if ($performance['score'] >= 80) {
            $reasons[] = 'Strong historical performance';
        }
        if ($audienceMatch['score'] >= 80) {
            $reasons[] = 'Excellent audience match';
        }
        if ($competition['score'] >= 80) {
            $reasons[] = 'Favorable competition level';
        }

        return empty($reasons) ? 'Based on balanced performance metrics' : implode(', ', $reasons);
    }

    /**
     * Store or update a recommendation.
     */
    protected function storeRecommendation(AdSpace $adSpace, array $recommendation): void
    {
        AdSpaceRecommendation::updateOrCreate(
            [
                'ad_space_id' => $adSpace->id,
                'recommendation_type' => 'campaign'
            ],
            [
                'target_metrics' => $recommendation['historical_performance']['metrics'],
                'historical_performance' => $recommendation['historical_performance'],
                'audience_match' => $recommendation['audience_match'],
                'competition_analysis' => $recommendation['competition_analysis'],
                'recommendation_score' => $recommendation['recommendation_score'],
                'recommendation_reason' => $recommendation['recommendation_reason'],
                'suggested_optimizations' => $recommendation['suggested_optimizations']
            ]
        );
    }

    /**
     * Calculate performance score based on metrics.
     */
    protected function calculatePerformanceScore(array $metrics): float
    {
        $score = 0;
        $weights = [
            'ctr' => 0.3,
            'cpc' => 0.2,
            'success_rate' => 0.3,
            'revenue' => 0.2
        ];

        // Normalize and weight each metric
        if (isset($metrics['ctr'])) {
            $score += min($metrics['ctr'] / 5, 1) * $weights['ctr'] * 100;
        }
        if (isset($metrics['cpc'])) {
            $score += (1 - min($metrics['cpc'] / 10, 1)) * $weights['cpc'] * 100;
        }
        if (isset($metrics['success_rate'])) {
            $score += min($metrics['success_rate'] / 100, 1) * $weights['success_rate'] * 100;
        }
        if (isset($metrics['revenue'])) {
            $score += min($metrics['revenue'] / 1000, 1) * $weights['revenue'] * 100;
        }

        return round($score, 2);
    }

    /**
     * Calculate performance trend.
     */
    protected function calculatePerformanceTrend($analytics): string
    {
        if ($analytics->count() < 2) {
            return 'insufficient_data';
        }

        $firstHalf = $analytics->take(floor($analytics->count() / 2));
        $secondHalf = $analytics->skip(floor($analytics->count() / 2));

        $firstAvg = $firstHalf->avg('average_ctr');
        $secondAvg = $secondHalf->avg('average_ctr');

        if ($secondAvg > $firstAvg * 1.1) {
            return 'increasing';
        } elseif ($secondAvg < $firstAvg * 0.9) {
            return 'decreasing';
        }

        return 'stable';
    }

    /**
     * Calculate audience match score.
     */
    protected function calculateAudienceMatchScore(array $audienceMetrics, array $requirements): float
    {
        // Implementation depends on specific audience matching requirements
        // This is a simplified version
        return 75.0;
    }

    /**
     * Generate audience match details.
     */
    protected function generateAudienceMatchDetails(array $audienceMetrics, array $requirements): array
    {
        // Implementation depends on specific audience matching requirements
        return [];
    }

    /**
     * Calculate bid competition level.
     */
    protected function calculateBidCompetitionLevel($placements): float
    {
        if ($placements->isEmpty()) {
            return 0;
        }

        $bidAmounts = $placements->pluck('bid_amount')->toArray();
        $stdDev = $this->calculateStandardDeviation($bidAmounts);
        $mean = array_sum($bidAmounts) / count($bidAmounts);

        return round($stdDev / $mean * 100, 2);
    }

    /**
     * Calculate competition score.
     */
    protected function calculateCompetitionScore(array $metrics): float
    {
        $score = 0;
        $weights = [
            'total_placements' => 0.3,
            'unique_advertisers' => 0.3,
            'bid_competition_level' => 0.4
        ];

        // Normalize and weight each metric
        if (isset($metrics['total_placements'])) {
            $score += min($metrics['total_placements'] / 100, 1) * $weights['total_placements'] * 100;
        }
        if (isset($metrics['unique_advertisers'])) {
            $score += min($metrics['unique_advertisers'] / 20, 1) * $weights['unique_advertisers'] * 100;
        }
        if (isset($metrics['bid_competition_level'])) {
            $score += (1 - min($metrics['bid_competition_level'] / 100, 1)) * $weights['bid_competition_level'] * 100;
        }

        return round($score, 2);
    }

    /**
     * Determine competition level.
     */
    protected function determineCompetitionLevel(array $metrics): string
    {
        $score = $this->calculateCompetitionScore($metrics);

        if ($score >= 80) {
            return 'low';
        } elseif ($score >= 60) {
            return 'moderate';
        } else {
            return 'high';
        }
    }

    /**
     * Calculate standard deviation.
     */
    protected function calculateStandardDeviation(array $numbers): float
    {
        $count = count($numbers);
        if ($count < 2) {
            return 0;
        }

        $mean = array_sum($numbers) / $count;
        $squaredDiffs = array_map(function ($number) use ($mean) {
            return pow($number - $mean, 2);
        }, $numbers);

        return sqrt(array_sum($squaredDiffs) / ($count - 1));
    }
} 