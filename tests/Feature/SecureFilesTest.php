<?php

use App\Models\FileManagement\Folder;
use App\Models\Organization\EmployeeProfile;
use App\Models\User;
use App\Services\FileSecurity\FolderSecurityService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function vaultUser(string $role = 'Employee'): array
{
    $user = User::factory()->create(['is_active' => true]);
    $user->assignRole($role);
    $emp = EmployeeProfile::create([
        'user_id' => $user->id,
        'employee_code' => 'EMP-'.strtoupper(uniqid()),
        'employment_status' => 'active',
    ]);
    return [$user, $emp];
}

it('secures a folder with a hashed PIN and never exposes the hash', function () {
    [$admin, $emp] = vaultUser('Super Admin');
    $folder = Folder::create(['name' => 'Vault', 'owner_id' => $emp->id, 'visibility' => 'private']);

    $svc = app(FolderSecurityService::class);
    $svc->secure($folder, '1234', $admin);
    $folder->refresh();

    expect($folder->is_secure)->toBeTrue()
        ->and($folder->vault_signature)->not->toBe('1234')
        ->and(Hash::check('1234', $folder->vault_signature))->toBeTrue()
        ->and($folder->toArray())->not->toHaveKey('vault_signature');
});

it('verifies PIN, grants temporary access, and denies wrong PIN', function () {
    [$admin, $aemp] = vaultUser('Super Admin');
    [$user, $uemp] = vaultUser('Employee');
    $folder = Folder::create(['name' => 'Vault', 'owner_id' => $aemp->id, 'visibility' => 'private']);
    $folder->forceFill(['is_secure' => true, 'vault_signature' => Hash::make('5678')])->save();

    $svc = app(FolderSecurityService::class);
    $svc->grant($folder, $user->id, null, $admin);
    expect($svc->canAccess($folder->fresh(), $user))->toBeTrue();

    [$ok] = $svc->verifyPin($folder, '0000', $user);
    expect($ok)->toBeFalse();
    expect($svc->hasGrant($folder, $user))->toBeFalse();

    [$ok] = $svc->verifyPin($folder, '5678', $user);
    expect($ok)->toBeTrue()->and($svc->hasGrant($folder, $user))->toBeTrue();
});

it('detects secure ancestors for inheritance', function () {
    [$admin, $emp] = vaultUser('Super Admin');
    $parent = Folder::create(['name' => 'Parent', 'owner_id' => $emp->id, 'visibility' => 'private']);
    $parent->forceFill(['is_secure' => true, 'vault_signature' => Hash::make('9999')])->save();
    $child = Folder::create(['name' => 'Child', 'parent_id' => $parent->id, 'owner_id' => $emp->id, 'visibility' => 'private']);

    $svc = app(FolderSecurityService::class);
    expect($svc->requiresVault($child, $admin))->not->toBeNull();
    expect($svc->secureAncestors($child)->pluck('id')->all())->toContain($parent->id);
});

it('denies folder security management to non-owners', function () {
    [$admin, $aemp] = vaultUser('Super Admin');
    [$other] = vaultUser('Employee');
    $folder = Folder::create(['name' => 'Private', 'owner_id' => $aemp->id, 'visibility' => 'private']);

    $svc = app(FolderSecurityService::class);
    expect($svc->canManage($folder, $other))->toBeFalse();
});
