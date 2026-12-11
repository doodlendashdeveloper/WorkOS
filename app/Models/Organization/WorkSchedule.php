<?php

namespace App\Models\Organization;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkSchedule extends Model
{
    protected $fillable = ['name', 'description', 'weekly_hours', 'working_days', 'work_start', 'work_end', 'is_default'];

    protected function casts(): array
    {
        return [
            'weekly_hours' => 'decimal:1',
            'working_days' => 'array',
            'is_default' => 'boolean',
        ];
    }

    public function employees(): HasMany
    {
        return $this->hasMany(EmployeeProfile::class);
    }
}
