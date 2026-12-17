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

    public function activityLogs(Request $request)
    {
        $query = \App\Models\ActivityTimeline\ActivityLog::with('actor.user')
            ->latest('created_at');

        // Module filter — event_type is "<domain>.<action>", match its prefix
        if ($request->filled('module') && $request->query('module') !== 'All') {
            $prefixMap = [
                'Authentication' => 'auth', 'Administration' => null, 'Employees' => 'employee',
                'Organization' => null, 'Tasks' => 'task', 'Kanban' => 'kanban', 'Projects' => null,
                'Attendance' => null, 'Time Tracking' => 'time', 'File Manager' => null,
                'Performance' => null, 'Messages' => 'message', 'Notes' => 'note',
                'Calendar' => 'calendar', 'Reports' => 'report', 'General' => null,
            ];
            $prefix = $prefixMap[$request->query('module')] ?? null;
            if (is_string($prefix)) {
                $query->where('event_type', 'like', $prefix.'.%');
            } else {
                // Multi-prefix modules: match any of their domains
                $multi = [
                    'Administration' => ['user', 'role', 'permission', 'setting', 'notification'],
                    'Organization' => ['department', 'team', 'employee'],
                    'Attendance' => ['attendance', 'leave'],
                    'File Manager' => ['file', 'folder'],
                    'Performance' => ['kpi', 'review'],
                    'Projects' => ['project', 'milestone'],
                ][$request->query('module')] ?? [];
                $query->where(function ($w) use ($multi) {
                    foreach ($multi as $p) {
                        $w->orWhere('event_type', 'like', $p.'.%');
                    }
                });
            }
        }

        // Actor filter
        if ($request->filled('actor')) {
            $query->where('actor_id', $request->integer('actor'));
        }

        // Free-text search across description/event_type
        if ($request->filled('q')) {
            $s = '%'.$request->query('q').'%';
            $query->where(fn ($w) => $w->where('description', 'like', $s)->orWhere('event_type', 'like', $s));
        }

        // Date range
        if ($request->filled('from')) {
            $query->whereDate('created_at', '>=', $request->date('from'));
        }
        if ($request->filled('to')) {
            $query->whereDate('created_at', '<=', $request->date('to'));
        }

        $logs = $query->paginate(30)->withQueryString();

        return view('admin.activity-logs', [
            'title' => 'Activity Logs',
            'breadcrumbs' => [['label' => 'Administration'], ['label' => 'Activity Logs']],
            'logs' => $logs,
            'filters' => $request->only(['module', 'actor', 'q', 'from', 'to']),
            'actors' => \App\Models\Organization\EmployeeProfile::with('user')->orderBy('id')->get(['id', 'user_id']),
            'modules' => ['All', 'Authentication', 'Administration', 'Employees', 'Organization', 'Tasks', 'Kanban', 'Projects', 'Attendance', 'Time Tracking', 'File Manager', 'Performance', 'Messages', 'Notes', 'Calendar', 'Reports', 'General'],
        ]);
    }
}
