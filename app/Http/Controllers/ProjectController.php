<?php

namespace App\Http\Controllers;

use App\Support\WorkOSStore;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    public function index(Request $request, WorkOSStore $store)
    {
        $q = mb_strtolower(trim((string) $request->query('q', '')));
        $statusFilter = $request->query('status', 'All');
        $priorityFilter = $request->query('priority', 'All');
        $viewMode = $request->query('view') === 'table' ? 'table' : 'grid';

        $filtered = array_values(array_filter($store->data['projects'] ?? [], function ($p) use ($q, $statusFilter, $priorityFilter) {
            $matchQ = $q === ''
                || str_contains(mb_strtolower($p['name'] ?? ''), $q)
                || str_contains(mb_strtolower($p['code'] ?? ''), $q)
                || str_contains(mb_strtolower($p['department'] ?? ''), $q);

            return $matchQ
                && ($statusFilter === 'All' || ($p['status'] ?? null) === $statusFilter)
                && ($priorityFilter === 'All' || ($p['priority'] ?? null) === $priorityFilter);
        }));

        return view('projects.index', [
            'title' => 'Projects',
            'breadcrumbs' => [['label' => 'Work Management'], ['label' => 'Projects']],
            'projects' => $filtered,
            'filters' => [
                'q' => $request->query('q', ''),
                'status' => $statusFilter,
                'priority' => $priorityFilter,
                'view' => $viewMode,
            ],
        ]);
    }

    public function store(Request $request, WorkOSStore $store)
    {
        $name = trim((string) $request->input('name', ''));
        if ($name !== '') {
            $managerId = $request->input('managerId') ?: ($store->data['currentUserId'] ?? null);
            $project = [
                'id' => 'proj-'.(int) (microtime(true) * 1000),
                'code' => strtoupper($request->input('code') ?: 'WOS-'.random_int(300, 899)),
                'name' => $name,
                'description' => $request->input('description') ?: 'Enterprise delivery initiative.',
                'managerId' => $managerId,
                'teamIds' => [$managerId, 'emp-4'],
                'department' => $request->input('department') ?: 'Engineering',
                'startDate' => $request->input('startDate') ?: $store->today(),
                'dueDate' => $request->input('dueDate') ?: now()->addMonths(2)->toDateString(),
                'progress' => 0,
                'status' => 'Planning',
                'priority' => $request->input('priority') ?: 'Medium',
                'budget' => $request->input('budget') ?: '$50,000',
            ];
            array_unshift($store->data['projects'], $project);
            $store->logActivity($store->data['currentUserId'] ?? null, "Created new project \"{$name}\"", 'Projects');
            $store->save();
        }

        return redirect('/projects');
    }

    public function show(Request $request, WorkOSStore $store, string $id)
    {
        $project = $store->project($id);
        if (! $project) {
            return response()->view('errors.404', [
                'title' => 'Project Not Found',
                'breadcrumbs' => [['label' => 'Projects'], ['label' => 'Not Found']],
            ], 404);
        }

        $tab = $request->query('tab', 'overview');
        $projectTasks = array_values(array_filter($store->data['tasks'] ?? [], fn ($t) => ($t['projectId'] ?? null) === $project['id']));
        $projectMilestones = array_values(array_filter($store->data['milestones'] ?? [], fn ($m) => ($m['projectId'] ?? null) === $project['id']));
        $projectFiles = array_slice($store->data['files'] ?? [], 0, 4);
        $projectEvents = array_values(array_filter(
            $store->data['calendarEvents'] ?? [],
            fn ($e) => str_contains($e['location'] ?? '', $project['code'] ?? '')
                || str_contains(mb_strtolower($e['title'] ?? ''), 'workos')
        ));

        return view('projects.show', [
            'title' => $project['name'],
            'breadcrumbs' => [['label' => 'Projects', 'href' => '/projects'], ['label' => $project['code']]],
            'project' => $project,
            'tab' => $tab,
            'projectTasks' => $projectTasks,
            'projectMilestones' => $projectMilestones,
            'projectFiles' => $projectFiles,
            'projectEvents' => $projectEvents,
            'projectActivity' => array_slice($store->data['activityLogs'] ?? [], 0, 8),
            'kanbanColumns' => ['Backlog', 'To Do', 'In Progress', 'In Review', 'Blocked', 'Completed'],
        ]);
    }
}
