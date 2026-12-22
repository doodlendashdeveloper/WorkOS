<?php

namespace App\Http\Controllers;

use App\Models\Organization\Department;
use App\Models\Organization\EmployeeProfile;
use App\Models\Projects\Project;
use App\Models\Tasks\Task;
use App\Services\ProjectService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function __construct(private ProjectService $projects) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Project::class);

        $query = Project::query()
            ->with(['manager.user', 'department'])
            ->withCount(['tasks', 'milestones'])
            ->with(['employees.user'])
            ->visibleTo($request->user());

        if ($q = trim((string) $request->query('q'))) {
            $query->where(fn (Builder $w) => $w
                ->where('name', 'like', "%{$q}%")
                ->orWhere('code', 'like', "%{$q}%")
                ->orWhereHas('department', fn ($d) => $d->where('name', 'like', "%{$q}%")));
        }
        if ($request->filled('status') && $request->query('status') !== 'All') {
            $query->where('status', $request->query('status'));
        }
        if ($request->filled('priority') && $request->query('priority') !== 'All') {
            $query->where('priority', $request->query('priority'));
        }

        $viewMode = $request->query('view') === 'table' ? 'table' : 'grid';
        $projects = $query->latest()->paginate(12)->withQueryString();

        return view('projects.index', [
            'title' => 'Projects',
            'breadcrumbs' => [['label' => 'Work Management'], ['label' => 'Projects']],
            'projects' => $projects,
            'filters' => [
                'q' => $request->query('q', ''),
                'status' => $request->query('status', 'All'),
                'priority' => $request->query('priority', 'All'),
                'view' => $viewMode,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Project::class);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:191'],
            'code' => ['nullable', 'string', 'max:50', 'unique:projects,code'],
            'description' => ['nullable', 'string'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'manager_id' => ['nullable', 'integer', 'exists:employee_profiles,id'],
            'member_ids' => ['nullable', 'array'],
            'member_ids.*' => ['nullable', 'integer', 'distinct', 'exists:employee_profiles,id'],
            'priority' => ['nullable', 'in:Low,Medium,High,Critical'],
            'status' => ['nullable', 'in:'.implode(',', Project::BOARD_STATUSES)],
            'start_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date'],
            'target_date' => ['nullable', 'date'],
            'budget' => ['nullable', 'numeric', 'min:0'],
        ]);

        if (array_key_exists('manager_id', $data) || array_key_exists('member_ids', $data)) {
            abort_unless($request->user()->canAny(['projects.assign-members', 'projects.manage-members']), 403);
        }

        if (! isset($data['target_date']) && isset($data['due_date'])) {
            $data['target_date'] = $data['due_date'];
        }
        unset($data['due_date']);

        $this->projects->create($data, $request->user());

        return redirect('/projects')->with('success', 'Project created.');
    }

    public function edit(Project $project): View
    {
        $this->authorize('update', $project);

        $project->load(['manager.user', 'employees']);

        return view('projects.form', [
            'title' => 'Edit '.$project->name,
            'breadcrumbs' => [
                ['label' => 'Projects', 'href' => '/projects'],
                ['label' => $project->name, 'href' => route('projects.show', $project)],
                ['label' => 'Edit'],
            ],
            'project' => $project,
            'departments' => Department::orderBy('name')->get(['id', 'name']),
            'employees' => EmployeeProfile::with('user')->orderBy('employee_code')->get(),
            'priorities' => ['Low', 'Medium', 'High', 'Critical'],
            'statuses' => Project::BOARD_STATUSES,
        ]);
    }

    public function update(Request $request, Project $project): RedirectResponse
    {
        $this->authorize('update', $project);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:191'],
            'code' => ['required', 'string', 'max:50', Rule::unique('projects', 'code')->ignore($project->id)],
            'description' => ['nullable', 'string'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'manager_id' => ['sometimes', 'nullable', 'integer', 'exists:employee_profiles,id'],
            'member_ids' => ['sometimes', 'nullable', 'array'],
            'member_ids.*' => ['nullable', 'integer', 'distinct', 'exists:employee_profiles,id'],
            'priority' => ['required', 'in:Low,Medium,High,Critical'],
            'status' => ['required', 'in:'.implode(',', Project::BOARD_STATUSES)],
            'start_date' => ['nullable', 'date'],
            'target_date' => ['nullable', 'date'],
            'budget' => ['nullable', 'numeric', 'min:0'],
            'progress' => ['nullable', 'numeric', 'between:0,100'],
        ]);

        if (array_key_exists('manager_id', $data) || array_key_exists('member_ids', $data)) {
            $this->authorize('manageMembers', $project);
        }

        $this->projects->update($project, $data, $request->user());

        return redirect()->route('projects.show', $project)->with('success', 'Project updated.');
    }

    public function destroy(Project $project): RedirectResponse
    {
        $this->authorize('delete', $project);

        $project->delete();

        return redirect('/projects')->with('success', 'Project deleted.');
    }

    public function show(Project $project, Request $request): View
    {
        $this->authorize('view', $project);

        $project->load(['manager.user', 'department', 'employees.user', 'employees.designation', 'teams']);

        $tab = $request->query('tab', 'overview');
        $projectTasks = $project->tasks()
            ->with(['status', 'project', 'assignees.user', 'timeEntries'])
            ->withCount('subtasks')
            ->latest()
            ->get();
        $projectMilestones = $project->milestones()
            ->with(['owner.user'])
            ->orderBy('position')
            ->orderBy('id')
            ->get();
        $projectFiles = $project->files()->with('uploadedBy.user')->latest()->limit(8)->get();
        $projectEvents = $project->calendarEvents()->latest('start_at')->limit(10)->get();
        $projectActivity = \App\Models\ActivityTimeline\ActivityLog::with('actor')
            ->where('subject_type', Project::class)->where('subject_id', $project->id)
            ->latest('created_at')->limit(8)->get();

        return view('projects.show', [
            'title' => $project->name,
            'breadcrumbs' => [['label' => 'Projects', 'href' => '/projects'], ['label' => $project->code]],
            'project' => $project,
            'tab' => $tab,
            'projectTasks' => $projectTasks,
            'projectMilestones' => $projectMilestones,
            'projectFiles' => $projectFiles,
            'projectEvents' => $projectEvents,
            'projectActivity' => $projectActivity,
            'kanbanColumns' => \App\Models\Tasks\TaskStatus::orderBy('position')->get(),
        ]);
    }

    /**
     * Global Projects Kanban — lifecycle board across all projects.
     * Independent from the per-project task board (tasks.kanban / project?tab=kanban).
     */
    public function board(Request $request): View
    {
        $this->authorize('viewAny', Project::class);

        $query = Project::query()
            ->with(['manager.user', 'department', 'employees.user'])
            ->visibleTo($request->user())
            ->withCount([
                'tasks',
                'files',
                'tasks as completed_tasks_count' => fn ($q) => $q->whereHas('status', fn ($s) => $s->where('is_closed', true)),
            ]);

        if ($q = trim((string) $request->query('q'))) {
            $query->where(fn (Builder $w) => $w
                ->where('name', 'like', "%{$q}%")
                ->orWhere('code', 'like', "%{$q}%"));
        }
        if ($request->filled('manager_id')) {
            $query->where('manager_id', $request->query('manager_id'));
        }
        if ($request->filled('department_id')) {
            $query->where('department_id', $request->query('department_id'));
        }
        if ($request->filled('priority')) {
            $query->where('priority', $request->query('priority'));
        }

        // Reference sort options: recently added / name asc / name desc / last month / last 7 days.
        match ($request->query('sort')) {
            'name_asc' => $query->orderBy('name'),
            'name_desc' => $query->orderByDesc('name'),
            'last_month' => $query->where('created_at', '>=', now()->subMonth()),
            'last_7_days' => $query->where('created_at', '>=', now()->subDays(7)),
            default => $query->latest(),
        };

        $projects = $query->get();

        // Status filter applies to the visual board column.
        if (($statusFilter = $request->query('status')) && $statusFilter !== 'All' && in_array($statusFilter, Project::BOARD_COLUMNS, true)) {
            $projects = $projects->filter(fn (Project $p) => $p->boardColumn() === $statusFilter)->values();
        }

        // Group into the four visual kanban columns.
        $columns = collect(Project::BOARD_COLUMNS)->mapWithKeys(fn ($s) => [$s => collect()]);
        foreach ($projects as $p) {
            $columns[$p->boardColumn()]->push($p);
        }

        $pendingCount = $projects->filter(fn (Project $p) => ! in_array($p->boardStatus(), ['Completed', 'Cancelled'], true))->count();
        $completedCount = $projects->count() - $pendingCount;

        return view('projects.board', [
            'title' => 'Kanban View',
            'breadcrumbs' => [['label' => 'Home', 'href' => '/'], ['label' => 'Projects', 'href' => '/projects'], ['label' => 'Kanban View']],
            'columns' => $columns,
            'totalProjects' => $projects->count(),
            'pendingProjects' => $pendingCount,
            'completedProjects' => $completedCount,
            'managers' => \App\Models\Organization\EmployeeProfile::whereNotNull('user_id')->with('user')->orderBy('employee_code')->get(['id', 'user_id', 'employee_code']),
            'departments' => Department::orderBy('name')->get(['id', 'name']),
            'filters' => [
                'q' => $request->query('q', ''),
                'manager_id' => $request->query('manager_id', ''),
                'department_id' => $request->query('department_id', ''),
                'priority' => $request->query('priority', 'All'),
                'status' => $request->query('status', 'All'),
                'sort' => $request->query('sort', 'recent'),
            ],
        ]);
    }

    /**
     * Drag-and-drop endpoint: persist a project's lifecycle status.
     * Independent from task status changes (api.tasks.status).
     */
    public function updateBoardStatus(Request $request, Project $project): \Illuminate\Http\JsonResponse
    {
        $this->authorize('update', $project);

        $data = $request->validate([
            'status' => ['required', 'string', 'in:'.implode(',', Project::BOARD_STATUSES)],
        ]);

        $newStatus = $data['status'];

        if ($project->status !== $newStatus) {
            \Illuminate\Support\Facades\DB::transaction(function () use ($project, $newStatus, $request) {
                $previous = $project->status;
                $project->forceFill(['status' => $newStatus])->save();

                \App\Models\ActivityTimeline\ActivityLog::create([
                    'actor_id' => $request->user()->id,
                    'event_type' => 'project.status_changed',
                    'subject_type' => Project::class,
                    'subject_id' => $project->id,
                    'description' => "Changed project status from {$previous} to {$newStatus}",
                    'metadata' => ['previous_status' => $previous, 'new_status' => $newStatus],
                    'ip_address' => $request->ip(),
                    'created_at' => now(),
                ]);
            });
        }

        return response()->json([
            'ok' => true,
            'status' => $newStatus,
            'board_status' => $project->boardStatus(),
        ]);
    }
}
