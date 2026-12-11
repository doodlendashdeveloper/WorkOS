<?php

namespace App\Models\Kanban;

use App\Models\Organization\EmployeeProfile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BoardMember extends Model
{
    protected $fillable = ['board_id', 'employee_id', 'role'];

    public function board(): BelongsTo
    {
        return $this->belongsTo(Board::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(EmployeeProfile::class, 'employee_id');
    }
}
