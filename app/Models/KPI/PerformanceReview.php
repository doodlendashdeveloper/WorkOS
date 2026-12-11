<?php

namespace App\Models\KPI;

use App\Models\Organization\EmployeeProfile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PerformanceReview extends Model
{
    protected $fillable = [
        'employee_id', 'reviewer_id', 'kpi_score_id', 'period_id',
        'rating', 'strengths', 'areas_for_improvement', 'status', 'finalized_at',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'decimal:2',
            'finalized_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(EmployeeProfile::class, 'employee_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(EmployeeProfile::class, 'reviewer_id');
    }

    public function kpiScore(): BelongsTo
    {
        return $this->belongsTo(EmployeeKpiScore::class, 'kpi_score_id');
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(KpiPeriod::class, 'period_id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(PerformanceComment::class, 'review_id');
    }

    public function scopeFinalized($query)
    {
        return $query->whereNotNull('finalized_at');
    }
}
