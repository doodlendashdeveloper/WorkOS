<?php

namespace App\Models\Attendance;

use App\Models\Organization\EmployeeProfile;
use App\Models\TimeTracking\TimeAdjustment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AttendanceSession extends Model
{
    protected $fillable = [
        'employee_id', 'work_date', 'check_in_at', 'check_out_at',
        'break_minutes', 'total_minutes', 'late_minutes',
        'early_departure_minutes', 'overtime_minutes', 'status', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'work_date' => 'date',
            'check_in_at' => 'datetime',
            'check_out_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(EmployeeProfile::class, 'employee_id');
    }

    public function breaks(): HasMany
    {
        return $this->hasMany(BreakSession::class);
    }

    public function timeAdjustments(): HasMany
    {
        return $this->hasMany(TimeAdjustment::class);
    }

    public function correctionRequests(): HasMany
    {
        return $this->hasMany(AttendanceCorrectionRequest::class);
    }

    public function scopeForDate($query, string $date)
    {
        return $query->whereDate('work_date', $date);
    }

    public function scopeOpen($query)
    {
        return $query->whereNull('check_out_at');
    }
}
