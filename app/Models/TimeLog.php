<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TimeLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'date',
        'clock_in_time',
        'clock_out_time',
        'total_work_seconds',
        'total_break_seconds',
        'state',
        'notes',
    ];

    protected $casts = [
        'clock_in_time' => 'datetime',
        'clock_out_time' => 'datetime',
        'date' => 'date',
        'total_work_seconds' => 'integer',
        'total_break_seconds' => 'integer',
    ];

    public function breaks()
    {
        return $this->hasMany(BreakLog::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Scopes for common queries
    public function scopeForUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeForDate($query, $date)
    {
        return $query->where('date', $date);
    }

    public function scopeActive($query)
    {
        return $query->whereIn('state', ['WORKING', 'ON_BREAK']);
    }

    public function scopeCompleted($query)
    {
        return $query->where('state', 'CLOCKED_OUT');
    }

    // Helper methods
    public function isActive()
    {
        return in_array($this->state, ['WORKING', 'ON_BREAK']);
    }

    public function isWorking()
    {
        return $this->state === 'WORKING';
    }

    public function isOnBreak()
    {
        return $this->state === 'ON_BREAK';
    }

    public function isCompleted()
    {
        return $this->state === 'CLOCKED_OUT';
    }

    public function getFormattedWorkTime()
    {
        $totalSeconds = (int) $this->total_work_seconds;
        $hours = floor($totalSeconds / 3600);
        $minutes = floor(($totalSeconds % 3600) / 60);
        $seconds = $totalSeconds % 60;
        
        return sprintf('%02d:%02d:%02d', $hours, $minutes, $seconds);
    }

    public function getFormattedBreakTime()
    {
        $totalSeconds = (int) $this->total_break_seconds;
        $hours = floor($totalSeconds / 3600);
        $minutes = floor(($totalSeconds % 3600) / 60);
        $seconds = $totalSeconds % 60;
        
        return sprintf('%02d:%02d:%02d', $hours, $minutes, $seconds);
    }
}
