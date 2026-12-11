<?php

namespace App\Models\KPI;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KpiPeriod extends Model
{
    protected $fillable = ['name', 'type', 'start_date', 'end_date', 'status'];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    public function scores(): HasMany
    {
        return $this->hasMany(EmployeeKpiScore::class, 'period_id');
    }

    public function targets(): HasMany
    {
        return $this->hasMany(KpiTarget::class, 'period_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(\App\Models\KPI\PerformanceReview::class, 'period_id');
    }

    public function scopeOpen($query)
    {
        return $query->where('status', 'open');
    }

    public function scopeCurrent($query)
    {
        return $query->where('start_date', '<=', now()->toDateString())
            ->where('end_date', '>=', now()->toDateString());
    }
}
