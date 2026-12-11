<?php

namespace App\Models\Projects;

use App\Models\Organization\EmployeeProfile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Release extends Model
{
    protected $fillable = ['product_id', 'project_id', 'version', 'name', 'release_date', 'status', 'notes', 'released_by'];

    protected function casts(): array
    {
        return ['release_date' => 'date'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function releasedBy(): BelongsTo
    {
        return $this->belongsTo(EmployeeProfile::class, 'released_by');
    }
}
