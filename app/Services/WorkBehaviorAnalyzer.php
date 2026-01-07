<?php

namespace App\Services;

use App\Models\TimeLog;
use App\Services\WorkSessionAnalyzer;

/**
 * Work Behavior Analyzer Service
 * 
 * This service analyzes focus sessions to detect work behavior patterns.
 * It consumes output from WorkSessionAnalyzer and applies business rules
 * to identify potential issues like burnout risk, short break abuse,
 * and balanced work patterns.
 * 
 * Why these rules matter:
 * - Short Break Abuse: Indicates frequent, short work periods which may
 *   suggest distraction or poor time management
 * - Burnout Risk: Long continuous work without breaks can lead to
 *   decreased productivity and health issues
 * - Balanced Day: Optimal pattern of focused work with appropriate breaks
 */
class WorkBehaviorAnalyzer
{
    /**
     * Threshold for short focus sessions (minutes)
     * Sessions shorter than this may indicate poor focus or frequent interruptions
     */
    const SHORT_SESSION_THRESHOLD = 20;

    /**
     * Threshold for too many short sessions
     * More than this many short sessions suggests break abuse pattern
     */
    const MAX_SHORT_SESSIONS = 3;

    /**
     * Threshold for long continuous work (minutes)
     * Sessions longer than this increase burnout risk
     * Based on research suggesting breaks every 90-120 minutes
     */
    const BURNOUT_RISK_THRESHOLD = 120;

    /**
     * Minimum sessions required for balanced day analysis
     * Need at least this many sessions to establish a pattern
     */
    const MIN_SESSIONS_FOR_ANALYSIS = 2;

    /**
     * Analyze work behavior patterns from a time log
     * 
     * @param TimeLog $timeLog The time log to analyze
     * @return array Behavior analysis with structure:
     *               [
     *               'summary' => [
     *               'total_focus_sessions' => int,
     *               'average_session_minutes' => int,
     *               'longest_session_minutes' => int,
     *               ],
     *               'flags' => [
     *               'too_many_short_sessions' => bool,
     *               'burnout_risk' => bool,
     *               'balanced_day' => bool,
     *               ],
     *               ]
     */
    public function analyze(TimeLog $timeLog): array
    {
        // Get focus sessions from the analyzer service
        $sessionAnalyzer = new WorkSessionAnalyzer();
        $focusSessions = $sessionAnalyzer->getFocusSessions($timeLog);

        // Handle empty data gracefully
        if (empty($focusSessions)) {
            return $this->getEmptyAnalysisResult();
        }

        // Calculate session statistics
        $summary = $this->calculateSessionSummary($focusSessions);

        // Apply behavior rules
        $flags = $this->analyzeBehaviorPatterns($focusSessions, $summary);

        return [
            'summary' => $summary,
            'flags' => $flags,
        ];
    }

    /**
     * Calculate summary statistics from focus sessions
     * 
     * @param array $focusSessions
     * @return array
     */
    private function calculateSessionSummary(array $focusSessions): array
    {
        $sessionCount = count($focusSessions);
        $totalMinutes = array_sum(array_column($focusSessions, 'duration_minutes'));
        $longestSession = $this->findLongestSession($focusSessions);

        return [
            'total_focus_sessions' => $sessionCount,
            'average_session_minutes' => $sessionCount > 0 ? round($totalMinutes / $sessionCount) : 0,
            'longest_session_minutes' => $longestSession['duration_minutes'] ?? 0,
        ];
    }

    /**
     * Find the longest focus session
     * 
     * @param array $focusSessions
     * @return array|null
     */
    private function findLongestSession(array $focusSessions): ?array
    {
        $longestSession = null;
        $maxDuration = 0;

        foreach ($focusSessions as $session) {
            if ($session['duration_minutes'] > $maxDuration) {
                $maxDuration = $session['duration_minutes'];
                $longestSession = $session;
            }
        }

        return $longestSession;
    }

    /**
     * Apply behavior pattern detection rules
     * 
     * @param array $focusSessions
     * @param array $summary
     * @return array
     */
    private function analyzeBehaviorPatterns(array $focusSessions, array $summary): array
    {
        return [
            'too_many_short_sessions' => $this->detectShortBreakAbuse($focusSessions),
            'burnout_risk' => $this->detectBurnoutRisk($focusSessions),
            'balanced_day' => $this->detectBalancedDay($focusSessions, $summary),
        ];
    }

    /**
     * Detect short break abuse pattern
     * 
     * Rule: More than 3 focus sessions, each < 20 minutes
     * This may indicate frequent interruptions or poor time management
     * 
     * @param array $focusSessions
     * @return bool
     */
    private function detectShortBreakAbuse(array $focusSessions): bool
    {
        $sessionCount = count($focusSessions);

        // Need more than threshold number of sessions
        if ($sessionCount <= self::MAX_SHORT_SESSIONS) {
            return false;
        }

        // Check if all sessions are shorter than threshold
        $shortSessions = array_filter($focusSessions, function ($session) {
            return $session['duration_minutes'] < self::SHORT_SESSION_THRESHOLD;
        });

        // Abuse detected if most sessions are short
        return count($shortSessions) > self::MAX_SHORT_SESSIONS;
    }

    /**
     * Detect burnout risk from long continuous work
     * 
     * Rule: Any focus session > 120 minutes
     * Long periods without breaks can lead to decreased productivity
     * 
     * @param array $focusSessions
     * @return bool
     */
    private function detectBurnoutRisk(array $focusSessions): bool
    {
        foreach ($focusSessions as $session) {
            if ($session['duration_minutes'] > self::BURNOUT_RISK_THRESHOLD) {
                return true;
            }
        }

        return false;
    }

    /**
     * Detect balanced workday pattern
     * 
     * Rule: Sessions mostly 30-90 minutes, no burnout risk, no short-session abuse
     * This represents optimal focus periods with appropriate breaks
     * 
     * @param array $focusSessions
     * @param array $summary
     * @return bool
     */
    private function detectBalancedDay(array $focusSessions, array $summary): bool
    {
        // Must have enough sessions to establish a pattern
        if (count($focusSessions) < self::MIN_SESSIONS_FOR_ANALYSIS) {
            return false;
        }

        // Cannot have burnout risk or short session abuse
        if ($this->detectBurnoutRisk($focusSessions) || $this->detectShortBreakAbuse($focusSessions)) {
            return false;
        }

        // Check if sessions are mostly in the optimal range (30-90 minutes)
        $optimalRangeSessions = array_filter($focusSessions, function ($session) {
            return $session['duration_minutes'] >= 30 && $session['duration_minutes'] <= 90;
        });

        // Consider balanced if at least 60% of sessions are in optimal range
        $optimalPercentage = (count($optimalRangeSessions) / count($focusSessions)) * 100;

        return $optimalPercentage >= 60;
    }

    /**
     * Return safe defaults for empty/invalid data
     * 
     * @return array
     */
    private function getEmptyAnalysisResult(): array
    {
        return [
            'summary' => [
                'total_focus_sessions' => 0,
                'average_session_minutes' => 0,
                'longest_session_minutes' => 0,
            ],
            'flags' => [
                'too_many_short_sessions' => false,
                'burnout_risk' => false,
                'balanced_day' => false,
            ],
        ];
    }

    /**
     * Get detailed behavior insights for reporting
     * 
     * @param TimeLog $timeLog
     * @return array Extended analysis with additional metrics
     */
    public function getDetailedInsights(TimeLog $timeLog): array
    {
        $basicAnalysis = $this->analyze($timeLog);
        $sessionAnalyzer = new WorkSessionAnalyzer();
        $focusSessions = $sessionAnalyzer->getFocusSessions($timeLog);

        if (empty($focusSessions)) {
            return $basicAnalysis;
        }

        // Add additional metrics
        $durations = array_column($focusSessions, 'duration_minutes');
        $basicAnalysis['summary']['shortest_session_minutes'] = min($durations);
        $basicAnalysis['summary']['session_duration_variance'] = $this->calculateVariance($durations);

        // Add behavior recommendations
        $basicAnalysis['recommendations'] = $this->generateRecommendations($basicAnalysis['flags']);

        return $basicAnalysis;
    }

    /**
     * Calculate variance of session durations
     * Higher variance indicates inconsistent work patterns
     * 
     * @param array $durations
     * @return float
     */
    private function calculateVariance(array $durations): float
    {
        if (empty($durations)) {
            return 0;
        }

        $mean = array_sum($durations) / count($durations);
        $squaredDiffs = array_map(function ($duration) use ($mean) {
            return pow($duration - $mean, 2);
        }, $durations);

        return round(array_sum($squaredDiffs) / count($durations), 2);
    }

    /**
     * Generate recommendations based on detected behavior patterns
     * 
     * @param array $flags
     * @return array
     */
    private function generateRecommendations(array $flags): array
    {
        $recommendations = [];

        if ($flags['too_many_short_sessions']) {
            $recommendations[] = 'Consider longer focus periods with fewer interruptions';
        }

        if ($flags['burnout_risk']) {
            $recommendations[] = 'Take regular breaks every 90-120 minutes to prevent burnout';
        }

        if (!$flags['balanced_day'] && !$flags['too_many_short_sessions'] && !$flags['burnout_risk']) {
            $recommendations[] = 'Aim for focus sessions between 30-90 minutes for optimal productivity';
        }

        if (empty($recommendations)) {
            $recommendations[] = 'Great work! Your focus session pattern looks balanced';
        }

        return $recommendations;
    }
}
