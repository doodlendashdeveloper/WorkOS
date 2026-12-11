<?php

namespace App\Models\Notes;

use App\Models\Organization\EmployeeProfile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NoteVersion extends Model
{
    public $timestamps = false;

    protected $fillable = ['note_id', 'version', 'title', 'content', 'edited_by', 'created_at'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function note(): BelongsTo
    {
        return $this->belongsTo(Note::class);
    }

    public function editedBy(): BelongsTo
    {
        return $this->belongsTo(EmployeeProfile::class, 'edited_by');
    }
}
