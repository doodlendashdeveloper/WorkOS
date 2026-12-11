<?php

namespace App\Models\KPI;

use App\Models\Organization\EmployeeProfile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EmployeeKpiScore extends Model
{
    protected $fillable = [
        'employee_id', 'template_id', 'period_id', 'score', 'max_score', 'status',
        'snapshot', 'calculated_at', 'submitted_at', 'approved_by', 'approved_at', 'published_at',
    ];

    protected function casts(): array
    {
        return [
            'score' => 'decimal:2',
            'max_score' => 'decimal:2',
            'snapshot' => 'array',
            'calculated_at' => 'datetime',
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(EmployeeProfile::class, 'employee_id');
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(KpiTemplate::class, 'template_id');
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(KpiPeriod::class, 'period_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(EmployeeProfile::class, 'approved_by');
    }

    public function adjustments(): HasMany
    {
        return $this->hasMany(KpiAdjustment::class, 'employee_kpi_score_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(PerformanceReview::class, 'kpi_score_id');
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'published');
    }

    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    /**
     * Finalized scores are immutable: block updates once approved/published.
     */
    protected static function booted(): void
    {
        static::updating(function (EmployeeKpiScore $score) {
            if (in_array($score->status, ['approved', 'published'], true)
                && $score->isDirty(['score', 'snapshot'])) {
                throw new \RuntimeException('Finalized KPI scores cannot be modified.');
            }
        });
    }
}
