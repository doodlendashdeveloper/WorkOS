<?php

namespace App\Http\Controllers;

use App\Support\WorkOSStore;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    private const STATUSES = ['Backlog', 'To Do', 'In Progress', 'In Review', 'Blocked', 'Completed'];

    public function index(Request $request, WorkOSStore $store)
    {
        $q = mb_strtolower(trim((string) $request->query('q', '')));
        $status = $request->query('status', 'All');
        $priority = $request->query('priority', 'All');
        $projectId = $request->query('project', 'All');
        $assignee = $request->query('assignee', 'All');
        $sort = $request->query('sort', 'dueDate');
        $page = max(1, (int) $request->query('page', 1));
        $perPage = 8;

        $filtered = array_values(array_filter($store->data['tasks'] ?? [], function ($t) use ($q, $status, $priority, $projectId, $assignee, $store) {
            $matchQ = $q === ''
                || str_contains(mb_strtolower($t['title'] ?? ''), $q)
                || str_contains(mb_strtolower($t['code'] ?? ''), $q);
            $matchAss = $assignee === 'All'
                || ($assignee === 'me' ? ($t['assigneeId'] ?? null) === ($store->data['currentUserId'] ?? null) : ($t['assigneeId'] ?? null) === $assignee);

            return $matchQ
                && ($status === 'All' || ($t['status'] ?? null) === $status)
                && ($priority === 'All' || ($t['priority'] ?? null) === $priority)
                && ($projectId === 'All' || ($t['projectId'] ?? null) === $projectId)
                && $matchAss;
        }));

        $priorityOrder = ['Critical' => 0, 'High' => 1, 'Medium' => 2, 'Low' => 3];
        usort($filtered, function ($a, $b) use ($sort, $priorityOrder) {
            if ($sort === 'priority') {
                return ($priorityOrder[$a['priority'] ?? ''] ?? 9) <=> ($priorityOrder[$b['priority'] ?? ''] ?? 9);
            }
            if ($sort === 'status') {
                return strcmp($a['status'] ?? '', $b['status'] ?? '');
            }

            return strcmp($a['dueDate'] ?? '', $b['dueDate'] ?? '');
        });

        $total = count($filtered);
        $totalPages = max(1, (int) ceil($total / $perPage));
        $safePage = min($page, $totalPages);
        $pagedTasks = array_slice($filtered, ($safePage - 1) * $perPage, $perPage);

        return view('tasks.index', [
            'title' => $assignee === 'me' ? 'My Tasks' : 'Tasks',
            'breadcrumbs' => [
                ['label' => $assignee === 'me' ? 'Workspace' : 'Work Management'],
                ['label' => $assignee === 'me' ? 'My Tasks' : 'Tasks'],
            ],
            'tasks' => $pagedTasks,
            'totalTasks' => $total,
            'page' => $safePage,
            'totalPages' => $totalPages,
            'filters' => [
                'q' => $request->query('q', ''),
                'status' => $status,
                'priority' => $priority,
                'project' => $projectId,
                'assignee' => $assignee,
                'sort' => $sort,
            ],
        ]);
    }

    public function store(Request $request, WorkOSStore $store)
    {
        $title = trim((string) $request->input('title', ''));
        if ($title !== '') {
            $num = 113 + count($store->data['tasks'] ?? []);
            array_unshift($store->data['tasks'], [
                'id' => 'task-'.(int) (microtime(true) * 1000),
                'code' => 'WOS-'.$num,
                'title' => $title,
                'description' => $request->input('description') ?: '',
                'projectId' => $request->input('projectId') ?: ($store->data['projects'][0]['id'] ?? null),
                'assigneeId' => $request->input('assigneeId') ?: ($store->data['currentUserId'] ?? null),
                'priority' => $request->input('priority') ?: 'Medium',
                'status' => $request->input('status') ?: 'To Do',
                'startDate' => $request->input('startDate') ?: $store->today(),
                'dueDate' => $request->input('dueDate') ?: now()->addDays(9)->toDateString(),
                'estimatedHours' => (float) ($request->input('estimatedHours') ?: 8),
                'loggedHours' => 0,
                'subtasks' => [],
                'comments' => [],
                'attachments' => [],
                'history' => [[
                    'action' => 'Created task',
                    'actorId' => $store->data['currentUserId'] ?? null,
                    'timestamp' => now()->format('Y-m-d H:i'),
                ]],
            ]);
            $store->logActivity($store->data['currentUserId'] ?? null, "Created task WOS-{$num}: {$title}", 'Tasks');
            $store->save();
        }

        return redirect($request->headers->get('referer') ?: '/tasks');
    }

    public function show(WorkOSStore $store, string $id)
    {
        $task = null;
        foreach ($store->data['tasks'] ?? [] as $t) {
            if (($t['id'] ?? null) === $id) {
                $task = $t;
                break;
            }
        }
        if (! $task) {
            return response()->view('errors.404', [
                'title' => 'Task Not Found',
                'breadcrumbs' => [['label' => 'Tasks'], ['label' => 'Not Found']],
            ], 404);
        }

        return view('tasks.show', [
            'title' => $task['code'].' — '.$task['title'],
            'breadcrumbs' => [['label' => 'Tasks', 'href' => '/tasks'], ['label' => $task['code']]],
            'task' => $task,
        ]);
    }

    public function update(Request $request, WorkOSStore $store, string $id)
    {
        $task = &$store->findRef('tasks', $id);
        if ($task !== null) {
            foreach (['status', 'priority', 'assigneeId', 'dueDate'] as $field) {
                if ($request->filled($field)) {
                    $task[$field] = $request->input($field);
                }
            }
            array_unshift($task['history'], [
                'action' => "Updated task ({$task['status']}, {$task['priority']})",
                'actorId' => $store->data['currentUserId'] ?? null,
                'timestamp' => now()->format('Y-m-d H:i'),
            ]);
            $store->logActivity($store->data['currentUserId'] ?? null, "Updated {$task['code']} status to {$task['status']}", 'Tasks');
            $store->save();
        }

        return redirect('/tasks/'.$id);
    }

    public function addSubtask(Request $request, WorkOSStore $store, string $id)
    {
        $task = &$store->findRef('tasks', $id);
        $title = trim((string) $request->input('title', ''));
        if ($task !== null && $title !== '') {
            $task['subtasks'][] = [
                'id' => 'st-'.(int) (microtime(true) * 1000),
                'title' => $title,
                'done' => false,
            ];
            $store->save();
        }

        return redirect('/tasks/'.$id);
    }

    public function toggleSubtask(WorkOSStore $store, string $id, string $subId)
    {
        $task = &$store->findRef('tasks', $id);
        if ($task !== null) {
            foreach ($task['subtasks'] as &$sub) {
                if (($sub['id'] ?? null) === $subId) {
                    $sub['done'] = ! ($sub['done'] ?? false);
                    break;
                }
            }
            unset($sub);
            $store->save();
        }

        return redirect('/tasks/'.$id);
    }

    public function addComment(Request $request, WorkOSStore $store, string $id)
    {
        $task = &$store->findRef('tasks', $id);
        $text = trim((string) $request->input('text', ''));
        if ($task !== null && $text !== '') {
            $task['comments'][] = [
                'id' => 'c-'.(int) (microtime(true) * 1000),
                'authorId' => $store->data['currentUserId'] ?? null,
                'text' => $text,
                'createdAt' => now()->format('Y-m-d H:i'),
            ];
            $store->logActivity($store->data['currentUserId'] ?? null, "Commented on {$task['code']}", 'Tasks');
            $store->save();
        }

        return redirect('/tasks/'.$id);
    }

    public function kanban(Request $request, WorkOSStore $store)
    {
        $projectFilter = $request->query('project', 'All');
        $columns = self::STATUSES;
        $filteredTasks = array_values(array_filter(
            $store->data['tasks'] ?? [],
            fn ($t) => $projectFilter === 'All' || ($t['projectId'] ?? null) === $projectFilter
        ));

        return view('tasks.kanban', [
            'title' => 'Kanban Board',
            'breadcrumbs' => [['label' => 'Work Management'], ['label' => 'Kanban Boards']],
            'columns' => $columns,
            'tasks' => $filteredTasks,
            'projectFilter' => $projectFilter,
        ]);
    }

    public function updateStatus(Request $request, WorkOSStore $store, string $id)
    {
        $status = $request->input('status');
        $task = &$store->findRef('tasks', $id);
        if ($task === null || ! in_array($status, self::STATUSES, true)) {
            return response()->json(['error' => 'Invalid task or status'], 400);
        }

        $prev = $task['status'] ?? '';
        $task['status'] = $status;
        array_unshift($task['history'], [
            'action' => "Moved from {$prev} to {$task['status']}",
            'actorId' => $store->data['currentUserId'] ?? null,
            'timestamp' => now()->format('Y-m-d H:i'),
        ]);
        $store->logActivity($store->data['currentUserId'] ?? null, "Moved {$task['code']} from {$prev} to {$task['status']}", 'Kanban');
        $store->save();

        return response()->json(['ok' => true, 'task' => $task]);
    }
}
