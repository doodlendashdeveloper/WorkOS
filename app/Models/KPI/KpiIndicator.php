<?php

namespace App\Models\KPI;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KpiIndicator extends Model
{
    protected $fillable = [
        'template_id', 'name', 'description', 'weight',
        'measurement_method', 'target_value', 'unit', 'position',
    ];

    protected function casts(): array
    {
        return [
            'weight' => 'decimal:2',
            'target_value' => 'decimal:2',
        ];
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(KpiTemplate::class, 'template_id');
    }

    public function targets(): HasMany
    {
        return $this->hasMany(KpiTarget::class, 'indicator_id');
    }

    public function adjustments(): HasMany
    {
        return $this->hasMany(KpiAdjustment::class, 'indicator_id');
    }
}
