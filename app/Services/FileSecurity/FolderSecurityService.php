<?php

namespace App\Services\FileSecurity;

use App\Models\FileManagement\FileSecurityLog;
use App\Models\FileManagement\Folder;
use App\Models\FileManagement\FolderPermission;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class FolderSecurityService
{
    /* ---------- PIN management ---------- */

    public function secure(Folder $folder, string $pin, User $by): void
    {
        abort_unless($this->canManage($folder, $by), 403);
        $this->validatePin($pin);
        $folder->forceFill([
            'is_secure' => true,
            'vault_signature' => Hash::make($pin),
            'secured_at' => now(),
            'secured_by' => $by->id,
        ])->save();
        FileSecurityLog::record('folder.secured', $folder->id, null, 'success');
    }

    public function unsecure(Folder $folder, User $by): void
    {
        abort_unless($this->canManage($folder, $by), 403);
        $folder->forceFill(['is_secure' => false, 'vault_signature' => null, 'secured_at' => null, 'secured_by' => null])->save();
        FileSecurityLog::record('folder.unsecured', $folder->id);
    }

    public function changePin(Folder $folder, string $currentPin, string $newPin, User $by): void
    {
        abort_unless($this->canManage($folder, $by), 403);
        if (!$folder->vault_signature || !Hash::check($currentPin, $folder->vault_signature)) {
            throw ValidationException::withMessages(['current_pin' => 'Current PIN is incorrect.']);
        }
        $this->validatePin($newPin);
        $folder->vault_signature = Hash::make($newPin);
        $folder->save();
        $this->forgetGrant($folder, $by);
        FileSecurityLog::record('pin.changed', $folder->id);
    }

    public function resetPin(Folder $folder, string $newPin, User $by): void
    {
        // Admin recovery path — requires manage permission, no current PIN needed.
        abort_unless($this->canManage($folder, $by), 403);
        $this->validatePin($newPin);
        $folder->vault_signature = Hash::make($newPin);
        $folder->save();
        $this->forgetGrant($folder, $by);
        FileSecurityLog::record('pin.reset', $folder->id);
    }

    private function validatePin(string $pin): void
    {
        if (!preg_match('/^\d{4,8}$/', $pin)) {
            throw ValidationException::withMessages(['pin' => 'PIN must be 4–8 digits.']);
        }
    }

    /* ---------- Access grants (temporary session authorization) ---------- */

    private function grantKey(Folder $folder, User $user): string
    {
        return 'file_vault_' . $folder->id . '_' . $user->id;
    }

    public function hasGrant(Folder $folder, User $user): bool
    {
        return Cache::has($this->grantKey($folder, $user));
    }

    public function forgetGrant(Folder $folder, User $user): void
    {
        Cache::forget($this->grantKey($folder, $user));
    }

    /** Returns [ok, message]. Rate-limited. */
    public function verifyPin(Folder $folder, string $pin, User $user): array
    {
        $lockKey = 'file_vault_lock_' . $folder->id . '_' . $user->id;
        if (Cache::has($lockKey)) {
            FileSecurityLog::record('pin.locked', $folder->id, null, 'denied');
            return [false, 'Too many failed attempts. Try again later.'];
        }

        if (!$folder->vault_signature || !Hash::check($pin, $folder->vault_signature)) {
            $attempts = (int) Cache::get('file_vault_fail_' . $folder->id . '_' . $user->id, 0) + 1;
            Cache::put('file_vault_fail_' . $folder->id . '_' . $user->id, $attempts, now()->addMinutes(15));
            if ($attempts >= config('file-security.vault_max_attempts', 5)) {
                Cache::put($lockKey, true, now()->addMinutes((int) config('file-security.vault_lockout_minutes', 5)));
                Cache::forget('file_vault_fail_' . $folder->id . '_' . $user->id);
            }
            FileSecurityLog::record('pin.failed', $folder->id, null, 'denied');
            return [false, 'Incorrect PIN.'];
        }

        Cache::forget('file_vault_fail_' . $folder->id . '_' . $user->id);
        Cache::forget($lockKey);
        Cache::put($this->grantKey($folder, $user), true, now()->addMinutes((int) config('file-security.vault_ttl_minutes', 15)));
        FileSecurityLog::record('pin.verified', $folder->id);
        return [true, 'Access granted.'];
    }

    /* ---------- Folder protection checks ---------- */

    /** All secure ancestor folders of $folder (including itself). */
    public function secureAncestors(Folder $folder): \Illuminate\Support\Collection
    {
        $ids = [];
        $current = $folder;
        while ($current) {
            if ($current->is_secure) $ids[] = $current->id;
            $current = $current->parent;
        }
        return Folder::whereIn('id', $ids)->get();
    }

    /** Folder requires vault access if any secure ancestor lacks a grant. */
    public function requiresVault(Folder $folder, User $user): ?Folder
    {
        foreach ($this->secureAncestors($folder) as $secure) {
            if (!$this->hasGrant($secure, $user)) {
                return $secure;
            }
        }
        return null;
    }

    /* ---------- Permissions ---------- */

    public function canManage(Folder $folder, User $user): bool
    {
        if ($user->can('files.manage') || $user->can('files.delete') || $user->hasAnyRole(['Super Admin'])) return true;
        $empId = $user->employeeProfile?->id;
        return $empId !== null && (int) $folder->owner_id === (int) $empId;
    }

    public function canAccess(Folder $folder, User $user): bool
    {
        if ($this->canManage($folder, $user)) return true;

        $permission = FolderPermission::where('folder_id', $folder->id)
            ->where(function ($q) use ($user) {
                $q->where('user_id', $user->id);
                foreach ($user->roles as $role) {
                    $q->orWhere('role_id', $role->id);
                }
            })->exists();
        if ($permission) return true;

        // Inherit: permission on any ancestor grants access to descendants
        $current = $folder->parent;
        while ($current) {
            $perm = FolderPermission::where('folder_id', $current->id)
                ->where(function ($q) use ($user) {
                    $q->where('user_id', $user->id);
                    foreach ($user->roles as $role) {
                        $q->orWhere('role_id', $role->id);
                    }
                })->exists();
            if ($perm) return true;
            $current = $current->parent;
        }
        return false;
    }

    public function grant(Folder $folder, ?int $userId, ?int $roleId, User $by): void
    {
        abort_unless($this->canManage($folder, $by), 403);
        abort_if($userId && $roleId, 422, 'Grant either a user or a role, not both.');
        FolderPermission::firstOrCreate(
            ['folder_id' => $folder->id, 'user_id' => $userId, 'role_id' => $roleId],
            ['granted_by' => $by->id]
        );
        FileSecurityLog::record('permission.granted', $folder->id, null, 'success', ['user_id' => $userId, 'role_id' => $roleId]);
    }

    public function revoke(Folder $folder, int $permissionId, User $by): void
    {
        abort_unless($this->canManage($folder, $by), 403);
        $perm = FolderPermission::where('folder_id', $folder->id)->findOrFail($permissionId);
        $perm->delete();
        FileSecurityLog::record('permission.revoked', $folder->id, null, 'success', ['perm' => $permissionId]);
    }
}
