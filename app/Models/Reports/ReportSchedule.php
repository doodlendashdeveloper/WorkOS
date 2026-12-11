<?php

namespace App\Models\Reports;

use App\Models\Organization\Department;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportSchedule extends Model
{
    protected $fillable = [
        'name', 'frequency', 'saved_report_id', 'department_id',
        'recipients', 'next_run_at', 'last_run_at', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'recipients' => 'array',
            'next_run_at' => 'datetime',
            'last_run_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function savedReport(): BelongsTo
    {
        return $this->belongsTo(SavedReport::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function scopeDue($query)
    {
        return $query->where('is_active', true)->where('next_run_at', '<=', now());
    }
}
