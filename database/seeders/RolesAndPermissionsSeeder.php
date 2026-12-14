<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Full permission catalogue, namespaced as module.action.
     */
    private const PERMISSIONS = [
        // Dashboard
        'dashboard.view', 'dashboard.management', 'dashboard.project-manager',
        'dashboard.department-head', 'dashboard.team-lead', 'dashboard.employee', 'dashboard.hr',
        // User management
        'users.view', 'users.create', 'users.update', 'users.activate', 'users.deactivate', 'users.assign-role',
        // Employee management
        'employees.view', 'employees.view-own', 'employees.create', 'employees.update',
        'employees.delete', 'employees.view-sensitive', 'employees.manage-department',
        // Departments
        'departments.view', 'departments.create', 'departments.update',
        'departments.delete', 'departments.assign-head',
        // Teams
        'teams.view', 'teams.create', 'teams.update', 'teams.delete',
        'teams.manage-members', 'teams.assign-lead',
        // Products
        'products.view', 'products.create', 'products.update', 'products.delete',
        // Projects
        'projects.view', 'projects.create', 'projects.update', 'projects.delete',
        'projects.assign-members', 'projects.manage-members', 'projects.view-reports',
        // Milestones
        'milestones.view', 'milestones.create', 'milestones.update', 'milestones.delete',
        // File manager
        'files.view', 'files.upload', 'files.download', 'files.edit', 'files.delete',
        'files.share', 'folders.create', 'folders.edit', 'folders.delete',
        // Tasks
        'tasks.view', 'tasks.create', 'tasks.update', 'tasks.delete', 'tasks.assign',
        'tasks.submit', 'tasks.review', 'tasks.approve', 'tasks.view-all',
        // Attendance
        'attendance.view-own', 'attendance.view-team', 'attendance.view-department',
        'attendance.view-all', 'attendance.manage', 'attendance.adjust',
        // Reporting
        'reports.view-own', 'reports.view-team', 'reports.view-department',
        'reports.view-company', 'reports.export',
        // Calendar
        'calendar.view', 'calendar.view-company', 'calendar.create', 'calendar.edit',
        'calendar.delete', 'calendar.manage-participants', 'calendar.manage-reminders',
        // Notes
        'notes.view', 'notes.create', 'notes.edit', 'notes.delete', 'notes.share',
        'notes.manage-versions',
        // Internal messages
        'messages.view', 'messages.send', 'messages.edit-own', 'messages.delete-own',
        'messages.create-group', 'messages.manage-group', 'messages.manage-members',
        'messages.add-reactions', 'messages.manage-attachments',
        // Roles & permissions administration
        'roles.view', 'roles.create', 'roles.update', 'roles.delete',
        'permissions.view', 'permissions.assign',
    ];

    /**
     * Initial role -> permission matrix. Super Admin receives every
     * permission; Gate::before also short-circuits for that role.
     */
    private const MATRIX = [
        'Super Admin' => self::PERMISSIONS,

        'Management' => [
            'dashboard.management', 'dashboard.view',
            'users.view',
            'employees.view', 'employees.view-sensitive',
            'departments.view', 'teams.view',
            'products.view',
            'projects.view', 'projects.view-reports',
            'milestones.view', 'milestones.create', 'milestones.update', 'milestones.delete',
            'files.view', 'files.upload', 'files.download',
            'tasks.view', 'tasks.view-all',
            'attendance.view-all',
            'reports.view-company', 'reports.export',
            'roles.view', 'permissions.view',
            'calendar.view', 'calendar.view-company', 'calendar.create', 'calendar.edit',
            'calendar.delete', 'calendar.manage-participants', 'calendar.manage-reminders',
            'notes.view', 'notes.create', 'notes.edit', 'notes.delete', 'notes.share',
            'notes.manage-versions',
            'messages.view', 'messages.send', 'messages.edit-own', 'messages.delete-own',
            'messages.create-group', 'messages.manage-group', 'messages.manage-members',
            'messages.add-reactions', 'messages.manage-attachments',
        ],

        'Project Manager' => [
            'dashboard.project-manager', 'dashboard.view',
            'employees.view',
            'products.view',
            'projects.view', 'projects.create', 'projects.update', 'projects.delete',
            'projects.assign-members', 'projects.manage-members', 'projects.view-reports',
            'milestones.view', 'milestones.create', 'milestones.update',
            'files.view', 'files.upload', 'files.download', 'files.edit', 'files.delete', 'files.share',
            'folders.create', 'folders.edit',
            'tasks.view', 'tasks.create', 'tasks.update', 'tasks.assign',
            'tasks.submit', 'tasks.review', 'tasks.approve',
            'attendance.view-team',
            'reports.view-team', 'reports.view-department',
            'calendar.view', 'calendar.view-company', 'calendar.create', 'calendar.edit',
            'calendar.delete', 'calendar.manage-participants', 'calendar.manage-reminders',
            'notes.view', 'notes.create', 'notes.edit', 'notes.delete', 'notes.share',
            'notes.manage-versions',
            'messages.view', 'messages.send', 'messages.edit-own', 'messages.delete-own',
            'messages.create-group', 'messages.manage-group', 'messages.manage-members',
            'messages.add-reactions', 'messages.manage-attachments',
        ],

        'Department Head' => [
            'dashboard.department-head', 'dashboard.view',
            'employees.view', 'employees.manage-department',
            'departments.view', 'departments.update',
            'teams.view', 'teams.manage-members',
            'products.view', 'projects.view',
            'milestones.view', 'milestones.update',
            'files.view', 'files.download', 'folders.create',
            'tasks.view', 'tasks.review',
            'attendance.view-department', 'attendance.adjust',
            'reports.view-department',
            'calendar.view', 'calendar.create', 'calendar.edit', 'calendar.manage-participants',
            'notes.view', 'notes.create', 'notes.edit', 'notes.delete', 'notes.share',
            'messages.view', 'messages.send', 'messages.edit-own', 'messages.delete-own',
            'messages.create-group', 'messages.add-reactions', 'messages.manage-attachments',
        ],

        'Team Lead' => [
            'dashboard.team-lead', 'dashboard.view',
            'employees.view',
            'teams.view', 'teams.manage-members',
            'projects.view', 'products.view',
            'milestones.view',
            'files.view', 'files.download',
            'tasks.view', 'tasks.create', 'tasks.update', 'tasks.assign',
            'tasks.submit', 'tasks.review',
            'attendance.view-team',
            'reports.view-team',
            'calendar.view', 'calendar.create', 'calendar.edit',
            'notes.view', 'notes.create', 'notes.edit', 'notes.share',
            'messages.view', 'messages.send', 'messages.edit-own', 'messages.delete-own',
            'messages.create-group', 'messages.add-reactions',
        ],

        'Employee' => [
            'dashboard.employee', 'dashboard.view',
            'employees.view-own', 'employees.update',
            'products.view', 'projects.view',
            'milestones.view',
            'files.view', 'files.download',
            'tasks.view', 'tasks.update', 'tasks.submit',
            'attendance.view-own',
            'reports.view-own',
            'calendar.view', 'calendar.create',
            'notes.view', 'notes.create',
            'messages.view', 'messages.send', 'messages.edit-own', 'messages.delete-own',
            'messages.create-group', 'messages.add-reactions',
        ],

        'HR' => [
            'dashboard.hr', 'dashboard.view',
            'users.view', 'users.create', 'users.update', 'users.activate', 'users.deactivate',
            'employees.view', 'employees.create', 'employees.update', 'employees.delete',
            'employees.view-sensitive', 'employees.manage-department',
            'departments.view', 'teams.view',
            'attendance.view-all', 'attendance.manage', 'attendance.adjust',
            'reports.view-company', 'reports.export',
            'calendar.view', 'calendar.create', 'calendar.edit',
            'notes.view', 'notes.create', 'notes.edit', 'notes.share',
            'messages.view', 'messages.send', 'messages.edit-own', 'messages.add-reactions',
        ],
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $name) {
            Permission::findOrCreate($name, 'web');
        }

        // Refresh the registrar cache now that permission rows exist so
        // givePermissionTo/syncPermissions resolve them in this process.
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::MATRIX as $roleName => $permissions) {
            $role = Role::findOrCreate($roleName, 'web');
            $role->syncPermissions($permissions);
        }

        $this->removeLegacyRoles();
    }

    /**
     * The previous demo seeder created Admin / Manager / Employee roles.
     * Remove them only when no user account is assigned to them.
     */
    private function removeLegacyRoles(): void
    {
        // 'Employee' is a real system role now — only remove true legacy roles.
        foreach (['Admin', 'Manager'] as $legacy) {
            $role = Role::where('name', $legacy)->where('guard_name', 'web')->first();
            if ($role && $role->users()->count() === 0) {
                $role->delete();
            }
        }
    }
}
