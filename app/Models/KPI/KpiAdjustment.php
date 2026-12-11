<?php

namespace App\Models\KPI;

use App\Models\Organization\EmployeeProfile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KpiAdjustment extends Model
{
    public $timestamps = false;

    protected $fillable = ['employee_kpi_score_id', 'indicator_id', 'adjusted_by', 'reason', 'old_value', 'new_value', 'created_at'];

    protected function casts(): array
    {
        return [
            'old_value' => 'decimal:2',
            'new_value' => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }

    public function score(): BelongsTo
    {
        return $this->belongsTo(EmployeeKpiScore::class, 'employee_kpi_score_id');
    }

    public function indicator(): BelongsTo
    {
        return $this->belongsTo(KpiIndicator::class, 'indicator_id');
    }

    public function adjustedBy(): BelongsTo
    {
        return $this->belongsTo(EmployeeProfile::class, 'adjusted_by');
    }
}
