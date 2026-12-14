<?php

namespace App\Policies;

use App\Models\FileManagement\File;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class FilePolicy
{
    use HandlesAuthorization;

    private function ownsFile(User $user, File $file): bool
    {
        return $file->uploaded_by === $user->employeeProfile?->id;
    }

    public function viewAny(User $user): bool
    {
        return $user->can('files.view');
    }

    public function view(User $user, File $file): bool
    {
        return $user->can('files.view');
    }

    public function create(User $user): bool
    {
        return $user->can('files.upload');
    }

    public function update(User $user, File $file): bool
    {
        return $user->can('files.edit') || ($user->can('files.upload') && $this->ownsFile($user, $file));
    }

    public function delete(User $user, File $file): bool
    {
        return $user->can('files.delete') || ($user->can('files.upload') && $this->ownsFile($user, $file));
    }

    public function download(User $user, File $file): bool
    {
        return $user->can('files.download') || $user->can('files.view');
    }

    public function share(User $user, File $file): bool
    {
        return $user->can('files.share') || ($user->can('files.upload') && $this->ownsFile($user, $file));
    }
}
