<?php

namespace App\Models\Notes;

use App\Models\Organization\Department;
use App\Models\Organization\EmployeeProfile;
use App\Models\Organization\Team;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NoteShare extends Model
{
    protected $fillable = ['note_id', 'shared_by', 'shared_with_employee_id', 'team_id', 'department_id', 'permission'];

    public function note(): BelongsTo
    {
        return $this->belongsTo(Note::class);
    }

    public function sharedBy(): BelongsTo
    {
        return $this->belongsTo(EmployeeProfile::class, 'shared_by');
    }

    public function sharedWithEmployee(): BelongsTo
    {
        return $this->belongsTo(EmployeeProfile::class, 'shared_with_employee_id');
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }
}
