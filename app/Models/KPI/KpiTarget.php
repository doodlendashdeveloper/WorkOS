<?php

namespace App\Models\KPI;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KpiTarget extends Model
{
    protected $fillable = ['indicator_id', 'period_id', 'target_value', 'unit'];

    protected function casts(): array
    {
        return ['target_value' => 'decimal:2'];
    }

    public function indicator(): BelongsTo
    {
        return $this->belongsTo(KpiIndicator::class, 'indicator_id');
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(KpiPeriod::class, 'period_id');
    }
}
