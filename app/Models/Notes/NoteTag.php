<?php

namespace App\Models\Notes;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class NoteTag extends Model
{
    protected $fillable = ['name', 'color'];

    public function notes(): BelongsToMany
    {
        return $this->belongsToMany(Note::class, 'note_tag')->withTimestamps();
    }
}
