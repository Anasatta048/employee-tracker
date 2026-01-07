<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\TimeLog;
use App\Models\BreakLog;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Inertia\Inertia;

class TimeTrackingController extends Controller
{
    public function debug()
    {
        $user = Auth::user();
        
        // Get all time logs for debugging
        $allTimeLogs = TimeLog::where('user_id', $user->id)
            ->orderBy('date', 'desc')
            ->take(5)
            ->get();
            
        // Get today's time log
        $todayTimeLog = TimeLog::where('user_id', $user->id)
            ->where('date', Carbon::today())
            ->first();
        
        return response()->json([
            'user_id' => $user->id,
            'user_email' => $user->email,
            'today' => Carbon::today()->toDateString(),
            'today_time_log' => $todayTimeLog,
            'all_time_logs' => $allTimeLogs,
            'active_time_log' => $todayTimeLog && $todayTimeLog->isActive(),
        ]);
    }

    public function clockIn(Request $request)
    {
        $user = Auth::user();
        
        Log::info('Clock in attempt for user: ' . $user->id . ' (' . $user->email . ') on date: ' . Carbon::today()->toDateString());
        
        // Check if user is already clocked in today
        $activeTimeLog = TimeLog::forUser($user->id)
            ->forDate(Carbon::today())
            ->active()
            ->first();
            
        if ($activeTimeLog) {
            Log::info('User has active time log, auto-clocking out previous session before new clock in');
            
            // Auto-clock out the active session
            $this->performClockOut($activeTimeLog, $user);
        }

        Log::info('Creating new time log for user: ' . $user->id);
        
        // Create new time log
        $timeLog = TimeLog::create([
            'user_id' => $user->id,
            'date' => Carbon::today(),
            'clock_in_time' => Carbon::now(),
            'state' => 'WORKING',
            'total_work_seconds' => 0,
            'total_break_seconds' => 0,
            'notes' => $request->notes ?? null,
        ]);

        Log::info('Time log created successfully with ID: ' . $timeLog->id . ' and state: ' . $timeLog->state);

        return response()->json([
            'success' => true,
            'message' => 'Clocked in successfully',
            'time_log' => $timeLog,
            'user_history' => $this->getUserTimeHistory($user->id)
        ]);
    }

    public function clockOut()
    {
        $user = Auth::user();
        
        // Get active time log
        $activeTimeLog = TimeLog::forUser($user->id)
            ->forDate(Carbon::today())
            ->active()
            ->first();
            
        if (!$activeTimeLog) {
            return response()->json([
                'success' => false,
                'message' => 'No active time log found'
            ], 400);
        }

        $this->performClockOut($activeTimeLog, $user);

        return response()->json([
            'success' => true,
            'message' => 'Clocked out successfully',
            'time_log' => $activeTimeLog->fresh(),
            'user_history' => $this->getUserTimeHistory($user->id)
        ]);
    }

    private function performClockOut(TimeLog $timeLog, $user)
    {
        // End any active breaks
        $activeBreak = BreakLog::forUser($user->id)
            ->active()
            ->first();

        if ($activeBreak) {
            // Calculate break duration
            $duration = $activeBreak->break_start_time->diffInSeconds(Carbon::now(), true);
            
            // Update break log
            $activeBreak->update([
                'break_end_time' => Carbon::now(),
                'duration_seconds' => $duration,
            ]);

            Log::info('Auto-ended break with duration: ' . $duration . ' seconds');
        }

        // Calculate total break time (all completed breaks including auto-ended ones)
        $totalBreakSeconds = BreakLog::forUser($user->id)
            ->where('time_log_id', $timeLog->id)
            ->completed()
            ->sum('duration_seconds');

        // Calculate work time by subtracting break time from total elapsed time
        $totalWorkSeconds = $this->calculateWorkTime($timeLog->clock_in_time, Carbon::now(), $totalBreakSeconds);

        // Update time log
        $timeLog->update([
            'clock_out_time' => Carbon::now(),
            'state' => 'CLOCKED_OUT',
            'total_work_seconds' => $totalWorkSeconds,
            'total_break_seconds' => $totalBreakSeconds,
        ]);

        Log::info('Time log completed - Work: ' . $totalWorkSeconds . 's, Break: ' . $totalBreakSeconds . 's');
    }

    public function startBreak(Request $request)
    {
        $user = Auth::user();
        
        // Get active time log
        $activeTimeLog = TimeLog::forUser($user->id)
            ->forDate(Carbon::today())
            ->where('state', 'WORKING')
            ->first();
            
        if (!$activeTimeLog) {
            return response()->json([
                'success' => false,
                'message' => 'You must be clocked in to start a break'
            ], 400);
        }

        // Check if already on break
        $activeBreak = BreakLog::forUser($user->id)
            ->active()
            ->first();
            
        if ($activeBreak) {
            return response()->json([
                'success' => false,
                'message' => 'You are already on a break',
                'current_break' => $activeBreak
            ], 400);
        }

        // Create new break log
        $breakLog = BreakLog::create([
            'user_id' => $user->id,
            'time_log_id' => $activeTimeLog->id,
            'break_start_time' => Carbon::now(),
            'break_type' => $request->break_type ?? 'OTHER',
            'notes' => $request->notes ?? null,
        ]);

        // Update time log state
        $activeTimeLog->update(['state' => 'ON_BREAK']);

        Log::info('Break started with type: ' . $breakLog->break_type . ' for time log: ' . $activeTimeLog->id);

        return response()->json([
            'success' => true,
            'message' => 'Break started',
            'break_log' => $breakLog,
            'time_log' => $activeTimeLog->fresh(),
            'user_history' => $this->getUserTimeHistory($user->id)
        ]);
    }

    public function endBreak()
    {
        $user = Auth::user();
        
        // Get active break
        $activeBreak = BreakLog::forUser($user->id)
            ->active()
            ->first();
            
        if (!$activeBreak) {
            return response()->json([
                'success' => false,
                'message' => 'No active break found'
            ], 400);
        }

        // Calculate break duration
        $duration = $activeBreak->break_start_time->diffInSeconds(Carbon::now(), true);

        // Update break log
        $activeBreak->update([
            'break_end_time' => Carbon::now(),
            'duration_seconds' => $duration,
        ]);

        // Update time log state
        $activeBreak->timeLog->update(['state' => 'WORKING']);

        Log::info('Break ended with duration: ' . $duration . ' seconds');

        return response()->json([
            'success' => true,
            'message' => 'Break ended',
            'break_log' => $activeBreak->fresh(),
            'time_log' => $activeBreak->timeLog->fresh(),
            'user_history' => $this->getUserTimeHistory($user->id)
        ]);
    }

    public function getCurrentStatus()
    {
        $user = Auth::user();
        
        Log::info('Getting current status for user: ' . $user->id . ' (' . $user->email . ') on date: ' . Carbon::today()->toDateString());
        
        // Get all time logs for today
        $todayTimeLogs = TimeLog::forUser($user->id)
            ->forDate(Carbon::today())
            ->orderBy('clock_in_time', 'desc')
            ->get();

        $activeTimeLog = $todayTimeLogs->firstWhere('state', '!=', 'CLOCKED_OUT');
        $completedTimeLogs = $todayTimeLogs->where('state', 'CLOCKED_OUT');

        if (!$activeTimeLog && $completedTimeLogs->isEmpty()) {
            Log::info('No time log found for today for user: ' . $user->id);
            return response()->json([
                'state' => 'NOT_STARTED',
                'clock_in_time' => null,
                'total_work_seconds' => 0,
                'total_break_seconds' => 0,
                'current_break_start' => null,
                'message' => 'No time log found for today',
                'user_history' => $this->getUserTimeHistory($user->id)
            ]);
        }

        // Calculate totals for completed sessions
        $completedWorkSeconds = $completedTimeLogs->sum('total_work_seconds');
        $completedBreakSeconds = $completedTimeLogs->sum('total_break_seconds');

        $currentBreak = null;
        $elapsedWorkSeconds = $completedWorkSeconds;
        $elapsedBreakSeconds = $completedBreakSeconds;

        if ($activeTimeLog) {
            Log::info('Found active time log with state: ' . $activeTimeLog->state . ' and ID: ' . $activeTimeLog->id);

            // Get current break if any
            $currentBreak = BreakLog::forUser($user->id)
                ->active()
                ->first();

            // Calculate for active session
            $now = Carbon::now();

            if ($activeTimeLog->state === 'WORKING') {
                // Get all completed breaks for this time log
                $completedBreaks = BreakLog::forUser($user->id)
                    ->where('time_log_id', $activeTimeLog->id)
                    ->completed()
                    ->get();
                
                // Calculate total break time
                $totalBreakTime = $completedBreaks->sum('duration_seconds');
                
                // Calculate total elapsed time from clock in to now
                $totalElapsedSeconds = $activeTimeLog->clock_in_time->diffInSeconds($now, true);
                
                // Work time = total elapsed time - total break time
                $currentWorkSeconds = max(0, $totalElapsedSeconds - $totalBreakTime);
                $currentBreakSeconds = $totalBreakTime;
                
                $elapsedWorkSeconds += $currentWorkSeconds;
                $elapsedBreakSeconds += $currentBreakSeconds;
                
            } elseif ($activeTimeLog->state === 'ON_BREAK' && $currentBreak) {
                // Get all completed breaks before the current break
                $completedBreaks = BreakLog::forUser($user->id)
                    ->where('time_log_id', $activeTimeLog->id)
                    ->where('id', '!=', $currentBreak->id)
                    ->completed()
                    ->get();
                
                // Calculate work time up to when break started
                $workTimeUntilBreak = $activeTimeLog->clock_in_time->diffInSeconds($currentBreak->break_start_time, true);
                
                // Subtract completed breaks from work time
                $totalCompletedBreakTime = $completedBreaks->sum('duration_seconds');
                $currentWorkSeconds = max(0, $workTimeUntilBreak - $totalCompletedBreakTime);
                
                // Current break time + completed breaks
                $currentBreakTime = $currentBreak->break_start_time->diffInSeconds($now, true);
                $currentBreakSeconds = $totalCompletedBreakTime + $currentBreakTime;

                $elapsedWorkSeconds += $currentWorkSeconds;
                $elapsedBreakSeconds += $currentBreakSeconds;
            }
        } else {
            // No active, use the latest completed
            $activeTimeLog = $completedTimeLogs->first();
        }

        // Calculate daily totals
        $dailyBreakSeconds = BreakLog::forUser($user->id)
            ->whereHas('timeLog', function($query) {
                $query->forDate(Carbon::today());
            })
            ->sum('duration_seconds');

        $firstClockIn = $todayTimeLogs->whereNotNull('clock_in_time')->min('clock_in_time');
        $lastClockOut = $todayTimeLogs->whereNotNull('clock_out_time')->max('clock_out_time');

        if (!$lastClockOut && $activeTimeLog) {
            $lastClockOut = Carbon::now();
        }

        $dailyWorkSeconds = 0;
        if ($firstClockIn && $lastClockOut) {
            $totalElapsedForDay = $firstClockIn->diffInSeconds($lastClockOut, true);
            $dailyWorkSeconds = max(0, $totalElapsedForDay - $dailyBreakSeconds);
        }

        Log::info('Status check - State: ' . ($activeTimeLog ? $activeTimeLog->state : 'COMPLETED') . ', Work: ' . $elapsedWorkSeconds . 's, Break: ' . $elapsedBreakSeconds . 's, Daily Work: ' . $dailyWorkSeconds . 's, Daily Break: ' . $dailyBreakSeconds . 's');

        return response()->json([
            'state' => $activeTimeLog ? $activeTimeLog->state : 'COMPLETED',
            'clock_in_time' => $activeTimeLog ? $activeTimeLog->clock_in_time : null,
            'total_work_seconds' => $activeTimeLog ? $activeTimeLog->total_work_seconds : 0,
            'total_break_seconds' => $activeTimeLog ? $activeTimeLog->total_break_seconds : 0,
            'current_break_start' => $currentBreak ? $currentBreak->break_start_time : null,
            'time_log_id' => $activeTimeLog ? $activeTimeLog->id : null,
            'elapsed_work_seconds' => $elapsedWorkSeconds,
            'elapsed_break_seconds' => $elapsedBreakSeconds,
            'daily_work_seconds' => $dailyWorkSeconds,
            'daily_break_seconds' => $dailyBreakSeconds,
            'message' => "Current status: " . ($activeTimeLog ? $activeTimeLog->state : 'COMPLETED'),
            'user_history' => $this->getUserTimeHistory($user->id)
        ]);
    }

    public function getUserTimeHistory($userId = null)
    {
        $userId = $userId ?? Auth::id();
        
        // Get time logs for the last 30 days
        $timeLogs = TimeLog::forUser($userId)
            ->where('date', '>=', Carbon::now()->subDays(30))
            ->orderBy('date', 'desc')
            ->with(['breaks' => function($query) {
                $query->orderBy('break_start_time', 'desc');
            }])
            ->get()
            ->map(function ($timeLog) {
                return [
                    'id' => $timeLog->id,
                    'date' => $timeLog->date->format('Y-m-d'),
                    'clock_in_time' => $timeLog->clock_in_time?->format('H:i:s'),
                    'clock_out_time' => $timeLog->clock_out_time?->format('H:i:s'),
                    'state' => $timeLog->state,
                    'total_work_seconds' => $timeLog->total_work_seconds,
                    'total_break_seconds' => $timeLog->total_break_seconds,
                    'formatted_work_time' => $timeLog->getFormattedWorkTime(),
                    'formatted_break_time' => $timeLog->getFormattedBreakTime(),
                    'breaks' => $timeLog->breaks->map(function ($break) {
                        return [
                            'id' => $break->id,
                            'break_start_time' => $break->break_start_time->format('H:i:s'),
                            'break_end_time' => $break->break_end_time?->format('H:i:s'),
                            'duration_seconds' => $break->duration_seconds,
                            'formatted_duration' => $break->getFormattedDuration(),
                            'break_type' => $break->break_type,
                            'break_type_label' => $break->getBreakTypeLabel(),
                            'break_type_color' => $break->getBreakTypeColor(),
                            'notes' => $break->notes,
                        ];
                    }),
                    'notes' => $timeLog->notes,
                ];
            });

        // Calculate totals
        $totalWorkSeconds = $timeLogs->sum('total_work_seconds');
        $totalBreakSeconds = $timeLogs->sum('total_break_seconds');
        $distinctWorkedDays = $timeLogs
            ->filter(function ($log) {
                return $log['state'] === 'CLOCKED_OUT';
            })
            ->pluck('date')
            ->unique();
        $totalDaysWorked = $distinctWorkedDays->count();

        return [
            'time_logs' => $timeLogs,
            'summary' => [
                'total_work_seconds' => $totalWorkSeconds,
                'total_break_seconds' => $totalBreakSeconds,
                'total_days_worked' => $totalDaysWorked,
                'average_work_seconds' => $totalDaysWorked > 0 ? $totalWorkSeconds / $totalDaysWorked : 0,
                'formatted_total_work_time' => $this->formatSeconds($totalWorkSeconds),
                'formatted_total_break_time' => $this->formatSeconds($totalBreakSeconds),
                'formatted_average_work_time' => $this->formatSeconds($totalDaysWorked > 0 ? $totalWorkSeconds / $totalDaysWorked : 0),
            ]
        ];
    }

    private function calculateWorkTime($clockInTime, $clockOutTime, $totalBreakSeconds)
    {
        $totalElapsedSeconds = $clockInTime->diffInSeconds($clockOutTime, true);
        $workSeconds = max(0, $totalElapsedSeconds - $totalBreakSeconds);
        
        Log::info('Work time calculation - Elapsed: ' . $totalElapsedSeconds . 's, Break: ' . $totalBreakSeconds . 's, Work: ' . $workSeconds . 's');
        
        return $workSeconds;
    }

    private function formatSeconds($seconds)
    {
        $hours = floor($seconds / 3600);
        $minutes = floor(($seconds % 3600) / 60);
        $secs = $seconds % 60;
        
        return sprintf('%02d:%02d:%02d', $hours, $minutes, $secs);
    }

    public function myTime()
    {
        return Inertia::render('MyTime');
    }

    public function getTimeReport(Request $request)
    {
        $request->validate([
            'date_from' => 'required|date',
            'date_to' => 'required|date|after_or_equal:date_from',
        ]);

        $user = Auth::user();
        $dateFrom = $request->date_from;
        $dateTo = $request->date_to;

        // Get time logs in range
        $timeLogs = TimeLog::forUser($user->id)
            ->where('date', '>=', $dateFrom)
            ->where('date', '<=', $dateTo)
            ->with('breaks')
            ->get();

        $totalWork = $timeLogs->sum('total_work_seconds');
        $totalBreak = $timeLogs->sum('total_break_seconds');

        // Group by date
        $dates = $timeLogs->groupBy('date')->map(function($logs, $date) {
            return [
                'date' => $date,
                'total_work_seconds' => $logs->sum('total_work_seconds'),
                'total_break_seconds' => $logs->sum('total_break_seconds'),
                'sessions' => $logs->count(),
                'formatted_work_time' => $this->formatSeconds($logs->sum('total_work_seconds')),
                'formatted_break_time' => $this->formatSeconds($logs->sum('total_break_seconds')),
            ];
        })->values();

        return response()->json([
            'total_work_seconds' => $totalWork,
            'total_break_seconds' => $totalBreak,
            'formatted_total_work_time' => $this->formatSeconds($totalWork),
            'formatted_total_break_time' => $this->formatSeconds($totalBreak),
            'dates' => $dates,
        ]);
    }

    public function getDateHistory($date)
    {
        $user = Auth::user();

        $timeLogs = TimeLog::forUser($user->id)
            ->forDate($date)
            ->with(['breaks' => function($query) {
                $query->orderBy('break_start_time', 'desc');
            }])
            ->get()
            ->map(function ($timeLog) {
                return [
                    'id' => $timeLog->id,
                    'date' => $timeLog->date->format('Y-m-d'),
                    'clock_in_time' => $timeLog->clock_in_time?->format('H:i:s'),
                    'clock_out_time' => $timeLog->clock_out_time?->format('H:i:s'),
                    'state' => $timeLog->state,
                    'total_work_seconds' => $timeLog->total_work_seconds,
                    'total_break_seconds' => $timeLog->total_break_seconds,
                    'formatted_work_time' => $timeLog->getFormattedWorkTime(),
                    'formatted_break_time' => $timeLog->getFormattedBreakTime(),
                    'breaks' => $timeLog->breaks->map(function ($break) {
                        return [
                            'id' => $break->id,
                            'break_start_time' => $break->break_start_time->format('H:i:s'),
                            'break_end_time' => $break->break_end_time?->format('H:i:s'),
                            'duration_seconds' => $break->duration_seconds,
                            'formatted_duration' => $break->getFormattedDuration(),
                            'break_type' => $break->break_type,
                            'break_type_label' => $break->getBreakTypeLabel(),
                            'break_type_color' => $break->getBreakTypeColor(),
                            'notes' => $break->notes,
                        ];
                    }),
                    'notes' => $timeLog->notes,
                ];
            });

        return response()->json([
            'time_logs' => $timeLogs,
        ]);
    }
    public function adminReports()
    {
        $employees = User::where(function($query) {
            $query->where('role', 'employee')
                  ->orWhere('role', 'admin');
        })->where(function($query) {
            $query->where('is_approved', true)
                  ->orWhere('role', 'admin'); // Admins don't need approval
        })->get();
        return Inertia::render('Admin/Reports', [
            'employees' => $employees,
        ]);
    }

    public function getEmployeeReport(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'date_from' => 'required|date',
            'date_to' => 'required|date|after_or_equal:date_from',
        ]);

        $userId = $request->user_id;
        $dateFrom = $request->date_from;
        $dateTo = $request->date_to;

        // Get time logs in range
        $timeLogs = TimeLog::forUser($userId)
            ->where('date', '>=', $dateFrom)
            ->where('date', '<=', $dateTo)
            ->with('breaks')
            ->get();

        $totalWork = $timeLogs->sum('total_work_seconds');
        $totalBreak = $timeLogs->sum('total_break_seconds');

        // Check if this is a single day or short date range report (1-3 days)
        $dateFromCarbon = Carbon::parse($dateFrom);
        $dateToCarbon = Carbon::parse($dateTo);
        $daysDifference = $dateFromCarbon->diffInDays($dateToCarbon) + 1; // +1 because inclusive
        $isShortRange = $daysDifference <= 3;
        
        if ($isShortRange) {
            // Daily breakdown for short ranges
            $days = collect();
            $currentDate = $dateFromCarbon->copy();
            
            while ($currentDate <= $dateToCarbon) {
                $dayLogs = $timeLogs->filter(function($log) use ($currentDate) {
                    return $log->date->format('Y-m-d') === $currentDate->format('Y-m-d');
                });
                
                $dayWorkSeconds = $dayLogs->sum('total_work_seconds');
                $dayHours = round($dayWorkSeconds / 3600, 2);
                
                $isWeekday = $currentDate->isWeekday();
                $targetHours = $isWeekday ? 8 : 0;
                
                $status = $dayHours >= $targetHours ? 'ahead' : 'behind';
                $difference = round(abs($dayHours - $targetHours), 2);
                
                $days->push([
                    'date' => $currentDate->format('Y-m-d'),
                    'is_weekday' => $isWeekday,
                    'total_work_seconds' => $dayWorkSeconds,
                    'formatted_work_time' => $this->formatSeconds($dayWorkSeconds),
                    'day_hours' => $dayHours,
                    'target_hours' => $targetHours,
                    'status' => $status,
                    'difference' => $difference,
                    'sessions' => $dayLogs->count(),
                ]);
                
                $currentDate->addDay();
            }

            return response()->json([
                'total_work_seconds' => $totalWork,
                'total_break_seconds' => $totalBreak,
                'formatted_total_work_time' => $this->formatSeconds($totalWork),
                'formatted_total_break_time' => $this->formatSeconds($totalBreak),
                'is_single_day' => false, // Changed to false since it's now short range
                'is_short_range' => true,
                'days' => $days,
            ]);
        }

        // Group by week
        $weeks = collect();
        $currentDate = Carbon::parse($dateFrom)->startOfWeek();
        $endDate = Carbon::parse($dateTo)->endOfWeek();

        while ($currentDate <= $endDate) {
            $weekStart = $currentDate->copy();
            $weekEnd = $currentDate->copy()->endOfWeek();

            $weekLogs = $timeLogs->filter(function($log) use ($weekStart, $weekEnd) {
                $logDate = Carbon::parse($log->date);
                return $logDate >= $weekStart && $logDate <= $weekEnd;
            });

            $weekWorkSeconds = $weekLogs->sum('total_work_seconds');
            $weekHours = round($weekWorkSeconds / 3600, 2);
            
            // Calculate target: 8 hours per weekday (Mon-Fri)
            $workingDays = 0;
            $day = $weekStart->copy();
            while ($day <= $weekEnd) {
                if ($day->isWeekday()) { // Monday to Friday
                    $workingDays++;
                }
                $day->addDay();
            }
            $targetHours = $workingDays * 8;
            
            $status = $weekHours >= $targetHours ? 'ahead' : 'behind';
            $difference = abs($weekHours - $targetHours);

            $weeks->push([
                'week_start' => $weekStart->format('Y-m-d'),
                'week_end' => $weekEnd->format('Y-m-d'),
                'total_work_seconds' => $weekWorkSeconds,
                'formatted_work_time' => $this->formatSeconds($weekWorkSeconds),
                'week_hours' => $weekHours,
                'target_hours' => $targetHours,
                'working_days' => $workingDays,
                'status' => $status,
                'difference' => $difference,
                'sessions' => $weekLogs->count(),
            ]);

            $currentDate->addWeek();
        }

        return response()->json([
            'total_work_seconds' => $totalWork,
            'total_break_seconds' => $totalBreak,
            'formatted_total_work_time' => $this->formatSeconds($totalWork),
            'formatted_total_break_time' => $this->formatSeconds($totalBreak),
            'is_single_day' => false,
            'is_short_range' => false,
            'weeks' => $weeks,
        ]);
    }

    public function getEmployeeHistory($userId)
    {
        $user = User::findOrFail($userId);

        $timeLogs = TimeLog::forUser($userId)
            ->where('date', '>=', Carbon::now()->subDays(90))
            ->with(['breaks' => function($query) {
                $query->orderBy('break_start_time', 'desc');
            }])
            ->orderBy('date', 'desc')
            ->get()
            ->map(function ($timeLog) {
                return [
                    'id' => $timeLog->id,
                    'date' => $timeLog->date->format('Y-m-d'),
                    'clock_in_time' => $timeLog->clock_in_time?->format('H:i:s'),
                    'clock_out_time' => $timeLog->clock_out_time?->format('H:i:s'),
                    'state' => $timeLog->state,
                    'total_work_seconds' => $timeLog->total_work_seconds,
                    'total_break_seconds' => $timeLog->total_break_seconds,
                    'formatted_work_time' => $timeLog->getFormattedWorkTime(),
                    'formatted_break_time' => $timeLog->getFormattedBreakTime(),
                    'breaks' => $timeLog->breaks->map(function ($break) {
                        return [
                            'id' => $break->id,
                            'break_start_time' => $break->break_start_time->format('H:i:s'),
                            'break_end_time' => $break->break_end_time?->format('H:i:s'),
                            'duration_seconds' => $break->duration_seconds,
                            'formatted_duration' => $break->getFormattedDuration(),
                            'break_type' => $break->break_type,
                            'break_type_label' => $break->getBreakTypeLabel(),
                            'break_type_color' => $break->getBreakTypeColor(),
                            'notes' => $break->notes,
                        ];
                    }),
                    'notes' => $timeLog->notes,
                ];
            });

        return response()->json([
            'employee' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ],
            'time_logs' => $timeLogs,
        ]);
    }

    public function dailySheet()
    {
        $employees = User::all(['id', 'name', 'email', 'role']);
        return Inertia::render('Admin/DailySheet', [
            'employees' => $employees,
        ]);
    }

    public function getDailyAttendance(Request $request)
    {
        $request->validate([
            'date' => 'required|date',
        ]);

        $date = $request->date;

        // Get all non-admin users
        $users = User::where('role', '!=', 'admin')->get();

        $attendance = collect();

        foreach ($users as $user) {
            // Get time logs for the specific date
            $timeLogs = TimeLog::forUser($user->id)
                ->where('date', $date)
                ->with('breaks')
                ->get();

            $totalWorkSeconds = $timeLogs->sum('total_work_seconds');
            $totalBreakSeconds = $timeLogs->sum('total_break_seconds');
            $totalHours = round($totalWorkSeconds / 3600, 2);

            // Calculate target and difference
            $dateCarbon = Carbon::parse($date);
            $isWeekday = $dateCarbon->isWeekday();
            $targetHours = $isWeekday ? 8 : 0;
            $difference = round($targetHours - $totalHours, 2);
            $status = $totalHours >= $targetHours ? 'ahead' : 'behind';

            // Get current status
            $latestLog = TimeLog::forUser($user->id)
                ->where('date', $date)
                ->orderBy('created_at', 'desc')
                ->first();

            $currentState = 'Not Started';
            $isWorking = false;

            if ($latestLog) {
                $currentState = $latestLog->state;
                $isWorking = $latestLog->isActive();
            }

            // Get clock in/out times - find earliest clock in and latest clock out
            $earliestClockIn = $timeLogs->min('clock_in_time');
            $latestClockOut = $timeLogs->where('state', 'CLOCKED_OUT')->max('clock_out_time');

            // Format times with Asia/Karachi timezone
            $clockInTime = $earliestClockIn ? Carbon::parse($earliestClockIn)->setTimezone('Asia/Karachi')->format('H:i:s') : null;
            $clockOutTime = $latestClockOut ? Carbon::parse($latestClockOut)->setTimezone('Asia/Karachi')->format('H:i:s') : null;

            $attendance->push([
                'employee_id' => $user->id,
                'employee_name' => $user->name,
                'employee_email' => $user->email,
                'employee_role' => $user->role,
                'date' => $date,
                'is_weekday' => $isWeekday,
                'clock_in_time' => $clockInTime,
                'clock_out_time' => $clockOutTime,
                'work_time_formatted' => $this->formatSeconds($totalWorkSeconds),
                'break_time_formatted' => $this->formatSeconds($totalBreakSeconds),
                'total_hours' => $totalHours,
                'target_hours' => $targetHours,
                'difference' => $difference,
                'status' => $status,
                'current_state' => $currentState,
                'is_working' => $isWorking,
                'sessions_count' => $timeLogs->count(),
            ]);
        }

        return response()->json([
            'date' => $date,
            'attendance' => $attendance,
        ]);
    }

    public function exportDailyAttendance($date)
    {
        // Get all non-admin users
        $users = User::where('role', '!=', 'admin')->get();

        $attendance = collect();

        foreach ($users as $user) {
            // Get time logs for the specific date
            $timeLogs = TimeLog::forUser($user->id)
                ->where('date', $date)
                ->with('breaks')
                ->get();

            $totalWorkSeconds = $timeLogs->sum('total_work_seconds');
            $totalBreakSeconds = $timeLogs->sum('total_break_seconds');
            $totalHours = round($totalWorkSeconds / 3600, 2);

            // Calculate target and difference
            $dateCarbon = Carbon::parse($date);
            $isWeekday = $dateCarbon->isWeekday();
            $targetHours = $isWeekday ? 8 : 0;
            $difference = round($targetHours - $totalHours, 2);
            $status = $totalHours >= $targetHours ? 'ahead' : 'behind';

            // Get current status
            $latestLog = TimeLog::forUser($user->id)
                ->where('date', $date)
                ->orderBy('created_at', 'desc')
                ->first();

            $currentState = 'Not Started';
            $isWorking = false;

            if ($latestLog) {
                $currentState = $latestLog->state;
                $isWorking = $latestLog->isActive();
            }

            // Get clock in/out times - find earliest clock in and latest clock out
            $earliestClockIn = $timeLogs->min('clock_in_time');
            $latestClockOut = $timeLogs->where('state', 'CLOCKED_OUT')->max('clock_out_time');

            // Format times with Asia/Karachi timezone
            $clockInTime = $earliestClockIn ? Carbon::parse($earliestClockIn)->setTimezone('Asia/Karachi')->format('H:i:s') : 'N/A';
            $clockOutTime = $latestClockOut ? Carbon::parse($latestClockOut)->setTimezone('Asia/Karachi')->format('H:i:s') : 'N/A';

            $attendance->push([
                'Employee Name' => $user->name,
                'Email' => $user->email,
                'Role' => $user->role,
                'Date' => $date,
                'Day Type' => $isWeekday ? 'Weekday' : 'Weekend',
                'Clock In Time' => $clockInTime,
                'Clock Out Time' => $clockOutTime,
                'Work Time' => $this->formatSeconds($totalWorkSeconds),
                'Break Time' => $this->formatSeconds($totalBreakSeconds),
                'Total Hours' => $totalHours,
                'Target Hours' => $targetHours,
                'Difference' => $difference,
                'Status' => $status,
                'Current State' => $currentState,
                'Is Working' => $isWorking ? 'Yes' : 'No',
                'Sessions' => $timeLogs->count(),
            ]);
        }

        // Create CSV content
        $headers = array_keys($attendance->first() ?: []);
        $csvContent = implode(',', array_map(function($header) {
            return '"' . str_replace('"', '""', $header) . '"';
        }, $headers)) . "\n";

        foreach ($attendance as $row) {
            $csvContent .= implode(',', array_map(function($value) {
                return '"' . str_replace('"', '""', $value ?? '') . '"';
            }, array_values($row))) . "\n";
        }

        // Return CSV file download
        return response($csvContent, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="daily_attendance_' . $date . '.csv"',
        ]);
    }
}
