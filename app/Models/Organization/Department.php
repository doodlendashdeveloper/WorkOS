<?php

namespace App\Models\Organization;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Department extends Model
{
    protected $fillable = ['name', 'code', 'description', 'head_id', 'status'];

    protected function casts(): array
    {
        return ['status' => 'string'];
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function head(): BelongsTo
    {
        return $this->belongsTo(EmployeeProfile::class, 'head_id');
    }

    public function employees(): HasMany
    {
        return $this->hasMany(EmployeeProfile::class);
    }

    public function teams(): HasMany
    {
        return $this->hasMany(Team::class);
    }

    public function designations(): HasMany
    {
        return $this->hasMany(Designation::class);
    }

    public function holidays(): HasMany
    {
        return $this->hasMany(Holiday::class);
    }

    public function projects(): HasMany
    {
        return $this->hasMany(\App\Models\Projects\Project::class);
    }
}
