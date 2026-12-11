<?php

namespace App\Models\TimeTracking;

use App\Models\Attendance\AttendanceSession;
use App\Models\Organization\EmployeeProfile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TimeAdjustment extends Model
{
    protected $fillable = [
        'employee_id', 'task_time_entry_id', 'attendance_session_id',
        'adjustment_minutes', 'reason', 'status', 'requested_by', 'approved_by', 'approved_at',
    ];

    protected function casts(): array
    {
        return ['approved_at' => 'datetime'];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(EmployeeProfile::class, 'employee_id');
    }

    public function timeEntry(): BelongsTo
    {
        return $this->belongsTo(TaskTimeEntry::class, 'task_time_entry_id');
    }

    public function attendanceSession(): BelongsTo
    {
        return $this->belongsTo(AttendanceSession::class);
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(EmployeeProfile::class, 'requested_by');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(EmployeeProfile::class, 'approved_by');
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }
}
