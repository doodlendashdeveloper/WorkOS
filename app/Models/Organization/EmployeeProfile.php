<?php

namespace App\Models\Organization;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EmployeeProfile extends Model
{
    protected $fillable = [
        'user_id', 'employee_code', 'phone', 'profile_image',
        'department_id', 'designation_id', 'team_id', 'reporting_manager_id',
        'work_schedule_id', 'joining_date', 'employment_status',
        'skills', 'emergency_contact',
    ];

    protected function casts(): array
    {
        return [
            'joining_date' => 'date',
            'skills' => 'array',
            'emergency_contact' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function designation(): BelongsTo
    {
        return $this->belongsTo(Designation::class);
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function reportingManager(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reporting_manager_id');
    }

    public function subordinates(): HasMany
    {
        return $this->hasMany(self::class, 'reporting_manager_id');
    }

    public function workSchedule(): BelongsTo
    {
        return $this->belongsTo(WorkSchedule::class);
    }

    public function teamMemberships(): HasMany
    {
        return $this->hasMany(TeamMember::class, 'employee_id');
    }

    public function teams()
    {
        return $this->belongsToMany(Team::class, 'team_members', 'employee_id', 'team_id')
            ->withPivot(['role', 'joined_at'])
            ->withTimestamps();
    }

    public function leaves(): HasMany
    {
        return $this->hasMany(Leave::class, 'employee_id');
    }

    public function attendanceSessions(): HasMany
    {
        return $this->hasMany(\App\Models\Attendance\AttendanceSession::class, 'employee_id');
    }

    public function scopeActive($query)
    {
        return $query->where('employment_status', 'active');
    }
}
