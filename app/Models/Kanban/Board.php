<?php

namespace App\Models\Kanban;

use App\Models\Organization\EmployeeProfile;
use App\Models\Projects\Project;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Board extends Model
{
    protected $fillable = ['name', 'type', 'project_id', 'owner_id', 'is_default'];

    protected function casts(): array
    {
        return ['is_default' => 'boolean'];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(EmployeeProfile::class, 'owner_id');
    }

    public function columns(): HasMany
    {
        return $this->hasMany(BoardColumn::class)->orderBy('position');
    }

    public function members(): HasMany
    {
        return $this->hasMany(BoardMember::class);
    }

    public function employees()
    {
        return $this->belongsToMany(EmployeeProfile::class, 'board_members', 'board_id', 'employee_id')
            ->withPivot('role')
            ->withTimestamps();
    }

    public function scopeForProject($query, int $projectId)
    {
        return $query->where('project_id', $projectId);
    }
}
