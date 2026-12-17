<?php

namespace App\Http\Controllers;

use App\Models\Organization\EmployeeProfile;
use App\Models\Projects\Milestone;
use App\Models\Projects\Project;
use App\Services\MilestoneService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MilestoneController extends Controller
{
    public function __construct(private MilestoneService $milestones) {}

    public function index(): View
    {
        $this->authorize('viewAny', Milestone::class);

        $milestones = Milestone::with(['project', 'owner.user'])
            ->withCount('tasks')
            ->orderBy('project_id')
            ->orderBy('position')
            ->orderBy('id')
            ->get();

        return view('projects.milestones', [
            'title' => 'Milestones',
            'breadcrumbs' => [['label' => 'Work Management'], ['label' => 'Milestones']],
            'milestones' => $milestones,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Milestone::class);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:191'],
            'project_id' => ['required', 'integer', 'exists:projects,id'],
            'owner_id' => ['nullable', 'integer', 'exists:employee_profiles,id'],
            'description' => ['nullable', 'string'],
            'start_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date'],
            'return_to_project' => ['nullable', 'boolean'],
        ]);

        $project = Project::findOrFail($data['project_id']);
        $this->authorize('view', $project);
        $this->milestones->create($data, $request->user());

        $destination = $request->boolean('return_to_project')
            ? route('projects.show', ['project' => $project, 'tab' => 'milestones'])
            : '/milestones';

        return redirect($destination)->with('success', 'Milestone created.');
    }

    public function edit(Milestone $milestone, Request $request): View
    {
        $this->authorize('update', $milestone);

        $milestone->load(['project', 'owner.user']);

        return view('projects.milestone-form', [
            'title' => 'Edit '.$milestone->title,
            'breadcrumbs' => [
                ['label' => 'Milestones', 'href' => '/milestones'],
                ['label' => $milestone->project?->code ?? 'Project'],
                ['label' => 'Edit'],
            ],
            'milestone' => $milestone,
            'employees' => EmployeeProfile::with('user')->orderBy('employee_code')->get(),
            'statuses' => ['Pending', 'In Progress', 'Completed'],
            'returnToProject' => $request->boolean('return_to_project'),
        ]);
    }

    public function update(Request $request, Milestone $milestone): RedirectResponse
    {
        $this->authorize('update', $milestone);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:191'],
            'owner_id' => ['nullable', 'integer', 'exists:employee_profiles,id'],
            'description' => ['nullable', 'string'],
            'start_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date'],
            'status' => ['required', 'in:Pending,In Progress,Completed'],
            'return_to_project' => ['nullable', 'boolean'],
        ]);

        $this->milestones->update($milestone, $data, $request->user());

        $destination = $request->boolean('return_to_project')
            ? route('projects.show', ['project' => $milestone->project_id, 'tab' => 'milestones'])
            : '/milestones';

        return redirect($destination)->with('success', 'Milestone updated.');
    }

    public function destroy(Request $request, Milestone $milestone): RedirectResponse
    {
        $this->authorize('delete', $milestone);

        $projectId = $milestone->project_id;
        $this->milestones->delete($milestone, $request->user());

        $destination = $request->boolean('return_to_project')
            ? route('projects.show', ['project' => $projectId, 'tab' => 'milestones'])
            : '/milestones';

        return redirect($destination)->with('success', 'Milestone deleted.');
    }

    public function toggle(Milestone $milestone, Request $request): RedirectResponse
    {
        $this->authorize('update', $milestone);

        $this->milestones->toggle($milestone, $request->user());

        return redirect('/milestones');
    }
}
