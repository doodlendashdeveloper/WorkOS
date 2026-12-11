<?php

namespace App\Models\Projects;

use App\Models\Organization\EmployeeProfile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = ['name', 'code', 'description', 'owner_id', 'status', 'documentation', 'repository_url'];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(EmployeeProfile::class, 'owner_id');
    }

    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    public function releases(): HasMany
    {
        return $this->hasMany(Release::class);
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}
