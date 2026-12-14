<?php

namespace App\Models\Tasks;

use App\Models\Kanban\BoardColumn;
use App\Models\Organization\EmployeeProfile;
use App\Models\Projects\Product;
use App\Models\Projects\Project;
use App\Models\Projects\Milestone;
use App\Models\TimeTracking\TaskTimeEntry;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Task extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'reference', 'title', 'description', 'product_id', 'project_id', 'milestone_id', 'type',
        'priority', 'status_id', 'board_column_id', 'board_position', 'creator_id', 'reviewer_id',
        'start_date', 'due_date', 'completed_at', 'estimated_hours', 'story_points',
        'completion_criteria', 'progress',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'due_date' => 'date',
            'completed_at' => 'datetime',
            'estimated_hours' => 'decimal:2',
            'progress' => 'decimal:2',
        ];
    }

    /** UI alias for the task reference (e.g. WOS-101). */
    protected function code(): Attribute
    {
        return Attribute::get(fn () => $this->reference);
    }

    /** Total hours logged across all time entries (uses eager-loaded relation when present). */
    protected function loggedHours(): Attribute
    {
        return Attribute::get(fn () => round($this->timeEntries->sum('duration_seconds') / 3600, 1));
    }

    /** Primary assignee (first assignment by pivot order). */
    protected function assignee(): Attribute
    {
        return Attribute::get(fn () => $this->assignees
            ->sortBy(fn ($e) => $e->pivot?->created_at ?? $e->pivot?->id ?? 0)
            ->first());
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function milestone(): BelongsTo
    {
        return $this->belongsTo(Milestone::class);
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(TaskStatus::class, 'status_id');
    }

    public function boardColumn(): BelongsTo
    {
        return $this->belongsTo(BoardColumn::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(EmployeeProfile::class, 'creator_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(EmployeeProfile::class, 'reviewer_id');
    }

    public function assignees(): BelongsToMany
    {
        return $this->belongsToMany(EmployeeProfile::class, 'task_assignments', 'task_id', 'employee_id')
            ->withPivot(['assigned_by', 'role'])
            ->withTimestamps();
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(TaskAssignment::class);
    }

    public function subtasks(): HasMany
    {
        return $this->hasMany(TaskSubtask::class)->orderBy('position');
    }

    public function dependencies(): HasMany
    {
        return $this->hasMany(TaskDependency::class);
    }

    public function dependents(): HasMany
    {
        return $this->hasMany(TaskDependency::class, 'depends_on_task_id');
    }

    public function blockedBy(): BelongsToMany
    {
        return $this->belongsToMany(Task::class, 'task_dependencies', 'task_id', 'depends_on_task_id')
            ->withPivot('type')
            ->withTimestamps();
    }

    public function labels(): BelongsToMany
    {
        return $this->belongsToMany(TaskLabel::class, 'task_label')->withTimestamps();
    }

    public function comments(): HasMany
    {
        return $this->hasMany(TaskComment::class)->orderBy('created_at');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(TaskAttachment::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(TaskReview::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(TaskActivity::class)->latest('created_at');
    }

    public function timeEntries(): HasMany
    {
        return $this->hasMany(TaskTimeEntry::class);
    }

    public function calendarEvents(): HasMany
    {
        return $this->hasMany(\App\Models\Calendar\CalendarEvent::class);
    }

    public function scopeOverdue($query)
    {
        return $query->whereNotNull('due_date')
            ->where('due_date', '<', now()->toDateString())
            ->whereDoesntHave('status', fn ($q) => $q->where('is_closed', true));
    }

    public function scopeAssignedTo($query, int $employeeId)
    {
        return $query->whereHas('assignees', fn ($q) => $q->where('employee_profiles.id', $employeeId));
    }

    public function scopeOpen($query)
    {
        return $query->whereHas('status', fn ($q) => $q->where('is_closed', false));
    }
}
