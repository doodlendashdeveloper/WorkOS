<?php

namespace App\Policies;

use App\Models\Notes\Note;
use App\Models\Notes\NoteShare;
use App\Models\Notes\NoteVersion;
use App\Models\User;
use App\Services\NoteService;

class NotePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('notes.view');
    }

    public function view(User $user, Note $note): bool
    {
        return $user->can('notes.view')
            && app(NoteService::class)->canView($note, $user);
    }

    public function create(User $user): bool
    {
        return $user->can('notes.create');
    }

    public function update(User $user, Note $note): bool
    {
        return app(NoteService::class)->canEdit($note, $user);
    }

    public function delete(User $user, Note $note): bool
    {
        $employee = $user->employeeProfile;
        if (! $employee) {
            return false;
        }

        return $note->author_id === $employee->id || $user->can('notes.delete');
    }

    public function share(User $user, Note $note): bool
    {
        $employee = $user->employeeProfile;
        if (! $employee) {
            return false;
        }

        return $note->author_id === $employee->id || $user->can('notes.share');
    }

    public function manageVersions(User $user, Note $note): bool
    {
        $employee = $user->employeeProfile;
        if (! $employee) {
            return false;
        }

        return $note->author_id === $employee->id || $user->can('notes.manage-versions');
    }

    public function restoreVersion(User $user, Note $note, NoteVersion $version): bool
    {
        return $version->note_id === $note->id && $this->manageVersions($user, $note);
    }
}
