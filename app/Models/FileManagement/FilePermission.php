<?php

namespace App\Models\FileManagement;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FilePermission extends Model
{
    protected $fillable = [
        'file_id', 'grantee_type', 'grantee_id',
        'can_view', 'can_download', 'can_upload', 'can_edit',
        'can_delete', 'can_share', 'can_manage',
    ];

    protected function casts(): array
    {
        return [
            'can_view' => 'boolean',
            'can_download' => 'boolean',
            'can_upload' => 'boolean',
            'can_edit' => 'boolean',
            'can_delete' => 'boolean',
            'can_share' => 'boolean',
            'can_manage' => 'boolean',
        ];
    }

    public function file(): BelongsTo
    {
        return $this->belongsTo(File::class);
    }

    /**
     * Polymorphic-lite grantee: grantee_type is one of user | team | department.
     * Resolved manually because the type column stores aliases, not class names.
     */
    public function granteeModel(): ?Model
    {
        return match ($this->grantee_type) {
            'user' => \App\Models\User::find($this->grantee_id),
            'team' => \App\Models\Organization\Team::find($this->grantee_id),
            'department' => \App\Models\Organization\Department::find($this->grantee_id),
            default => null,
        };
    }
}
