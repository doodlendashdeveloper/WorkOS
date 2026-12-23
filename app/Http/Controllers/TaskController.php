<?php

namespace App\Http\Controllers;

use App\Models\Organization\EmployeeProfile;
use App\Models\Projects\Project;
use App\Models\Tasks\Task;
use App\Models\Tasks\TaskStatus;
use App\Services\TaskService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function __construct(private TaskService $tasks) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Task::class);

        $user = $request->user();
        $profile = $user->employeeProfile;

        $query = Task::query()
            ->with(['status', 'project', 'assignees.user', 'timeEntries', 'subtasks'])
            ->whereHas('status')
            ->when(! $user->can('tasks.view-all'), function (Builder $q) use ($user, $profile) {
                $q->where(fn (Builder $w) => $w
                    ->where('creator_id', $profile?->id)
                    ->orWhereHas('assignees', fn ($a) => $a->where('employee_profiles.id', $profile?->id))
                    ->orWhereHas('project.manager', fn ($m) => $m->where('employee_profiles.user_id', $user->id)));
            });

        if ($q = trim((string) $request->query('q'))) {
            $query->where(fn (Builder $w) => $w
                ->where('title', 'like', "%{$q}%")
                ->orWhere('reference', 'like', "%{$q}%"));
        }
        if ($request->filled('status')) {
            $query->whereHas('status', fn ($s) => $s->where('name', $request->query('status')));
        }
        if ($request->filled('priority')) {
            $query->where('priority', $request->query('priority'));
        }
        if ($request->filled('project')) {
            $query->where('project_id', $request->query('project'));
        }
        if ($request->filled('assignee')) {
            $assignee = $request->query('assignee');
            $assignee === 'me'
                ? $query->whereHas('assignees', fn ($a) => $a->where('employee_profiles.id', $profile?->id))
                : $query->whereHas('assignees', fn ($a) => $a->where('employee_profiles.id', $assignee));
        }

        match ($request->query('sort', 'dueDate')) {
            'priority' => $query->orderByRaw("FIELD(priority, 'Critical', 'High', 'Medium', 'Low')"),
            'status' => $query->orderBy('status_id'),
            default => $query->orderByRaw('due_date IS NULL, due_date ASC'),
        };

        $assigneeMe = $request->query('assignee') === 'me';
        $tasks = $query->paginate(8)->withQueryString();

        return view('tasks.index', [
            'title' => $assigneeMe ? 'My Tasks' : 'Tasks',
            'breadcrumbs' => [
                ['label' => $assigneeMe ? 'Workspace' : 'Work Management'],
                ['label' => $assigneeMe ? 'My Tasks' : 'Tasks'],
            ],
            'tasks' => $tasks,
            'totalTasks' => $tasks->total(),
            'filters' => $request->only(['q', 'status', 'priority', 'project', 'assignee', 'sort']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Task::class);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:191'],
            'description' => ['nullable', 'string'],
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'milestone_id' => ['nullable', 'integer', 'exists:milestones,id'],
            'assignee_id' => ['nullable', 'integer', 'exists:employee_profiles,id'],
            'assignee_ids' => ['sometimes', 'array'],
            'assignee_ids.*' => ['nullable', 'integer', 'distinct', 'exists:employee_profiles,id'],
            'priority' => ['nullable', 'in:Low,Medium,High,Critical'],
            'status' => ['nullable', 'string', 'max:50'],
            'start_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date'],
            'estimated_hours' => ['nullable', 'numeric', 'min:0'],
        ]);

        if (! empty($data['project_id'])) {
            $project = Project::findOrFail($data['project_id']);
            $this->authorize('view', $project);
        }
        if (array_key_exists('assignee_ids', $data) || array_key_exists('assignee_id', $data)) {
            abort_unless($request->user()->can('tasks.assign'), 403);
        }

        $this->tasks->create($data, $request->user());

        return redirect($request->headers->get('referer') ?: '/tasks')->with('success', 'Task created.');
    }

    public function show(Task $task): View
    {
        $this->authorize('view', $task);

        $task->load([
            'status', 'project', 'milestone', 'creator.user', 'reviewer.user',
            'assignees.user', 'subtasks.assignee.user', 'comments.author.user',
            'attachments.uploadedBy.user', 'timeEntries', 'activities.actor',
        ]);

        return view('tasks.show', [
            'title' => $task->reference.' — '.$task->title,
            'breadcrumbs' => [['label' => 'Tasks', 'href' => '/tasks'], ['label' => $task->reference]],
            'task' => $task,
            'statuses' => TaskStatus::orderBy('position')->get(),
            'priorities' => ['Low', 'Medium', 'High', 'Critical'],
        ]);
    }

    public function edit(Task $task): View
    {
        $this->authorize('update', $task);

        $task->load(['status', 'project', 'milestone', 'assignees.user']);

        return view('tasks.form', [
            'title' => 'Edit '.$task->reference,
            'breadcrumbs' => [
                ['label' => 'Tasks', 'href' => '/tasks'],
                ['label' => $task->reference, 'href' => route('tasks.show', $task)],
                ['label' => 'Edit'],
            ],
            'task' => $task,
            'statuses' => TaskStatus::orderBy('position')->get(),
            'priorities' => ['Low', 'Medium', 'High', 'Critical'],
            'milestones' => \App\Models\Projects\Milestone::orderBy('title')->get(['id', 'title', 'project_id']),
        ]);
    }

    public function update(Request $request, Task $task): RedirectResponse
    {
        $this->authorize('update', $task);

        $data = $request->validate([
            'title' => ['sometimes', 'string', 'max:191'],
            'description' => ['nullable', 'string'],
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'milestone_id' => ['nullable', 'integer', 'exists:milestones,id'],
            'priority' => ['nullable', 'in:Low,Medium,High,Critical'],
            'status' => ['nullable', 'string', 'max:50'],
            'assignee_id' => ['nullable', 'integer', 'exists:employee_profiles,id'],
            'assignee_ids' => ['sometimes', 'array'],
            'assignee_ids.*' => ['nullable', 'integer', 'distinct', 'exists:employee_profiles,id'],
            'start_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date'],
            'estimated_hours' => ['nullable', 'numeric', 'min:0'],
        ]);

        if (! empty($data['project_id'])) {
            $project = Project::findOrFail($data['project_id']);
            $this->authorize('view', $project);
        }
        if (array_key_exists('assignee_ids', $data) || array_key_exists('assignee_id', $data)) {
            $this->authorize('assign', $task);
        }

        $this->tasks->update($task, $data, $request->user());

        return redirect('/tasks/'.$task->id)->with('success', 'Task updated.');
    }

    public function destroy(Request $request, Task $task): RedirectResponse
    {
        $this->authorize('delete', $task);

        $this->tasks->destroy($task, $request->user());

        return redirect('/tasks')->with('success', 'Task deleted.');
    }

    public function addSubtask(Request $request, Task $task): RedirectResponse
    {
        $this->authorize('update', $task);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:191'],
            'assignee_id' => ['nullable', 'integer', 'exists:employee_profiles,id'],
        ]);

        $this->tasks->addSubtask($task, $data['title'], $data['assignee_id'] ?? null, $request->user());

        return redirect('/tasks/'.$task->id);
    }

    public function toggleSubtask(Request $request, Task $task, int $subtask): RedirectResponse
    {
        $this->authorize('update', $task);

        $subtask = $task->subtasks()->findOrFail($subtask);
        $this->tasks->toggleSubtask($subtask, $request->user());

        return redirect('/tasks/'.$task->id);
    }

    public function addComment(Request $request, Task $task): RedirectResponse
    {
        $this->authorize('update', $task);

        $data = $request->validate(['body' => ['required', 'string', 'max:5000']]);

        $this->tasks->addComment($task, $data['body'], $request->user());

        return redirect('/tasks/'.$task->id);
    }

    public function kanban(Request $request): View
    {
        $this->authorize('viewAny', Task::class);

        $projectFilter = $request->query('project');
        $user = $request->user();
        $profileId = $user->employeeProfile?->id;

        $tasks = Task::query()
            ->with(['status', 'project', 'assignees.user', 'timeEntries'])
            ->withCount('subtasks')
            ->whereHas('status')
            ->when($projectFilter, fn ($q) => $q->where('project_id', $projectFilter))
            ->when(! $user->hasAnyRole(['Super Admin', 'Management', 'HR', 'Department Head', 'Project Manager', 'Team Lead']), function ($q) use ($profileId, $user) {
                $q->where(fn (Builder $w) => $w
                    ->whereIn('project_id', Project::visibleTo($user)->select('id'))
                    ->when($profileId, fn ($x) => $x->orWhereHas('assignees', fn ($a) => $a->where('employee_profiles.id', $profileId))));
            })
            ->orderBy('board_position')
            ->orderBy('due_date')
            ->get()
            ->groupBy('status_id');

        return view('tasks.kanban', [
            'title' => 'Kanban Board',
            'breadcrumbs' => [['label' => 'Work Management'], ['label' => 'Kanban Boards']],
            'columns' => TaskStatus::orderBy('position')->get(),
            'tasksByStatus' => $tasks,
            'projectFilter' => $projectFilter ?: 'All',
            'kanbanProjects' => Project::visibleTo($user)->orderBy('name')->get(['id', 'name', 'code']),
        ]);
    }

    public function updateStatus(Request $request, Task $task): JsonResponse
    {
        $this->authorize('update', $task);

        $data = $request->validate(['status' => ['required', 'string', 'max:50']]);

        $updated = $this->tasks->changeStatus($task, $data['status'], $request->user());
        $updated->load('status', 'assignees.user', 'project');

        return response()->json([
            'ok' => true,
            'task' => [
                'id' => $updated->id,
                'status' => $updated->status?->name,
            ],
        ]);
    }
}
