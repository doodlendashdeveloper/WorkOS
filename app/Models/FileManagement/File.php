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

    private const PREVIEWABLE_MIME_TYPES = [
        'application/pdf',
        'image/avif',
        'image/bmp',
        'image/gif',
        'image/jpeg',
        'image/png',
        'image/webp',
        'text/plain',
    ];

    private const OFFICE_ONLINE_MIME_TYPES_BY_EXTENSION = [
        'doc' => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'ppt' => 'application/vnd.ms-powerpoint',
        'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'xls' => 'application/vnd.ms-excel',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    ];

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

    public function supportsPreview(): bool
    {
        return in_array(strtolower((string) $this->mime_type), self::PREVIEWABLE_MIME_TYPES, true);
    }

    public function supportsOfficeOnlinePreview(): bool
    {
        return $this->visibility === 'public'
            && ! $this->is_encrypted
            && $this->path
            && ! str_starts_with($this->path, 'virtual/')
            && $this->officeOnlinePreviewMimeType() !== null;
    }

    public function officeOnlinePreviewMimeType(): ?string
    {
        $extension = strtolower(pathinfo($this->name, PATHINFO_EXTENSION));

        return self::OFFICE_ONLINE_MIME_TYPES_BY_EXTENSION[$extension] ?? null;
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
