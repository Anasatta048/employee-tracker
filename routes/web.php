<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Admin\EmployeeApprovalController;
use App\Http\Controllers\TimeTrackingController;
use App\Http\Controllers\Employee\DailyInsightController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

Route::middleware(['auth', 'approved'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/my-time', [TimeTrackingController::class, 'myTime'])->name('my-time');
    
    // Time tracking routes
    Route::post('/clock-in', [TimeTrackingController::class, 'clockIn']);
    Route::post('/clock-out', [TimeTrackingController::class, 'clockOut']);
    Route::post('/start-break', [TimeTrackingController::class, 'startBreak']);
    Route::post('/end-break', [TimeTrackingController::class, 'endBreak']);
    Route::get('/time-status', [TimeTrackingController::class, 'getCurrentStatus']);
    Route::get('/time-history', [TimeTrackingController::class, 'getUserTimeHistory']);
    Route::post('/time-report', [TimeTrackingController::class, 'getTimeReport']);
    Route::get('/date-history/{date}', [TimeTrackingController::class, 'getDateHistory']);
    Route::get('/debug-time', [TimeTrackingController::class, 'debug']);
    
    // Daily insights API
    Route::get('/employee/daily-insights', [DailyInsightController::class, 'show']);
    
    // Debug route to check data (temporary)
    Route::get('/debug-insights', function() {
        $user = request()->user();
        $timeLog = \App\Models\TimeLog::where('user_id', $user->id)
            ->orderBy('date', 'desc')
            ->first();
            
        return [
            'user_id' => $user->id,
            'user_email' => $user->email,
            'user_role' => $user->role,
            'is_approved' => $user->is_approved,
            'is_approved_method' => $user->isApproved(),
            'time_log_exists' => !!$timeLog,
            'time_log_id' => $timeLog?->id,
            'time_log_date' => $timeLog?->date,
            'clock_in' => $timeLog?->clock_in_time,
            'clock_out' => $timeLog?->clock_out_time,
            'total_work_seconds' => $timeLog?->total_work_seconds,
            'breaks_count' => $timeLog?->breaks()->count() ?? 0,
        ];
    });
});

// Admin Approval
Route::middleware(['auth', 'admin'])->prefix('admin')->group(function() {
    Route::get('/employees', [EmployeeApprovalController::class, 'index']);
    Route::post('/employees/{user}/approve', [EmployeeApprovalController::class, 'approve']);
    Route::get('/reports', [TimeTrackingController::class, 'adminReports'])->name('admin.reports');
    Route::post('/employee-report', [TimeTrackingController::class, 'getEmployeeReport']);
    Route::get('/employee-history/{userId}', [TimeTrackingController::class, 'getEmployeeHistory']);
    Route::get('/daily-sheet', [TimeTrackingController::class, 'dailySheet'])->name('admin.daily-sheet');
    Route::post('/daily-attendance', [TimeTrackingController::class, 'getDailyAttendance']);
    Route::get('/daily-attendance/export/{date}', [TimeTrackingController::class, 'exportDailyAttendance']);
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
