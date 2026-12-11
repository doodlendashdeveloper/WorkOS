<?php

namespace App\Models\Reports;

use App\Models\Organization\EmployeeProfile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyReport extends Model
{
    protected $fillable = [
        'employee_id', 'report_date', 'tasks_assigned', 'tasks_completed',
        'tasks_pending', 'blocked_tasks', 'tracked_minutes', 'summary', 'status', 'generated_at',
    ];

    protected function casts(): array
    {
        return [
            'report_date' => 'date',
            'generated_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(EmployeeProfile::class, 'employee_id');
    }

    public function scopeForDate($query, string $date)
    {
        return $query->where('report_date', $date);
    }
}
