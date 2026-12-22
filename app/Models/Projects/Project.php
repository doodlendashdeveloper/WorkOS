<?php

namespace App\Models\Projects;

use App\Models\Kanban\Board;
use App\Models\Organization\Department;
use App\Models\Organization\EmployeeProfile;
use App\Models\Organization\Team;
use App\Models\Tasks\Task;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    protected $fillable = [
        'product_id', 'name', 'code', 'description', 'manager_id', 'department_id',
        'start_date', 'target_date', 'priority', 'status', 'progress', 'budget', 'repository_url',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'target_date' => 'date',
            'progress' => 'decimal:2',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(EmployeeProfile::class, 'manager_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function members(): HasMany
    {
        return $this->hasMany(ProjectMember::class);
    }

    public function employees(): BelongsToMany
    {
        return $this->belongsToMany(EmployeeProfile::class, 'project_members', 'project_id', 'employee_id')
            ->withPivot(['role', 'joined_at'])
            ->withTimestamps();
    }

    public function teams(): BelongsToMany
    {
        return $this->belongsToMany(Team::class, 'project_teams')->withTimestamps();
    }

    public function milestones(): HasMany
    {
        return $this->hasMany(Milestone::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    /**
     * Visibility scope: privileged roles see everything; plain employees only
     * see projects they manage, are a member of, or have assigned tasks in.
     */
    public function scopeVisibleTo($query, \App\Models\User $user)
    {
        if ($user->hasAnyRole(['Super Admin', 'Management', 'HR', 'Department Head', 'Project Manager', 'Team Lead'])) {
            return $query;
        }

        $profileId = $user->employeeProfile?->id;
        if (! $profileId) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(fn ($w) => $w
            ->where('manager_id', $profileId)
            ->orWhereHas('employees', fn ($e) => $e->where('employee_profiles.id', $profileId))
            ->orWhereHas('tasks.assignees', fn ($a) => $a->where('employee_profiles.id', $profileId)));
    }

    public function boards(): HasMany
    {
        return $this->hasMany(Board::class);
    }

    public function releases(): HasMany
    {
        return $this->hasMany(Release::class);
    }

    public function files(): HasMany
    {
        return $this->hasMany(\App\Models\FileManagement\File::class);
    }

    public function calendarEvents(): HasMany
    {
        return $this->hasMany(\App\Models\Calendar\CalendarEvent::class);
    }

    public function notes(): HasMany
    {
        return $this->hasMany(\App\Models\Notes\Note::class);
    }

    /** Canonical statuses for the global Projects Kanban board. */
    public const BOARD_STATUSES = [
        'Planning',
        'Not Started',
        'In Progress',
        'On Hold',
        'Under Review',
        'Completed',
        'Cancelled',
    ];

    /** Map legacy/free-form status values onto the canonical board columns. */
    public static function normalizeBoardStatus(?string $status): string
    {
        return match (strtolower(trim((string) $status))) {
            'planning' => 'Planning',
            'not started', 'not_started', 'backlog', 'new' => 'Not Started',
            'in progress', 'active', 'at risk', 'on track', 'in-progress' => 'In Progress',
            'on hold', 'hold', 'blocked' => 'On Hold',
            'under review', 'review', 'in review' => 'Under Review',
            'completed', 'complete', 'done', 'closed' => 'Completed',
            'cancelled', 'canceled', 'archived' => 'Cancelled',
            default => 'Planning',
        };
    }

    /** The board column this project currently belongs to. */
    public function boardStatus(): string
    {
        return self::normalizeBoardStatus($this->status);
    }

    /** Visual columns of the Projects Kanban (CRMS-style 4-column layout). */
    public const BOARD_COLUMNS = ['New', 'Inprogress', 'On-hold', 'Completed'];

    /** DB status written when a card is dropped into a visual column. */
    public const COLUMN_TARGET_STATUS = [
        'New' => 'Planning',
        'Inprogress' => 'In Progress',
        'On-hold' => 'On Hold',
        'Completed' => 'Completed',
    ];

    /** Which visual kanban column this project renders in. */
    public function boardColumn(): string
    {
        return match ($this->boardStatus()) {
            'Planning', 'Not Started' => 'New',
            'In Progress', 'Under Review' => 'Inprogress',
            'On Hold' => 'On-hold',
            default => 'Completed',
        };
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeOverdue($query)
    {
        return $query->whereNotNull('target_date')->where('target_date', '<', now()->toDateString());
    }
}
