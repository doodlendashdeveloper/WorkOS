<?php

namespace App\Models\FileManagement;

use App\Models\Organization\EmployeeProfile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FileActivity extends Model
{
    public $timestamps = false;

    protected $fillable = ['file_id', 'actor_id', 'action', 'metadata', 'created_at'];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function file(): BelongsTo
    {
        return $this->belongsTo(File::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(EmployeeProfile::class, 'actor_id');
    }
}
