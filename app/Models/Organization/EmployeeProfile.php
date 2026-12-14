<?php

namespace App\Models\Organization;

use App\Models\User;
use Illuminate\Database\Eloquent\Casts\Attribute;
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

    /** Convenience accessor: the employee's display name comes from the user account. */
    protected function name(): Attribute
    {
        return Attribute::get(fn () => $this->user?->name);
    }

    protected function initials(): Attribute
    {
        return Attribute::get(function () {
            $name = $this->user?->name ?? $this->employee_code ?? '?';
            $parts = preg_split('/\s+/', trim($name)) ?: [];

            return strtoupper(substr(implode('', array_map(fn ($p) => $p[0] ?? '', array_slice($parts, 0, 2))), 0, 2));
        });
    }

    /** Deterministic avatar color so every employee keeps a stable identity color. */
    protected function color(): Attribute
    {
        $palette = ['#6366F1', '#0EA5E9', '#10B981', '#F59E0B', '#EF4444', '#8B5CF6', '#EC4899', '#14B8A6'];

        return Attribute::get(fn () => $palette[$this->id % count($palette)]);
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

    public function projects()
    {
        return $this->belongsToMany(\App\Models\Projects\Project::class, 'project_members', 'employee_id', 'project_id')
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
