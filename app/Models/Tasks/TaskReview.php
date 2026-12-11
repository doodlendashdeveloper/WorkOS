<?php

namespace App\Models\Tasks;

use App\Models\Organization\EmployeeProfile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaskReview extends Model
{
    protected $fillable = ['task_id', 'reviewer_id', 'submitted_by', 'decision', 'comments', 'reviewed_at'];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(EmployeeProfile::class, 'reviewer_id');
    }

    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(EmployeeProfile::class, 'submitted_by');
    }
}
