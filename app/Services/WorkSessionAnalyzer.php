<?php

namespace App\Services;

use App\Models\TimeLog;
use App\Models\BreakLog;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Work Session Analyzer Service
 * 
 * This service extracts Focus Sessions from TimeLog and BreakLog data.
 * 
 * Focus Session Definition:
 * A continuous working period between:
 * - clock in → break in
 * - break out → next break in  
 * - break out → clock out
 * 
 * A focus session ends when:
 * - a break starts, OR
 * - workday ends
 * 
 * Why sessions are split this way:
 * Focus sessions represent uninterrupted work periods where the employee
 * was actively working without taking breaks. This allows for analysis of
 * productivity patterns, focus duration, and work efficiency.
 */
class WorkSessionAnalyzer
{
    /**
     * Minimum focus session duration in minutes
     * Sessions shorter than this are considered noise and discarded
     */
    const MINIMUM_FOCUS_MINUTES = 5;

    /**
     * Extract focus sessions from a time log
     * 
     * @param TimeLog $timeLog The time log to analyze
     * @return array Array of focus sessions with structure:
     *               [
     *               'start_time' => Carbon,
     *               'end_time' => Carbon, 
     *               'duration_minutes' => int,
     *               ]
     */
    public function getFocusSessions(TimeLog $timeLog): array
    {
        // Validate required data
        if (!$timeLog->clock_in_time) {
            return [];
        }

        // Load completed breaks only (ignore incomplete breaks)
        $completedBreaks = $this->getCompletedBreaks($timeLog);
        
        // Extract focus sessions
        $sessions = $this->extractFocusSessions($timeLog, $completedBreaks);
        
        // Filter out sessions shorter than minimum duration
        return $this->filterValidSessions($sessions);
    }

    /**
     * Get completed breaks for the time log
     * Ignores incomplete breaks (missing break_end_time)
     * 
     * @param TimeLog $timeLog
     * @return Collection
     */
    private function getCompletedBreaks(TimeLog $timeLog): Collection
    {
        return $timeLog->breaks()
            ->whereNotNull('break_start_time')
            ->whereNotNull('break_end_time')
            ->orderBy('break_start_time', 'asc')
            ->get();
    }

    /**
     * Extract focus sessions from time log and breaks
     * 
     * @param TimeLog $timeLog
     * @param Collection $breaks
     * @return array
     */
    private function extractFocusSessions(TimeLog $timeLog, Collection $breaks): array
    {
        $sessions = [];
        $workStartTime = $timeLog->clock_in_time;
        $workEndTime = $timeLog->clock_out_time;

        // If no breaks, the entire work period is one focus session
        if ($breaks->isEmpty()) {
            if ($workEndTime) {
                return [$this->createFocusSession($workStartTime, $workEndTime)];
            }
            return []; // Incomplete workday
        }

        // Session 1: From clock in to first break start
        $firstBreak = $breaks->first();
        if ($firstBreak->break_start_time > $workStartTime) {
            $sessions[] = $this->createFocusSession($workStartTime, $firstBreak->break_start_time);
        }

        // Sessions between breaks
        for ($i = 0; $i < $breaks->count() - 1; $i++) {
            $currentBreak = $breaks[$i];
            $nextBreak = $breaks[$i + 1];

            // Session: From current break end to next break start
            if ($currentBreak->break_end_time && $nextBreak->break_start_time > $currentBreak->break_end_time) {
                $sessions[] = $this->createFocusSession(
                    $currentBreak->break_end_time,
                    $nextBreak->break_start_time
                );
            }
        }

        // Final session: From last break end to clock out
        $lastBreak = $breaks->last();
        if ($lastBreak->break_end_time && $workEndTime && $workEndTime > $lastBreak->break_end_time) {
            $sessions[] = $this->createFocusSession($lastBreak->break_end_time, $workEndTime);
        }

        return $sessions;
    }

    /**
     * Create a focus session array with calculated duration
     * 
     * @param Carbon $startTime
     * @param Carbon $endTime
     * @return array
     */
    private function createFocusSession(Carbon $startTime, Carbon $endTime): array
    {
        return [
            'start_time' => $startTime,
            'end_time' => $endTime,
            'duration_minutes' => $startTime->diffInMinutes($endTime),
        ];
    }

    /**
     * Filter sessions by minimum duration requirement
     * Sessions shorter than MINIMUM_FOCUS_MINUTES are discarded as noise
     * 
     * @param array $sessions
     * @return array
     */
    private function filterValidSessions(array $sessions): array
    {
        return array_filter($sessions, function ($session) {
            return $session['duration_minutes'] >= self::MINIMUM_FOCUS_MINUTES;
        });
    }

    /**
     * Get total focus time in minutes for a time log
     * 
     * @param TimeLog $timeLog
     * @return int Total focus minutes across all valid sessions
     */
    public function getTotalFocusMinutes(TimeLog $timeLog): int
    {
        $sessions = $this->getFocusSessions($timeLog);
        
        return array_reduce($sessions, function ($total, $session) {
            return $total + $session['duration_minutes'];
        }, 0);
    }

    /**
     * Get the longest focus session for a time log
     * 
     * @param TimeLog $timeLog
     * @return array|null Longest focus session or null if none found
     */
    public function getLongestFocusSession(TimeLog $timeLog): ?array
    {
        $sessions = $this->getFocusSessions($timeLog);
        
        if (empty($sessions)) {
            return null;
        }

        return collect($sessions)->sortByDesc('duration_minutes')->first();
    }

    /**
     * Get focus session statistics for a time log
     * 
     * @param TimeLog $timeLog
     * @return array Statistics including count, total minutes, average, and longest session
     */
    public function getFocusSessionStats(TimeLog $timeLog): array
    {
        $sessions = $this->getFocusSessions($timeLog);
        
        if (empty($sessions)) {
            return [
                'session_count' => 0,
                'total_focus_minutes' => 0,
                'average_session_minutes' => 0,
                'longest_session_minutes' => 0,
                'longest_session' => null,
            ];
        }

        $totalMinutes = array_sum(array_column($sessions, 'duration_minutes'));
        $sessionCount = count($sessions);
        $longestSession = $this->getLongestFocusSession($timeLog);

        return [
            'session_count' => $sessionCount,
            'total_focus_minutes' => $totalMinutes,
            'average_session_minutes' => round($totalMinutes / $sessionCount, 2),
            'longest_session_minutes' => $longestSession['duration_minutes'],
            'longest_session' => $longestSession,
        ];
    }
}
