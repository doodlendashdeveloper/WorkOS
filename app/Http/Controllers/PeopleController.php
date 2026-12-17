<?php

namespace App\Http\Controllers;

use App\Support\WorkOSStore;
use Illuminate\Http\Request;

class PeopleController extends Controller
{
    public function employeesIndex(Request $request, WorkOSStore $store)
    {
        $q = mb_strtolower(trim((string) $request->query('q', '')));
        $department = $request->query('department', 'All');
        $status = $request->query('status', 'All');
        $viewMode = $request->query('view') === 'grid' ? 'grid' : 'table';

        $filtered = array_values(array_filter($store->data['employees'] ?? [], function ($e) use ($q, $department, $status) {
            $matchQ = $q === ''
                || str_contains(mb_strtolower($e['name'] ?? ''), $q)
                || str_contains(mb_strtolower($e['designation'] ?? ''), $q)
                || str_contains(mb_strtolower($e['email'] ?? ''), $q);

            return $matchQ
                && ($department === 'All' || ($e['department'] ?? null) === $department)
                && ($status === 'All' || ($e['status'] ?? null) === $status);
        }));

        return view('employees.index', [
            'title' => 'Employees',
            'breadcrumbs' => [['label' => 'People Management'], ['label' => 'Employees']],
            'employees' => $filtered,
            'departments' => $store->data['departments'] ?? [],
            'filters' => [
                'q' => $request->query('q', ''),
                'department' => $department,
                'status' => $status,
                'view' => $viewMode,
            ],
        ]);
    }

    public function storeEmployee(Request $request, WorkOSStore $store)
    {
        $name = trim((string) $request->input('name', ''));
        if ($name !== '') {
            $parts = preg_split('/\s+/', $name);
            $initials = strtoupper(
                mb_substr($parts[0] ?? '', 0, 1)
                .mb_substr($parts[1] ?? mb_substr($parts[0] ?? '', 1, 1), 0, 1)
            );
            $department = $request->input('department') ?: 'Engineering';
            $deptId = null;
            foreach ($store->data['departments'] ?? [] as $d) {
                if (($d['name'] ?? null) === $department) {
                    $deptId = $d['id'];
                    break;
                }
            }

            $store->data['employees'][] = [
                'id' => 'emp-'.(int) (microtime(true) * 1000),
                'name' => $name,
                'email' => $request->input('email') ?: mb_strtolower($parts[0]).'@workos.io',
                'initials' => $initials,
                'color' => '#6366F1',
                'designation' => $request->input('designation') ?: 'Team Member',
                'department' => $department,
                'departmentId' => $deptId ?: 'dept-eng',
                'team' => $request->input('team') ?: 'Platform Core',
                'role' => 'Employee',
                'joiningDate' => $store->today(),
                'status' => $request->input('status') ?: 'Active',
                'location' => $request->input('location') ?: 'Remote',
                'phone' => '+1 (415) 555-0199',
                'utilization' => 85,
                'skills' => ['Collaboration'],
            ];
            $store->logActivity($store->data['currentUserId'] ?? null, "Added employee {$name}", 'Employees');
            $store->save();
        }

        return redirect('/employees');
    }

    public function showEmployee(Request $request, WorkOSStore $store, string $id)
    {
        $employee = $store->employee($id);
        if (! $employee) {
            return response()->view('errors.404', [
                'title' => 'Employee Not Found',
                'breadcrumbs' => [['label' => 'Employees'], ['label' => 'Not Found']],
            ], 404);
        }

        $tab = $request->query('tab', 'overview');

        return view('employees.show', [
            'title' => $employee['name'],
            'breadcrumbs' => [['label' => 'Employees', 'href' => '/employees'], ['label' => $employee['name']]],
            'employee' => $employee,
            'tab' => $tab,
            'empTasks' => array_values(array_filter($store->data['tasks'] ?? [], fn ($t) => ($t['assigneeId'] ?? null) === $employee['id'])),
            'empAttendance' => array_values(array_filter($store->data['attendanceRecords'] ?? [], fn ($a) => ($a['employeeId'] ?? null) === $employee['id'])),
            'empTimeLogs' => array_values(array_filter($store->data['timeLogs'] ?? [], fn ($l) => ($l['employeeId'] ?? null) === $employee['id'])),
            'empKpis' => array_values(array_filter($store->data['kpis'] ?? [], fn ($k) => ($k['ownerId'] ?? null) === $employee['id'])),
            'empFiles' => array_values(array_filter($store->data['files'] ?? [], fn ($f) => ($f['ownerId'] ?? null) === $employee['id'])),
            'empNotes' => array_values(array_filter($store->data['notes'] ?? [], fn ($n) => ($n['authorId'] ?? null) === $employee['id'])),
            'empMessages' => array_values(array_filter($store->data['messages'] ?? [], fn ($m) => ($m['senderId'] ?? null) === $employee['id'])),
            'empActivity' => array_values(array_filter($store->data['activityLogs'] ?? [], fn ($l) => ($l['actorId'] ?? null) === $employee['id'])),
        ]);
    }

    public function departments(WorkOSStore $store)
    {
        return view('employees.departments', [
            'title' => 'Departments & Teams',
            'breadcrumbs' => [['label' => 'People Management'], ['label' => 'Departments & Teams']],
            'departments' => $store->data['departments'] ?? [],
        ]);
    }

    public function timeline(Request $request, \App\Services\EmployeeTimelineService $timeline)
    {
        $filters = $request->only(['category', 'q', 'from', 'to', 'sort', 'employee']);
        $filters['category'] = $filters['category'] ?? 'all';
        $filters['sort'] = $filters['sort'] ?? 'desc';

        $all = $timeline->events(null, $filters);
        // Paginate manually (collection is already filtered/sorted)
        $page = max(1, (int) $request->query('page', 1));
        $perPage = 50;
        $events = $all->forPage($page, $perPage)->values();

        $employeeNames = \App\Models\Organization\EmployeeProfile::with('user')
            ->get()->mapWithKeys(fn ($p) => [$p->id => $p->name ?: ($p->user?->name ?? 'Employee #'.$p->id)]);

        return view('employees.timeline', [
            'title' => 'Employee Timeline',
            'breadcrumbs' => [['label' => 'People Management'], ['label' => 'Employee Timeline']],
            'timelineEvents' => $events,
            'filters' => $filters,
            'categories' => \App\Services\EmployeeTimelineService::CATEGORIES,
            'employees' => $employeeNames,
            'total' => $all->count(),
            'page' => $page,
            'perPage' => $perPage,
            'hasMore' => $all->count() > $page * $perPage,
        ]);
    }

    public function timeIndex(Request $request)
    {
        $profile = $request->user()->employeeProfile;

        $entries = \App\Models\TimeTracking\TaskTimeEntry::with(['task', 'employee.user', 'project'])
            ->when($profile, fn ($q) => $q->where('employee_id', $profile->id))
            ->latest('started_at')
            ->limit(50)
            ->get();

        $today = today();
        $todaySeconds = $entries->filter(fn ($e) => $e->started_at?->isToday())->sum('duration_seconds');
        $weekSeconds = $entries->filter(fn ($e) => $e->started_at?->gte($today->copy()->startOfWeek()))->sum('duration_seconds');

        return view('time.index', [
            'title' => 'Time Tracking',
            'breadcrumbs' => [['label' => 'People Management'], ['label' => 'Time Tracking']],
            'timeLogs' => $entries,
            'myLogsCount' => $entries->count(),
            'todayHours' => number_format($todaySeconds / 3600, 1),
            'weekHours' => number_format($weekSeconds / 3600, 1),
        ]);
    }

    public function storeTimeLog(Request $request)
    {
        $data = $request->validate([
            'task_id' => ['nullable', 'integer', 'exists:tasks,id'],
            'taskId' => ['nullable', 'integer', 'exists:tasks,id'],
            'date' => ['nullable', 'date'],
            'durationMinutes' => ['nullable', 'integer', 'min:5'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $task = isset($data['task_id']) || isset($data['taskId'])
            ? \App\Models\Tasks\Task::find($data['task_id'] ?? $data['taskId'])
            : \App\Models\Tasks\Task::latest()->first();

        $profile = $request->user()->employeeProfile;
        $mins = max(5, (int) ($data['durationMinutes'] ?? 30));
        $date = isset($data['date']) ? \Illuminate\Support\Carbon::parse($data['date']) : now();
        $startedAt = $date->copy()->setTime(9, 0);

        if ($task) {
            \App\Models\TimeTracking\TaskTimeEntry::create([
                'employee_id' => $profile?->id,
                'task_id' => $task->id,
                'project_id' => $task->project_id,
                'description' => $data['description'] ?? 'Work logged on '.$task->reference,
                'started_at' => $startedAt,
                'ended_at' => $startedAt->copy()->addMinutes($mins),
                'duration_seconds' => $mins * 60,
                'is_manual' => true,
                'source' => 'manual',
            ]);

            \App\Models\ActivityTimeline\ActivityLog::create([
                'actor_id' => $request->user()->id,
                'event_type' => 'time.logged',
                'subject_type' => \App\Models\Tasks\Task::class,
                'subject_id' => $task->id,
                'description' => 'Logged '.$mins.'m on '.$task->reference,
                'ip_address' => $request->ip(),
                'created_at' => now(),
            ]);
        }

        return redirect('/time-tracking');
    }
}
