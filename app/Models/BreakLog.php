<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BreakLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'time_log_id',
        'break_start_time',
        'break_end_time',
        'duration_seconds',
        'break_type',
        'notes',
    ];

    protected $casts = [
        'break_start_time' => 'datetime',
        'break_end_time' => 'datetime',
        'duration_seconds' => 'integer',
    ];

    public function timeLog()
    {
        return $this->belongsTo(TimeLog::class);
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

    public function scopeActive($query)
    {
        return $query->whereNull('break_end_time');
    }

    public function scopeCompleted($query)
    {
        return $query->whereNotNull('break_end_time');
    }

    public function scopeByType($query, $type)
    {
        return $query->where('break_type', $type);
    }

    // Helper methods
    public function isActive()
    {
        return is_null($this->break_end_time);
    }

    public function isCompleted()
    {
        return !is_null($this->break_end_time);
    }

    public function getFormattedDuration()
    {
        $totalSeconds = (int) $this->duration_seconds;
        $hours = floor($totalSeconds / 3600);
        $minutes = floor(($totalSeconds % 3600) / 60);
        $seconds = $totalSeconds % 60;
        
        return sprintf('%02d:%02d:%02d', $hours, $minutes, $seconds);
    }

    public function getBreakTypeLabel()
    {
        return match($this->break_type) {
            'LUNCH' => 'Lunch Break',
            'COFFEE' => 'Coffee Break',
            'RESTROOM' => 'Restroom Break',
            'OTHER' => 'Other Break',
            default => 'Unknown',
        };
    }

    public function getBreakTypeColor()
    {
        return match($this->break_type) {
            'LUNCH' => 'green',
            'COFFEE' => 'yellow',
            'RESTROOM' => 'blue',
            'OTHER' => 'gray',
            default => 'gray',
        };
    }
}
