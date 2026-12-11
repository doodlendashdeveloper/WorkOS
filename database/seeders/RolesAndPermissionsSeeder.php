<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // Permission names mirror App\Support\WorkOSStore::canAccess().
        $permissions = [
            'view_workspace',
            'approve_requests',
            'manage_projects',
            'manage_kpis',
            'view_reports',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        // The registrar caches the permission collection on first lookup;
        // clear it again now that the rows exist so syncPermissions resolves them.
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $admin = Role::findOrCreate('Admin', 'web');
        $admin->syncPermissions($permissions);

        $manager = Role::findOrCreate('Manager', 'web');
        $manager->syncPermissions(['approve_requests', 'manage_projects', 'manage_kpis', 'view_reports']);

        $employee = Role::findOrCreate('Employee', 'web');
        $employee->syncPermissions(['view_workspace']);
    }
}
