<?php

namespace App\Models\ActivityTimeline;

use App\Models\Organization\EmployeeProfile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ActivityLog extends Model
{
    public $timestamps = false;

    protected $fillable = ['actor_id', 'event_type', 'subject_type', 'subject_id', 'description', 'metadata', 'ip_address', 'created_at'];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(EmployeeProfile::class, 'actor_id');
    }

    public function getModuleAttribute(): string
    {
        return app(\App\Services\ActivityLogService::class)->moduleOf($this->event_type);
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }
}
