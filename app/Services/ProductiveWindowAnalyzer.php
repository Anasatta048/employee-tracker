<?php

namespace App\Services;

use App\Models\TimeLog;
use App\Services\WorkSessionAnalyzer;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

/**
 * Productive Window Analyzer Service
 * 
 * This service identifies time windows where an employee is most focused
 * and naturally productive by analyzing focus density across time buckets.
 * 
 * How it works:
 * 1. Break the day into 30-minute buckets
 * 2. Measure focused work in each bucket
 * 3. Identify strong buckets (≥20 focused minutes)
 * 4. Merge adjacent strong buckets into productive windows
 * 5. Rank windows by total focus time
 * 
 * Why this matters:
 * Helps employees understand their natural productivity patterns
 * and schedule important work during their peak performance hours.
 */
class ProductiveWindowAnalyzer
{
    /**
     * Bucket duration in minutes
     * 30 minutes provides good granularity while maintaining statistical significance
     */
    const BUCKET_DURATION_MINUTES = 30;

    /**
     * Threshold for strong focus bucket (minutes)
     * Buckets with ≥20 focused minutes are considered highly productive
     * This means at least 67% of the bucket time was focused work
     */
    const STRONG_FOCUS_THRESHOLD_MINUTES = 20;

    /**
     * Analyze productive time windows for a given time log
     * 
     * @param TimeLog $timeLog The time log to analyze
     * @return array Productive windows with structure:
     *               [
     *               'windows' => [
     *               [
     *               'start' => '10:30',
     *               'end' => '12:30', 
     *               'total_focus_minutes' => 105,
     *               ],
     *               ],
     *               'best_window' => [
     *               'start' => '10:30',
     *               'end' => '12:30',
     *               ] | null,
     *               ]
     */
    public function analyze(TimeLog $timeLog): array
    {
        // Get focus sessions from the analyzer service
        $sessionAnalyzer = new WorkSessionAnalyzer();
        $focusSessions = $sessionAnalyzer->getFocusSessions($timeLog);

        // Handle empty data gracefully
        if (empty($focusSessions) || !$timeLog->clock_in_time) {
            return $this->getEmptyResult();
        }

        // Create time buckets for the workday
        $buckets = $this->createTimeBuckets($timeLog);

        // Calculate focus density for each bucket
        $buckets = $this->calculateBucketFocusDensity($buckets, $focusSessions);

        // Identify strong buckets
        $strongBuckets = $this->identifyStrongBuckets($buckets);

        // Merge adjacent strong buckets into windows
        $windows = $this->mergeBucketsIntoWindows($strongBuckets);

        // Find the best window (maximum focus minutes)
        $bestWindow = $this->findBestWindow($windows);

        return [
            'windows' => $windows,
            'best_window' => $bestWindow,
        ];
    }

    /**
     * Create 30-minute time buckets for the workday
     * 
     * @param TimeLog $timeLog
     * @return array Array of time buckets with start/end times
     */
    private function createTimeBuckets(TimeLog $timeLog): array
    {
        $buckets = [];
        $workStart = $timeLog->clock_in_time;
        $workEnd = $timeLog->clock_out_time ?: now();

        // Round start time down to nearest 30-minute boundary
        $bucketStart = $workStart->copy()->startOfHour();
        $minutesPastHour = $workStart->minute;
        if ($minutesPastHour >= 30) {
            $bucketStart->addMinutes(30);
        }

        // Create buckets from start to end of workday
        while ($bucketStart < $workEnd) {
            $bucketEnd = $bucketStart->copy()->addMinutes(self::BUCKET_DURATION_MINUTES);
            
            $buckets[] = [
                'start' => $bucketStart->copy(),
                'end' => $bucketEnd,
                'focus_minutes' => 0,
                'is_strong' => false,
            ];

            $bucketStart = $bucketEnd;
        }

        return $buckets;
    }

    /**
     * Calculate how many focused minutes fall into each bucket
     * 
     * @param array $buckets
     * @param array $focusSessions
     * @return array
     */
    private function calculateBucketFocusDensity(array $buckets, array $focusSessions): array
    {
        foreach ($buckets as &$bucket) {
            $totalFocusMinutes = 0;

            foreach ($focusSessions as $session) {
                $overlapMinutes = $this->calculateOverlapMinutes(
                    $bucket['start'],
                    $bucket['end'],
                    $session['start_time'],
                    $session['end_time']
                );

                $totalFocusMinutes += $overlapMinutes;
            }

            $bucket['focus_minutes'] = $totalFocusMinutes;
        }

        return $buckets;
    }

    /**
     * Calculate overlap minutes between two time ranges
     * 
     * @param Carbon $bucketStart
     * @param Carbon $bucketEnd
     * @param Carbon $sessionStart
     * @param Carbon $sessionEnd
     * @return int Overlapping minutes
     */
    private function calculateOverlapMinutes(
        Carbon $bucketStart, 
        Carbon $bucketEnd, 
        Carbon $sessionStart, 
        Carbon $sessionEnd
    ): int {
        // Find the overlap period
        $overlapStart = max($bucketStart, $sessionStart);
        $overlapEnd = min($bucketEnd, $sessionEnd);

        // If no overlap, return 0
        if ($overlapStart >= $overlapEnd) {
            return 0;
        }

        return $overlapStart->diffInMinutes($overlapEnd);
    }

    /**
     * Identify buckets that meet the strong focus threshold
     * 
     * @param array $buckets
     * @return array Array of strong buckets
     */
    private function identifyStrongBuckets(array $buckets): array
    {
        $strongBuckets = [];

        foreach ($buckets as $bucket) {
            if ($bucket['focus_minutes'] >= self::STRONG_FOCUS_THRESHOLD_MINUTES) {
                $bucket['is_strong'] = true;
                $strongBuckets[] = $bucket;
            }
        }

        return $strongBuckets;
    }

    /**
     * Merge adjacent strong buckets into continuous productive windows
     * 
     * @param array $strongBuckets
     * @return array Array of productive windows
     */
    private function mergeBucketsIntoWindows(array $strongBuckets): array
    {
        if (empty($strongBuckets)) {
            return [];
        }

        $windows = [];
        $currentWindow = null;

        // Sort buckets by start time
        usort($strongBuckets, function ($a, $b) {
            return $a['start']->timestamp <=> $b['start']->timestamp;
        });

        foreach ($strongBuckets as $bucket) {
            if ($currentWindow === null) {
                // Start new window
                $currentWindow = [
                    'start' => $bucket['start']->copy(),
                    'end' => $bucket['end']->copy(),
                    'total_focus_minutes' => $bucket['focus_minutes'],
                ];
            } else {
                // Check if this bucket is adjacent to current window
                if ($bucket['start']->eq($currentWindow['end'])) {
                    // Extend current window
                    $currentWindow['end'] = $bucket['end']->copy();
                    $currentWindow['total_focus_minutes'] += $bucket['focus_minutes'];
                } else {
                    // Save current window and start new one
                    $windows[] = $currentWindow;
                    $currentWindow = [
                        'start' => $bucket['start']->copy(),
                        'end' => $bucket['end']->copy(),
                        'total_focus_minutes' => $bucket['focus_minutes'],
                    ];
                }
            }
        }

        // Add the last window
        if ($currentWindow !== null) {
            $windows[] = $currentWindow;
        }

        // Format windows for output
        return array_map(function ($window) {
            return [
                'start' => $window['start']->format('H:i'),
                'end' => $window['end']->format('H:i'),
                'total_focus_minutes' => $window['total_focus_minutes'],
            ];
        }, $windows);
    }

    /**
     * Find the best window (maximum focus minutes)
     * 
     * @param array $windows
     * @return array|null Best window or null if no windows
     */
    private function findBestWindow(array $windows): ?array
    {
        if (empty($windows)) {
            return null;
        }

        $bestWindow = null;
        $maxFocusMinutes = 0;

        foreach ($windows as $window) {
            if ($window['total_focus_minutes'] > $maxFocusMinutes) {
                $maxFocusMinutes = $window['total_focus_minutes'];
                $bestWindow = $window;
            }
        }

        return $bestWindow;
    }

    /**
     * Return safe defaults for empty/invalid data
     * 
     * @return array
     */
    private function getEmptyResult(): array
    {
        return [
            'windows' => [],
            'best_window' => null,
        ];
    }

    /**
     * Get detailed bucket analysis for debugging
     * 
     * @param TimeLog $timeLog
     * @return array Detailed bucket information
     */
    public function getDetailedBucketAnalysis(TimeLog $timeLog): array
    {
        $sessionAnalyzer = new WorkSessionAnalyzer();
        $focusSessions = $sessionAnalyzer->getFocusSessions($timeLog);

        if (empty($focusSessions) || !$timeLog->clock_in_time) {
            return [];
        }

        $buckets = $this->createTimeBuckets($timeLog);
        $buckets = $this->calculateBucketFocusDensity($buckets, $focusSessions);
        $buckets = $this->identifyStrongBuckets($buckets);

        // Format for display
        return array_map(function ($bucket) {
            return [
                'time_range' => $bucket['start']->format('H:i') . ' - ' . $bucket['end']->format('H:i'),
                'focus_minutes' => $bucket['focus_minutes'],
                'is_strong' => $bucket['is_strong'],
                'focus_percentage' => round(($bucket['focus_minutes'] / self::BUCKET_DURATION_MINUTES) * 100, 1),
            ];
        }, $buckets);
    }

    /**
     * Get productivity score for the day
     * 
     * @param TimeLog $timeLog
     * @return array Productivity metrics
     */
    public function getProductivityScore(TimeLog $timeLog): array
    {
        $analysis = $this->analyze($timeLog);
        $sessionAnalyzer = new WorkSessionAnalyzer();
        $totalFocusMinutes = $sessionAnalyzer->getTotalFocusMinutes($timeLog);

        if (empty($analysis['windows']) || $totalFocusMinutes === 0) {
            return [
                'score' => 0,
                'strong_window_minutes' => 0,
                'total_focus_minutes' => $totalFocusMinutes,
                'efficiency_percentage' => 0,
            ];
        }

        $strongWindowMinutes = array_sum(array_column($analysis['windows'], 'total_focus_minutes'));
        $efficiencyPercentage = round(($strongWindowMinutes / $totalFocusMinutes) * 100, 1);

        // Score based on efficiency and number of productive windows
        $windowCount = count($analysis['windows']);
        $baseScore = min($efficiencyPercentage, 100);
        $windowBonus = min($windowCount * 10, 20); // Max 20 points for multiple windows
        $score = min($baseScore + $windowBonus, 100);

        return [
            'score' => round($score),
            'strong_window_minutes' => $strongWindowMinutes,
            'total_focus_minutes' => $totalFocusMinutes,
            'efficiency_percentage' => $efficiencyPercentage,
        ];
    }
}
