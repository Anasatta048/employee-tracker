<?php

namespace Database\Seeders;

use App\Models\BreakLog;
use App\Models\TimeLog;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Carbon\Carbon;

class BreakLogSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $timeLogs = TimeLog::where('state', 'CLOCKED_OUT')->get();

        foreach ($timeLogs as $timeLog) {
            // Randomly add breaks to some time logs
            if (rand(0, 2) === 0) { // 33% chance of having breaks
                $this->createBreaksForTimeLog($timeLog);
            }
        }

        // Create some active breaks for current sessions
        $activeTimeLogs = TimeLog::whereIn('state', ['ON_BREAK'])->get();

        foreach ($activeTimeLogs as $timeLog) {
            if (!BreakLog::where('time_log_id', $timeLog->id)->whereNull('break_end_time')->exists()) {
                BreakLog::create([
                    'user_id' => $timeLog->user_id,
                    'time_log_id' => $timeLog->id,
                    'break_start_time' => Carbon::now()->setTimezone('Asia/Karachi')->subMinutes(rand(5, 60)),
                    'break_end_time' => null,
                    'break_type' => $this->getRandomBreakType(),
                    'duration_seconds' => 0,
                    'notes' => 'Active break',
                ]);
            }
        }
    }

    private function createBreaksForTimeLog($timeLog)
    {
        $clockIn = Carbon::parse($timeLog->clock_in_time);
        $clockOut = Carbon::parse($timeLog->clock_out_time);
        $workDuration = $clockIn->diffInMinutes($clockOut);

        // Create 1-3 breaks depending on work duration
        $numBreaks = $workDuration > 480 ? rand(1, 3) : rand(1, 2); // More breaks for longer days

        $breakStart = $clockIn->copy()->addMinutes(rand(60, 120)); // First break 1-2 hours after start

        for ($i = 0; $i < $numBreaks; $i++) {
            if ($breakStart >= $clockOut) break;

            $breakDuration = rand(15, 90); // 15-90 minutes
            $breakEnd = $breakStart->copy()->addMinutes($breakDuration);

            // Ensure break doesn't go past clock out
            if ($breakEnd > $clockOut) {
                $breakEnd = $clockOut->copy();
                $breakDuration = $breakStart->diffInMinutes($breakEnd);
            }

            BreakLog::create([
                'user_id' => $timeLog->user_id,
                'time_log_id' => $timeLog->id,
                'break_start_time' => $breakStart,
                'break_end_time' => $breakEnd,
                'break_type' => $this->getRandomBreakType(),
                'duration_seconds' => $breakDuration * 60,
                'notes' => $this->getBreakNote($breakStart->diffInMinutes($clockIn)),
            ]);

            // Next break starts 2-4 hours later
            $breakStart = $breakEnd->copy()->addMinutes(rand(120, 240));
        }
    }

    private function getRandomBreakType()
    {
        $types = ['LUNCH', 'COFFEE', 'RESTROOM', 'OTHER'];
        return $types[array_rand($types)];
    }

    private function getBreakNote($minutesSinceStart)
    {
        if ($minutesSinceStart < 120) {
            return 'Morning break';
        } elseif ($minutesSinceStart < 300) {
            return 'Lunch break';
        } elseif ($minutesSinceStart < 480) {
            return 'Afternoon break';
        } else {
            return 'Evening break';
        }
    }
}