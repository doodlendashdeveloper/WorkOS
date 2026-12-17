<?php

namespace App\Models\KPI;

use App\Models\Organization\EmployeeProfile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PerformanceReviewCycle extends Model
{
    protected $fillable = [
        'name', 'description', 'type', 'start_date', 'end_date',
        'submission_deadline', 'kpi_period_id', 'criteria',
        'self_assessment_enabled', 'status', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'submission_deadline' => 'date',
            'criteria' => 'array',
            'self_assessment_enabled' => 'boolean',
        ];
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(PerformanceReview::class, 'cycle_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(EmployeeProfile::class, 'created_by');
    }

    public function kpiPeriod(): BelongsTo
    {
        return $this->belongsTo(KpiPeriod::class, 'kpi_period_id');
    }
}
