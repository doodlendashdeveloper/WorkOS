<?php

namespace App\Http\Controllers;

use App\Support\WorkOSStore;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function users(WorkOSStore $store)
    {
        return view('admin.users', [
            'title' => 'User Management',
            'breadcrumbs' => [['label' => 'Administration'], ['label' => 'User Management']],
            'employees' => $store->data['employees'] ?? [],
            'roles' => $store->data['roles'] ?? [],
        ]);
    }

    public function updateRole(Request $request, WorkOSStore $store, string $id)
    {
        if (($store->currentUser()['role'] ?? null) === 'Admin') {
            $emp = &$store->findRef('employees', $id);
            if ($emp !== null && in_array($request->input('role'), ['Admin', 'Manager', 'Employee'], true)) {
                $emp['role'] = $request->input('role');
                $store->logActivity($store->data['currentUserId'] ?? null, "Changed {$emp['name']}'s role to {$emp['role']}", 'Administration');
                $store->save();
            }
            unset($emp);
        }

        return redirect('/admin/users');
    }

    public function roles(WorkOSStore $store)
    {
        return view('admin.roles', [
            'title' => 'Roles & Permissions',
            'breadcrumbs' => [['label' => 'Administration'], ['label' => 'Roles & Permissions']],
            'roles' => $store->data['roles'] ?? [],
        ]);
    }

    public function settings(Request $request, WorkOSStore $store)
    {
        return view('admin.settings', [
            'title' => 'Organization Settings',
            'breadcrumbs' => [['label' => 'Administration'], ['label' => 'Organization Settings']],
            'settings' => $store->data['orgSettings'] ?? [],
            'saved' => $request->query('saved') === '1',
        ]);
    }

    public function updateSettings(Request $request, WorkOSStore $store)
    {
        if (($store->currentUser()['role'] ?? null) === 'Admin') {
            $settings = &$store->data['orgSettings'];
            foreach (['companyName', 'domain', 'timezone', 'workStart', 'workEnd'] as $field) {
                if ($request->filled($field)) {
                    $settings[$field] = trim((string) $request->input($field));
                }
            }
            if ($request->filled('lateGraceMinutes')) {
                $settings['lateGraceMinutes'] = (int) $request->input('lateGraceMinutes');
            }
            $settings['twoFactorRequired'] = $request->boolean('twoFactorRequired');
            $settings['allowRemoteCheckIn'] = $request->boolean('allowRemoteCheckIn');
            unset($settings);
            $store->logActivity($store->data['currentUserId'] ?? null, 'Updated organization settings', 'Administration');
            $store->save();
        }

        return redirect('/admin/settings?saved=1');
    }

    public function activityLogs(Request $request, WorkOSStore $store)
    {
        $moduleFilter = $request->query('module', 'All');
        $logs = array_values(array_filter(
            $store->data['activityLogs'] ?? [],
            fn ($l) => $moduleFilter === 'All' || ($l['module'] ?? null) === $moduleFilter
        ));

        return view('admin.activity-logs', [
            'title' => 'Activity Logs',
            'breadcrumbs' => [['label' => 'Administration'], ['label' => 'Activity Logs']],
            'logs' => $logs,
            'moduleFilter' => $moduleFilter,
        ]);
    }
}
