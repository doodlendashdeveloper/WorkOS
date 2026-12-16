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

    protected $fillable = ['parent_id', 'name', 'path', 'owner_id', 'visibility', 'is_secure'];

    protected $hidden = ['vault_signature'];

    protected function casts(): array
    {
        return ['is_secure' => 'boolean', 'secured_at' => 'datetime'];
    }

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

    public function permissions(): HasMany
    {
        return $this->hasMany(FolderPermission::class);
    }

    public function securityLogs(): HasMany
    {
        return $this->hasMany(FileSecurityLog::class);
    }

    public function requiresVaultFor(\App\Models\User $user): ?self
    {
        return app(\App\Services\FileSecurity\FolderSecurityService::class)->requiresVault($this, $user);
    }

    public function canManageFor(\App\Models\User $user): bool
    {
        return app(\App\Services\FileSecurity\FolderSecurityService::class)->canManage($this, $user);
    }
}
