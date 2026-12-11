<?php

namespace App\Models\KPI;

use App\Models\Organization\EmployeeProfile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PerformanceComment extends Model
{
    protected $fillable = ['review_id', 'author_id', 'body'];

    public function review(): BelongsTo
    {
        return $this->belongsTo(PerformanceReview::class, 'review_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(EmployeeProfile::class, 'author_id');
    }
}
