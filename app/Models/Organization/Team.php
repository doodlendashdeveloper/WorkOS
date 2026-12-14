<?php

namespace App\Models\Organization;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Team extends Model
{
    protected $fillable = ['name', 'code', 'department_id', 'lead_id', 'description', 'status'];

    protected function casts(): array
    {
        return ['status' => 'string'];
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(EmployeeProfile::class, 'lead_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(TeamMember::class);
    }

    public function employees()
    {
        return $this->belongsToMany(EmployeeProfile::class, 'team_members', 'team_id', 'employee_id')
            ->withPivot(['role', 'joined_at'])
            ->withTimestamps();
    }

    public function projects()
    {
        return $this->belongsToMany(\App\Models\Projects\Project::class, 'project_teams')
            ->withTimestamps();
    }
}
