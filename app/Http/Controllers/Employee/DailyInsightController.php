<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\TimeLog;
use App\Models\User;
use App\Services\WorkBehaviorAnalyzer;
use App\Services\ProductiveWindowAnalyzer;
use App\Services\DailyInsightGenerator;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

/**
 * Daily Insight Controller
 * 
 * Provides employees with personalized insights about their work patterns,
 * focus sessions, and productivity windows.
 * 
 * This controller is employee-first and provides coaching-style feedback
 * to help users understand and optimize their work habits.
 */
class DailyInsightController extends Controller
{
    /**
     * @var WorkBehaviorAnalyzer
     */
    private WorkBehaviorAnalyzer $behaviorAnalyzer;

    /**
     * @var ProductiveWindowAnalyzer
     */
    private ProductiveWindowAnalyzer $windowAnalyzer;

    /**
     * @var DailyInsightGenerator
     */
    private DailyInsightGenerator $insightGenerator;

    /**
     * DailyInsightController constructor
     * 
     * @param WorkBehaviorAnalyzer $behaviorAnalyzer
     * @param ProductiveWindowAnalyzer $windowAnalyzer
     * @param DailyInsightGenerator $insightGenerator
     */
    public function __construct(
        WorkBehaviorAnalyzer $behaviorAnalyzer,
        ProductiveWindowAnalyzer $windowAnalyzer,
        DailyInsightGenerator $insightGenerator
    ) {
        $this->behaviorAnalyzer = $behaviorAnalyzer;
        $this->windowAnalyzer = $windowAnalyzer;
        $this->insightGenerator = $insightGenerator;
    }

    /**
     * Get daily insights for the authenticated employee
     * 
     * Returns comprehensive analysis including:
     * - Focus session summary
     * - Behavior pattern flags
     * - Productive time windows
     * - Personalized insights
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function show(Request $request): JsonResponse
    {
        try {
            /** @var User $user */
            $user = $request->user();
            
            // Debug: Log user info
            \Log::info('Daily insights request', ['user_id' => $user?->id, 'user_email' => $user?->email]);
            
            // Get today's time log or latest available
            $timeLog = $this->getTimeLogForUser($user);
            
            // Debug: Log time log info
            \Log::info('Time log found', ['time_log_id' => $timeLog?->id, 'date' => $timeLog?->date]);
            
            // If no time log exists, return empty structure
            if (!$timeLog) {
                \Log::info('No time log found, returning empty response');
                return response()->json($this->getEmptyResponse());
            }

            // Generate comprehensive analysis
            $response = $this->generateInsightResponse($timeLog);
            
            // Debug: Log response summary
            \Log::info('Generated insights', [
                'insights_count' => count($response['insights']['insights'] ?? []),
                'windows_count' => count($response['productive_windows'] ?? []),
            ]);

            return response()->json($response);
            
        } catch (\Exception $e) {
            // Log error but don't expose details to user
            \Log::error('Daily insight generation failed', [
                'user_id' => $request->user()?->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json($this->getEmptyResponse(), 500);
        }
    }

    /**
     * Get time log for the user (today's or latest)
     * 
     * @param User $user
     * @return TimeLog|null
     */
    private function getTimeLogForUser(User $user): ?TimeLog
    {
        $today = now()->toDateString();
        
        // Try to get today's time log first
        $todayLog = TimeLog::where('user_id', $user->id)
            ->where('date', $today)
            ->first();

        if ($todayLog) {
            return $todayLog;
        }

        // Fallback to latest time log
        return TimeLog::where('user_id', $user->id)
            ->orderBy('date', 'desc')
            ->first();
    }

    /**
     * Generate comprehensive insight response
     * 
     * @param TimeLog $timeLog
     * @return array
     */
    private function generateInsightResponse(TimeLog $timeLog): array
    {
        // Get behavior analysis
        $behaviorAnalysis = $this->behaviorAnalyzer->analyze($timeLog);
        
        // Get productive windows
        $windowAnalysis = $this->windowAnalyzer->analyze($timeLog);
        
        // Get daily insights
        $insightAnalysis = $this->insightGenerator->generate($timeLog);

        return [
            'date' => $insightAnalysis['date'],
            'summary' => $behaviorAnalysis['summary'],
            'behavior_flags' => $behaviorAnalysis['flags'],
            'productive_windows' => $windowAnalysis['windows'],
            'best_focus_window' => $windowAnalysis['best_window'],
            'insights' => $insightAnalysis['insights'],
        ];
    }

    /**
     * Get empty response structure for days with no data
     * 
     * @return array
     */
    private function getEmptyResponse(): array
    {
        return [
            'date' => now()->toDateString(),
            'summary' => [
                'total_focus_sessions' => 0,
                'average_session_minutes' => 0,
                'longest_session_minutes' => 0,
            ],
            'behavior_flags' => [
                'too_many_short_sessions' => false,
                'burnout_risk' => false,
                'balanced_day' => false,
            ],
            'productive_windows' => [],
            'best_focus_window' => null,
            'insights' => [
                [
                    'type' => 'tip',
                    'message' => 'No work data available for today. Start tracking your time to see personalized insights!',
                ]
            ],
        ];
    }
}
