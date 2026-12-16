<?php

namespace App\Services;

use App\Models\Notes\Note;
use App\Models\Notes\NoteShare;
use App\Models\Notes\NoteTag;
use App\Models\Notes\NoteVersion;
use App\Models\Organization\EmployeeProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class NoteService
{
    /** UI category filter → visibility values it should match. */
    private const CATEGORY_VISIBILITY = [
        'Personal' => ['private'],
        'Shared' => ['selected', 'company'],
        'Team' => ['team'],
        'Project' => ['project'],
    ];

    /** Notes the user is allowed to see. */
    public function visibleQuery(User $user)
    {
        $employee = app(EmployeeService::class)->ensureProfileForUser($user);

        $myId = $employee->id;
        $deptId = $employee->department_id;
        $teamIds = $employee->teams()->pluck('teams.id');
        $projectIds = $employee->projects()->pluck('projects.id');

        return Note::query()->where(function ($q) use ($myId, $deptId, $teamIds, $projectIds) {
            $q->where('author_id', $myId)
                ->orWhere('visibility', 'company')
                ->orWhere(fn ($w) => $w->where('visibility', 'selected')
                    ->whereHas('shares', fn ($s) => $s->where('shared_with_employee_id', $myId)))
                ->orWhere(fn ($w) => $w->where('visibility', 'team')
                    ->where(function ($v) use ($myId, $teamIds) {
                        $v->whereHas('shares', fn ($s) => $s->whereIn('team_id', $teamIds))
                            ->orWhereHas('author.teams', fn ($t) => $t->whereIn('teams.id', $teamIds))
                            ->orWhereHas('shares', fn ($s) => $s->where('shared_with_employee_id', $myId));
                    }))
                ->orWhere(fn ($w) => $w->where('visibility', 'department')
                    ->where(function ($v) use ($myId, $deptId) {
                        $v->whereHas('shares', fn ($s) => $s->where('department_id', $deptId ?? -1))
                            ->orWhereHas('author', fn ($a) => $a->where('department_id', $deptId ?? -1));
                    }))
                ->orWhere(fn ($w) => $w->where('visibility', 'project')
                    ->where(function ($v) use ($myId, $projectIds) {
                        $v->whereIn('project_id', $projectIds)
                            ->orWhereHas('shares', fn ($s) => $s->where('shared_with_employee_id', $myId));
                    }));
        });
    }

    public function canView(Note $note, User $user): bool
    {
        $employee = $user->employeeProfile;
        if (! $employee) {
            return false;
        }
        if ($note->author_id === $employee->id || $note->visibility === 'company') {
            return true;
        }

        return $this->visibleQuery($user)->whereKey($note->id)->exists();
    }

    public function canEdit(Note $note, User $user): bool
    {
        $employee = $user->employeeProfile;
        if (! $employee) {
            return false;
        }

        return $note->author_id === $employee->id || $user->can('notes.edit');
    }

    /** Filtered, sorted note list for the index view. */
    public function list(User $user, string $category, string $q): \Illuminate\Support\Collection
    {
        $query = $this->visibleQuery($user)->with(['author.user', 'tags', 'shares.sharedWithEmployee.user', 'shares.team', 'shares.department']);

        if ($category !== 'All' && isset(self::CATEGORY_VISIBILITY[$category])) {
            $visibilities = self::CATEGORY_VISIBILITY[$category];
            $query->where(function ($w) use ($visibilities, $category, $user) {
                $w->whereIn('visibility', $visibilities);
                // "Shared" also includes anything explicitly shared with me.
                if ($category === 'Shared') {
                    $w->orWhereHas('shares', fn ($s) => $s
                        ->where('shared_with_employee_id', $user->employeeProfile?->id)
                        ->orWhereIn('team_id', $user->employeeProfile?->teams()->pluck('teams.id') ?? [])
                        ->orWhere('department_id', $user->employeeProfile?->department_id ?? -1));
                }
            });
        } elseif ($category !== 'All') {
            $query->where('category', strtolower($category));
        }

        if ($q !== '') {
            $query->where(function ($w) use ($q) {
                $w->where('title', 'like', "%{$q}%")
                    ->orWhere('content', 'like', "%{$q}%")
                    ->orWhereHas('tags', fn ($t) => $t->where('name', 'like', "%{$q}%"));
            });
        }

        return $query->orderByDesc('is_pinned')->latest('updated_at')->get();
    }

    public function create(User $user, array $data): Note
    {
        $employee = app(EmployeeService::class)->ensureProfileForUser($user);

        return DB::transaction(function () use ($employee, $data) {
            $note = Note::create([
                'title' => $data['title'],
                'content' => $data['content'] ?? null,
                'author_id' => $employee->id,
                'category' => $this->mapCategory($data['category'] ?? 'Personal'),
                'visibility' => $this->mapVisibility($data['category'] ?? 'Personal'),
                'project_id' => $data['project_id'] ?? null,
                'task_id' => $data['task_id'] ?? null,
                'is_pinned' => (bool) ($data['is_pinned'] ?? false),
            ]);
            $this->syncTags($note, $data['tags'] ?? '');

            return $note;
        });
    }

    /** Snapshot the current state as a version, then apply updates. */
    public function update(Note $note, array $data, User $user): Note
    {
        return DB::transaction(function () use ($note, $data, $user) {
            $this->snapshot($note, $user);

            $note->update(array_filter([
                'title' => $data['title'] ?? null,
                'content' => array_key_exists('content', $data) ? $data['content'] : null,
                'category' => isset($data['category']) ? $this->mapCategory($data['category']) : null,
                'visibility' => isset($data['visibility']) ? $data['visibility'] : null,
                'project_id' => array_key_exists('project_id', $data) ? $data['project_id'] : null,
            ], fn ($v) => $v !== null));

            if (isset($data['tags'])) {
                $this->syncTags($note, $data['tags']);
            }

            return $note->fresh(['tags', 'shares.sharedWithEmployee.user', 'shares.team', 'shares.department']);
        });
    }

    public function togglePin(Note $note): void
    {
        $note->update(['is_pinned' => ! $note->is_pinned]);
    }

    public function toggleFavorite(Note $note): void
    {
        $note->update(['is_favorite' => ! $note->is_favorite]);
    }

    public function syncTags(Note $note, ?string $tagsInput): void
    {
        $names = collect(preg_split('/[,،]/', (string) $tagsInput))
            ->map(fn ($t) => trim($t))->filter()->unique()->values();

        $ids = $names->map(function ($name) {
            $name = Str::limit(trim($name), 50, '');

            return NoteTag::firstOrCreate(['name' => $name])->id;
        });

        $note->tags()->sync($ids);
    }

    private function snapshot(Note $note, User $user): void
    {
        $next = ((int) $note->versions()->max('version')) + 1;
        NoteVersion::create([
            'note_id' => $note->id,
            'version' => $next,
            'title' => $note->title,
            'content' => $note->content,
            'edited_by' => $user->employeeProfile?->id,
        ]);
    }

    /** Restore a version: snapshot current state, then write version content back. */
    public function restoreVersion(Note $note, NoteVersion $version, User $user): void
    {
        DB::transaction(function () use ($note, $version, $user) {
            $this->snapshot($note, $user);
            $note->update(['title' => $version->title, 'content' => $version->content]);
        });
    }

    public function addShare(Note $note, array $data, User $user): NoteShare
    {
        $employee = app(EmployeeService::class)->ensureProfileForUser($user);

        return NoteShare::firstOrCreate([
            'note_id' => $note->id,
            'shared_with_employee_id' => $data['shared_with_employee_id'] ?? null,
            'team_id' => $data['team_id'] ?? null,
            'department_id' => $data['department_id'] ?? null,
        ], [
            'shared_by' => $employee->id,
            'permission' => in_array($data['permission'] ?? 'view', ['view', 'edit'], true) ? $data['permission'] : 'view',
        ]);
    }

    public function removeShare(Note $note, NoteShare $share): void
    {
        abort_unless($share->note_id === $note->id, 404);
        $share->delete();
    }

    private function mapCategory(string $category): string
    {
        return match (ucfirst(strtolower($category))) {
            'Personal' => 'personal',
            'Team' => 'team',
            'Project' => 'project',
            'Shared' => 'general',
            default => 'general',
        };
    }

    private function mapVisibility(string $category): string
    {
        return match (ucfirst(strtolower($category))) {
            'Personal' => 'private',
            'Team' => 'team',
            'Project' => 'project',
            'Shared' => 'selected',
            default => 'private',
        };
    }
}
