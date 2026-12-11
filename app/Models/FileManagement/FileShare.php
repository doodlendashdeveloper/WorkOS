<?php

namespace App\Models\FileManagement;

use App\Models\Organization\EmployeeProfile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FileShare extends Model
{
    protected $fillable = ['file_id', 'shared_by', 'shared_with_email', 'share_token', 'permission', 'expires_at'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime'];
    }

    public function file(): BelongsTo
    {
        return $this->belongsTo(File::class);
    }

    public function sharedBy(): BelongsTo
    {
        return $this->belongsTo(EmployeeProfile::class, 'shared_by');
    }

    public function scopeActive($query)
    {
        return $query->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }
}
