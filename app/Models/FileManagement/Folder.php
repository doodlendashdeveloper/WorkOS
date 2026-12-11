<?php

namespace App\Models\FileManagement;

use App\Models\Organization\EmployeeProfile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Folder extends Model
{
    use SoftDeletes;

    protected $fillable = ['parent_id', 'name', 'path', 'owner_id', 'visibility'];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function files(): HasMany
    {
        return $this->hasMany(File::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(EmployeeProfile::class, 'owner_id');
    }

    public function scopeVisibleTo($query, string $visibility)
    {
        return $query->where('visibility', $visibility);
    }
}
