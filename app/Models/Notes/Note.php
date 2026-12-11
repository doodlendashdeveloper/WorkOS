<?php

namespace App\Models\Notes;

use App\Models\Organization\EmployeeProfile;
use App\Models\Projects\Project;
use App\Models\Tasks\Task;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Note extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'title', 'content', 'author_id', 'category', 'project_id', 'task_id',
        'visibility', 'is_pinned', 'is_favorite',
    ];

    protected function casts(): array
    {
        return [
            'is_pinned' => 'boolean',
            'is_favorite' => 'boolean',
        ];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(EmployeeProfile::class, 'author_id');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public function shares(): HasMany
    {
        return $this->hasMany(NoteShare::class);
    }

    public function versions(): HasMany
    {
        return $this->hasMany(NoteVersion::class)->orderByDesc('version');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(NoteTag::class, 'note_tag')->withTimestamps();
    }

    public function scopePinned($query)
    {
        return $query->where('is_pinned', true);
    }

    public function scopePrivate($query)
    {
        return $query->where('visibility', 'private');
    }

    public function isVisibleTo(EmployeeProfile $employee): bool
    {
        if ($this->visibility === 'company') {
            return true;
        }
        if ($this->visibility === 'private') {
            return $this->author_id === $employee->id;
        }
        if ($this->visibility === 'selected') {
            return $this->author_id === $employee->id
                || $this->shares()->where('shared_with_employee_id', $employee->id)->exists();
        }
        // team / department / project visibilities are resolved by the policy layer.
        return $this->author_id === $employee->id;
    }
}
