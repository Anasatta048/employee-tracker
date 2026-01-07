<?php

namespace App\Services;

use App\Models\TimeLog;
use App\Services\WorkBehaviorAnalyzer;
use App\Services\ProductiveWindowAnalyzer;

/**
 * Daily Insight Generator Service
 * 
 * This service combines analysis from behavior and productive window analyzers
 * to generate human-readable coaching insights for employees.
 * 
 * Philosophy: Coaching, not monitoring
 * The goal is to help employees understand their work patterns and make
 * small improvements that lead to better productivity and well-being.
 * 
 * How insights work:
 * 1. Analyze behavior patterns (break habits, burnout risk, balance)
 * 2. Identify productive time windows
 * 3. Generate contextual, non-judgmental insights
 * 4. Prioritize helpfulness over criticism
 */
class DailyInsightGenerator
{
    /**
     * Insight types for categorization
     */
    const INSIGHT_TYPE_WARNING = 'warning';
    const INSIGHT_TYPE_TIP = 'tip';
    const INSIGHT_TYPE_POSITIVE = 'positive';

    /**
     * Insight message templates
     * These are designed to be helpful and encouraging, not critical
     */
    const INSIGHT_MANY_SHORT_BREAKS = 'You took many short breaks today. Longer focus sessions may help improve productivity.';
    const INSIGHT_BURNOUT_RISK = 'You worked for a long stretch without breaks. Consider short pauses to stay energized.';
    const INSIGHT_BALANCED_DAY = 'Great balance today! Your work and breaks were well distributed.';
    const INSIGHT_BEST_FOCUS_WINDOW = 'Your strongest focus time was between {start} and {end}. Try to protect this window for deep work.';
    const INSIGHT_NO_DATA = 'Not enough data to generate insights today. Keep tracking your work patterns!';
    const INSIGHT_NO_BREAKS = 'You worked continuously today. Consider taking regular breaks to maintain focus.';
    const INSIGHT_GOOD_FOCUS_PATTERN = 'Your focus sessions show good consistency. Keep up the great work!';

    /**
     * Maximum insights to generate per day
     * Prevents overwhelming users with too many suggestions
     */
    const MAX_INSIGHTS_PER_DAY = 4;

    /**
     * Generate daily insights for a time log
     * 
     * @param TimeLog $timeLog The time log to analyze
     * @return array Daily insights with structure:
     *               [
     *               'date' => 'YYYY-MM-DD',
     *               'insights' => [
     *               [
     *               'type' => 'warning|tip|positive',
     *               'message' => string,
     *               ],
     *               ],
     *               ]
     */
    public function generate(TimeLog $timeLog): array
    {
        // Handle missing time log or date
        if (!$timeLog || !$timeLog->date) {
            return $this->getEmptyInsight();
        }

        // Get analysis from other services
        $behaviorAnalysis = $this->getBehaviorAnalysis($timeLog);
        $windowAnalysis = $this->getWindowAnalysis($timeLog);

        // Generate insights based on analysis
        $insights = $this->generateInsights($behaviorAnalysis, $windowAnalysis);

        // Limit insights and prioritize
        $insights = $this->prioritizeAndLimitInsights($insights);

        return [
            'date' => $timeLog->date->format('Y-m-d'),
            'insights' => $insights,
        ];
    }

    /**
     * Get behavior analysis from WorkBehaviorAnalyzer
     * 
     * @param TimeLog $timeLog
     * @return array
     */
    private function getBehaviorAnalysis(TimeLog $timeLog): array
    {
        $behaviorAnalyzer = new WorkBehaviorAnalyzer();
        return $behaviorAnalyzer->analyze($timeLog);
    }

    /**
     * Get productive window analysis from ProductiveWindowAnalyzer
     * 
     * @param TimeLog $timeLog
     * @return array
     */
    private function getWindowAnalysis(TimeLog $timeLog): array
    {
        $windowAnalyzer = new ProductiveWindowAnalyzer();
        return $windowAnalyzer->analyze($timeLog);
    }

    /**
     * Generate insights based on behavior and window analysis
     * 
     * @param array $behaviorAnalysis
     * @param array $windowAnalysis
     * @return array
     */
    private function generateInsights(array $behaviorAnalysis, array $windowAnalysis): array
    {
        $insights = [];
        $flags = $behaviorAnalysis['flags'] ?? [];
        $summary = $behaviorAnalysis['summary'] ?? [];
        $bestWindow = $windowAnalysis['best_window'] ?? null;

        // Generate behavior-based insights
        $insights = array_merge($insights, $this->generateBehaviorInsights($flags, $summary));

        // Generate window-based insights
        $insights = array_merge($insights, $this->generateWindowInsights($bestWindow));

        // Add contextual insights
        $insights = array_merge($insights, $this->generateContextualInsights($flags, $summary, $bestWindow));

        return $insights;
    }

    /**
     * Generate insights based on behavior flags
     * 
     * @param array $flags
     * @param array $summary
     * @return array
     */
    private function generateBehaviorInsights(array $flags, array $summary): array
    {
        $insights = [];

        // Too many short sessions
        if ($flags['too_many_short_sessions'] ?? false) {
            $insights[] = [
                'type' => self::INSIGHT_TYPE_WARNING,
                'message' => self::INSIGHT_MANY_SHORT_BREAKS,
            ];
        }

        // Burnout risk
        if ($flags['burnout_risk'] ?? false) {
            $insights[] = [
                'type' => self::INSIGHT_TYPE_WARNING,
                'message' => self::INSIGHT_BURNOUT_RISK,
            ];
        }

        // Balanced day
        if ($flags['balanced_day'] ?? false) {
            $insights[] = [
                'type' => self::INSIGHT_TYPE_POSITIVE,
                'message' => self::INSIGHT_BALANCED_DAY,
            ];
        }

        // No breaks at all
        if (($summary['total_focus_sessions'] ?? 0) === 1 && !($flags['burnout_risk'] ?? false)) {
            $insights[] = [
                'type' => self::INSIGHT_TYPE_TIP,
                'message' => self::INSIGHT_NO_BREAKS,
            ];
        }

        return $insights;
    }

    /**
     * Generate insights based on productive windows
     * 
     * @param array|null $bestWindow
     * @return array
     */
    private function generateWindowInsights(?array $bestWindow): array
    {
        $insights = [];

        if ($bestWindow) {
            $message = str_replace(
                ['{start}', '{end}'],
                [$bestWindow['start'], $bestWindow['end']],
                self::INSIGHT_BEST_FOCUS_WINDOW
            );

            $insights[] = [
                'type' => self::INSIGHT_TYPE_TIP,
                'message' => $message,
            ];
        }

        return $insights;
    }

    /**
     * Generate contextual insights based on overall patterns
     * 
     * @param array $flags
     * @param array $summary
     * @param array|null $bestWindow
     * @return array
     */
    private function generateContextualInsights(array $flags, array $summary, ?array $bestWindow): array
    {
        $insights = [];

        // Good focus pattern (multiple sessions, no major issues)
        $sessionCount = $summary['total_focus_sessions'] ?? 0;
        $hasNoMajorIssues = !($flags['too_many_short_sessions'] ?? false) && !($flags['burnout_risk'] ?? false);

        if ($sessionCount >= 3 && $hasNoMajorIssues && !($flags['balanced_day'] ?? false)) {
            $insights[] = [
                'type' => self::INSIGHT_TYPE_POSITIVE,
                'message' => self::INSIGHT_GOOD_FOCUS_PATTERN,
            ];
        }

        return $insights;
    }

    /**
     * Prioritize insights and limit to maximum count
     * 
     * Priority order:
     * 1. Warnings (burnout risk, short breaks)
     * 2. Positive feedback (balanced day, good patterns)
     * 3. Tips (best window, suggestions)
     * 
     * @param array $insights
     * @return array
     */
    private function prioritizeAndLimitInsights(array $insights): array
    {
        if (empty($insights)) {
            return $this->getNoDataInsight();
        }

        // Group insights by type
        $warnings = array_filter($insights, fn($i) => $i['type'] === self::INSIGHT_TYPE_WARNING);
        $positives = array_filter($insights, fn($i) => $i['type'] === self::INSIGHT_TYPE_POSITIVE);
        $tips = array_filter($insights, fn($i) => $i['type'] === self::INSIGHT_TYPE_TIP);

        // Reorder: warnings first, then positives, then tips
        $orderedInsights = array_merge($warnings, $positives, $tips);

        // Limit to maximum insights
        return array_slice($orderedInsights, 0, self::MAX_INSIGHTS_PER_DAY);
    }

    /**
     * Return insight for days with no data
     * 
     * @return array
     */
    private function getNoDataInsight(): array
    {
        return [
            [
                'type' => self::INSIGHT_TYPE_TIP,
                'message' => self::INSIGHT_NO_DATA,
            ],
        ];
    }

    /**
     * Return empty insight structure
     * 
     * @return array
     */
    private function getEmptyInsight(): array
    {
        return [
            'date' => now()->format('Y-m-d'),
            'insights' => $this->getNoDataInsight(),
        ];
    }

    /**
     * Generate insights for multiple days (batch processing)
     * 
     * @param array $timeLogs Array of TimeLog models
     * @return array Insights for each day
     */
    public function generateBatch(array $timeLogs): array
    {
        $batchInsights = [];

        foreach ($timeLogs as $timeLog) {
            $batchInsights[] = $this->generate($timeLog);
        }

        return $batchInsights;
    }

    /**
     * Get insight summary statistics for a period
     * 
     * @param array $timeLogs Array of TimeLog models
     * @return array Summary of insight types and patterns
     */
    public function getInsightSummary(array $timeLogs): array
    {
        $allInsights = $this->generateBatch($timeLogs);
        
        $summary = [
            'total_days' => count($allInsights),
            'warning_count' => 0,
            'positive_count' => 0,
            'tip_count' => 0,
            'most_common_insight' => null,
        ];

        $insightMessages = [];

        foreach ($allInsights as $dayInsights) {
            foreach ($dayInsights['insights'] as $insight) {
                $summary[$insight['type'] . '_count']++;
                $insightMessages[] = $insight['message'];
            }
        }

        // Find most common insight
        if (!empty($insightMessages)) {
            $messageCounts = array_count_values($insightMessages);
            $summary['most_common_insight'] = array_keys($messageCounts, max($messageCounts))[0] ?? null;
        }

        return $summary;
    }

    /**
     * Check if insights should be toned down (for balanced days)
     * 
     * @param array $flags
     * @return bool
     */
    private function shouldToneDownInsights(array $flags): bool
    {
        return $flags['balanced_day'] ?? false;
    }

    /**
     * Adjust insight tone based on overall day quality
     * 
     * @param array $insights
     * @param array $flags
     * @return array
     */
    private function adjustInsightTone(array $insights, array $flags): array
    {
        if (!$this->shouldToneDownInsights($flags)) {
            return $insights;
        }

        // Convert warnings to tips for balanced days
        return array_map(function ($insight) {
            if ($insight['type'] === self::INSIGHT_TYPE_WARNING) {
                $insight['type'] = self::INSIGHT_TYPE_TIP;
            }
            return $insight;
        }, $insights);
    }
}
