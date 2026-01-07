<?php

namespace Database\Seeders;

use App\Models\TimeLog;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Carbon\Carbon;

class TimeLogSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $employees = User::where('role', 'employee')->where('is_approved', true)->get();

        // Create time logs for the last 30 days
        $endDate = Carbon::now()->setTimezone('Asia/Karachi');
        $startDate = $endDate->copy()->subDays(30);

        foreach ($employees as $employee) {
            $currentDate = $startDate->copy();

            while ($currentDate <= $endDate) {
                // Skip weekends for some employees to create variety
                if ($currentDate->isWeekend() && rand(0, 1) === 0) {
                    $currentDate->addDay();
                    continue;
                }

                $this->createTimeLogsForDay($employee, $currentDate->copy());
                $currentDate->addDay();
            }
        }
    }

    private function createTimeLogsForDay($employee, $date)
    {
        $scenarios = [
            'single_session_no_break',
            'single_session_with_break',
            'multiple_sessions',
            'late_start',
            'early_leave',
            'overtime',
            'active_session'
        ];

        $scenario = $scenarios[array_rand($scenarios)];

        switch ($scenario) {
            case 'single_session_no_break':
                $this->createSingleSessionNoBreak($employee, $date);
                break;
            case 'single_session_with_break':
                $this->createSingleSessionWithBreak($employee, $date);
                break;
            case 'multiple_sessions':
                $this->createMultipleSessions($employee, $date);
                break;
            case 'late_start':
                $this->createLateStartSession($employee, $date);
                break;
            case 'early_leave':
                $this->createEarlyLeaveSession($employee, $date);
                break;
            case 'overtime':
                $this->createOvertimeSession($employee, $date);
                break;
            case 'active_session':
                $this->createActiveSession($employee, $date);
                break;
        }
    }

    private function createSingleSessionNoBreak($employee, $date)
    {
        $clockIn = $date->copy()->setHour(rand(8, 10))->setMinute(rand(0, 59));
        $clockOut = $clockIn->copy()->addHours(rand(7, 9))->addMinutes(rand(0, 59));

        TimeLog::create([
            'user_id' => $employee->id,
            'date' => $date->toDateString(),
            'clock_in_time' => $clockIn,
            'clock_out_time' => $clockOut,
            'state' => 'CLOCKED_OUT',
            'total_work_seconds' => $clockIn->diffInSeconds($clockOut),
            'total_break_seconds' => 0,
            'notes' => 'Regular workday',
        ]);
    }

    private function createSingleSessionWithBreak($employee, $date)
    {
        $clockIn = $date->copy()->setHour(rand(8, 10))->setMinute(rand(0, 59));
        $breakStart = $clockIn->copy()->addHours(rand(2, 4))->addMinutes(rand(0, 59));
        $breakEnd = $breakStart->copy()->addMinutes(rand(30, 90));
        $clockOut = $breakEnd->copy()->addHours(rand(3, 5))->addMinutes(rand(0, 59));

        $workTime = $clockIn->diffInSeconds($clockOut) - $breakStart->diffInSeconds($breakEnd);

        $timeLog = TimeLog::create([
            'user_id' => $employee->id,
            'date' => $date->toDateString(),
            'clock_in_time' => $clockIn,
            'clock_out_time' => $clockOut,
            'state' => 'CLOCKED_OUT',
            'total_work_seconds' => $workTime,
            'total_break_seconds' => $breakStart->diffInSeconds($breakEnd),
            'notes' => 'Workday with lunch break',
        ]);

        // Create break log
        \App\Models\BreakLog::create([
            'user_id' => $employee->id,
            'time_log_id' => $timeLog->id,
            'break_start_time' => $breakStart,
            'break_end_time' => $breakEnd,
            'break_type' => 'LUNCH',
            'duration_seconds' => $breakStart->diffInSeconds($breakEnd),
            'notes' => 'Lunch break',
        ]);
    }

    private function createMultipleSessions($employee, $date)
    {
        // Morning session
        $morningIn = $date->copy()->setHour(rand(8, 10))->setMinute(rand(0, 59));
        $morningOut = $morningIn->copy()->addHours(rand(3, 5))->addMinutes(rand(0, 59));

        TimeLog::create([
            'user_id' => $employee->id,
            'date' => $date->toDateString(),
            'clock_in_time' => $morningIn,
            'clock_out_time' => $morningOut,
            'state' => 'CLOCKED_OUT',
            'total_work_seconds' => $morningIn->diffInSeconds($morningOut),
            'total_break_seconds' => 0,
            'notes' => 'Morning session',
        ]);

        // Afternoon session
        $afternoonIn = $date->copy()->setHour(rand(13, 15))->setMinute(rand(0, 59));
        $afternoonOut = $afternoonIn->copy()->addHours(rand(3, 5))->addMinutes(rand(0, 59));

        TimeLog::create([
            'user_id' => $employee->id,
            'date' => $date->toDateString(),
            'clock_in_time' => $afternoonIn,
            'clock_out_time' => $afternoonOut,
            'state' => 'CLOCKED_OUT',
            'total_work_seconds' => $afternoonIn->diffInSeconds($afternoonOut),
            'total_break_seconds' => 0,
            'notes' => 'Afternoon session',
        ]);
    }

    private function createLateStartSession($employee, $date)
    {
        $clockIn = $date->copy()->setHour(rand(10, 12))->setMinute(rand(0, 59));
        $clockOut = $clockIn->copy()->addHours(rand(6, 8))->addMinutes(rand(0, 59));

        TimeLog::create([
            'user_id' => $employee->id,
            'date' => $date->toDateString(),
            'clock_in_time' => $clockIn,
            'clock_out_time' => $clockOut,
            'state' => 'CLOCKED_OUT',
            'total_work_seconds' => $clockIn->diffInSeconds($clockOut),
            'total_break_seconds' => 0,
            'notes' => 'Late start',
        ]);
    }

    private function createEarlyLeaveSession($employee, $date)
    {
        $clockIn = $date->copy()->setHour(rand(8, 10))->setMinute(rand(0, 59));
        $clockOut = $clockIn->copy()->addHours(rand(4, 6))->addMinutes(rand(0, 59));

        TimeLog::create([
            'user_id' => $employee->id,
            'date' => $date->toDateString(),
            'clock_in_time' => $clockIn,
            'clock_out_time' => $clockOut,
            'state' => 'CLOCKED_OUT',
            'total_work_seconds' => $clockIn->diffInSeconds($clockOut),
            'total_break_seconds' => 0,
            'notes' => 'Early leave',
        ]);
    }

    private function createOvertimeSession($employee, $date)
    {
        $clockIn = $date->copy()->setHour(rand(8, 10))->setMinute(rand(0, 59));
        $clockOut = $clockIn->copy()->addHours(rand(10, 12))->addMinutes(rand(0, 59));

        TimeLog::create([
            'user_id' => $employee->id,
            'date' => $date->toDateString(),
            'clock_in_time' => $clockIn,
            'clock_out_time' => $clockOut,
            'state' => 'CLOCKED_OUT',
            'total_work_seconds' => $clockIn->diffInSeconds($clockOut),
            'total_break_seconds' => 0,
            'notes' => 'Overtime work',
        ]);
    }

    private function createActiveSession($employee, $date)
    {
        // Only create active sessions for today
        if ($date->toDateString() !== Carbon::now()->setTimezone('Asia/Karachi')->toDateString()) {
            return;
        }

        $clockIn = Carbon::now()->setTimezone('Asia/Karachi')->subHours(rand(2, 6))->subMinutes(rand(0, 59));

        TimeLog::create([
            'user_id' => $employee->id,
            'date' => $date->toDateString(),
            'clock_in_time' => $clockIn,
            'clock_out_time' => null,
            'state' => rand(0, 1) ? 'WORKING' : 'ON_BREAK',
            'total_work_seconds' => 0, // Will be calculated when clocked out
            'total_break_seconds' => 0,
            'notes' => 'Currently active session',
        ]);
    }
}