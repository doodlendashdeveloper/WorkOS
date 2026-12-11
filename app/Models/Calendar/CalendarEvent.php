<?php

namespace App\Models\Calendar;

use App\Models\Organization\Department;
use App\Models\Organization\EmployeeProfile;
use App\Models\Projects\Project;
use App\Models\Tasks\Task;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CalendarEvent extends Model
{
    protected $fillable = [
        'title', 'description', 'type', 'start_at', 'end_at', 'all_day',
        'organizer_id', 'project_id', 'task_id', 'department_id',
        'location', 'meeting_link', 'visibility', 'recurrence_rule', 'status',
    ];

    protected function casts(): array
    {
        return [
            'start_at' => 'datetime',
            'end_at' => 'datetime',
            'all_day' => 'boolean',
        ];
    }

    public function organizer(): BelongsTo
    {
        return $this->belongsTo(EmployeeProfile::class, 'organizer_id');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function participants(): BelongsToMany
    {
        return $this->belongsToMany(EmployeeProfile::class, 'event_participants', 'event_id', 'employee_id')
            ->withPivot(['rsvp_status', 'responded_at'])
            ->withTimestamps();
    }

    public function participantRecords(): HasMany
    {
        return $this->hasMany(EventParticipant::class, 'event_id');
    }

    public function reminders(): HasMany
    {
        return $this->hasMany(EventReminder::class, 'event_id');
    }

    public function scopeUpcoming($query)
    {
        return $query->where('start_at', '>=', now());
    }

    public function scopeVisibleCompanyWide($query)
    {
        return $query->where('visibility', 'company');
    }
}
