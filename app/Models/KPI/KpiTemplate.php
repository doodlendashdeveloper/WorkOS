<?php

namespace App\Models\KPI;

use App\Models\Organization\Department;
use App\Models\Organization\Designation;
use App\Models\Organization\EmployeeProfile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KpiTemplate extends Model
{
    protected $fillable = [
        'name', 'kpi_category_id', 'department_id', 'designation_id', 'description',
        'reporting_frequency', 'effective_from', 'effective_to', 'status',
        'reviewer_id', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'effective_from' => 'date',
            'effective_to' => 'date',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(KpiCategory::class, 'kpi_category_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function designation(): BelongsTo
    {
        return $this->belongsTo(Designation::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(EmployeeProfile::class, 'reviewer_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(EmployeeProfile::class, 'created_by');
    }

    public function indicators(): HasMany
    {
        return $this->hasMany(KpiIndicator::class, 'template_id')->orderBy('position');
    }

    public function scores(): HasMany
    {
        return $this->hasMany(EmployeeKpiScore::class, 'template_id');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}
