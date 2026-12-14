<?php

namespace App\Http\Controllers;

use App\Models\Organization\Department;
use App\Models\Projects\Project;
use App\Models\Tasks\Task;
use App\Services\ProjectService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
            ->with(['employees.user']);

        if ($q = trim((string) $request->query('q'))) {
            $query->where(fn (Builder $w) => $w
                ->where('name', 'like', "%{$q}%")
                ->orWhere('code', 'like', "%{$q}%")
                ->orWhereHas('department', fn ($d) => $d->where('name', 'like', "%{$q}%")));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }
        if ($request->filled('priority')) {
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
            'code' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'manager_id' => ['nullable', 'integer', 'exists:employee_profiles,id'],
            'priority' => ['nullable', 'in:Low,Medium,High,Critical'],
            'start_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date'],
            'target_date' => ['nullable', 'date'],
            'budget' => ['nullable', 'numeric', 'min:0'],
        ]);

        if (! isset($data['target_date']) && isset($data['due_date'])) {
            $data['target_date'] = $data['due_date'];
        }
        unset($data['due_date']);

        $this->projects->create($data, $request->user());

        return redirect('/projects')->with('success', 'Project created.');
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
        $projectMilestones = $project->milestones()->with(['owner.user'])->orderBy('position')->get();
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
}
