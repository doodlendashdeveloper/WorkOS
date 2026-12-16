<?php

namespace App\Models\FileManagement;

use App\Models\Organization\EmployeeProfile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class File extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'folder_id', 'project_id', 'name', 'disk', 'path', 'mime_type', 'size_bytes',
        'uploaded_by', 'visibility', 'current_version', 'description',
        'is_encrypted', 'encryption_algorithm', 'encryption_key_id', 'encrypted_by', 'encrypted_at',
    ];

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'current_version' => 'integer',
            'is_encrypted' => 'boolean',
            'encrypted_at' => 'datetime',
        ];
    }

    public function folder(): BelongsTo
    {
        return $this->belongsTo(Folder::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Projects\Project::class);
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(EmployeeProfile::class, 'uploaded_by');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(FileVersion::class)->orderByDesc('version_number');
    }

    public function currentVersionRecord()
    {
        return $this->hasOne(FileVersion::class)->where('version_number', $this->current_version);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(FileTag::class, 'file_tag')->withTimestamps();
    }

    public function permissions(): HasMany
    {
        return $this->hasMany(FilePermission::class);
    }

    public function shares(): HasMany
    {
        return $this->hasMany(FileShare::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(FileActivity::class)->latest('created_at');
    }
}
