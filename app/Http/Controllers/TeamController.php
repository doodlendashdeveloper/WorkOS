<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTeamRequest;
use App\Http\Requests\UpdateTeamRequest;
use App\Models\Organization\Department;
use App\Models\Organization\EmployeeProfile;
use App\Models\Organization\Team;
use App\Services\TeamService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TeamController extends Controller
{
    public function __construct(private TeamService $teams) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Team::class);

        $query = Team::query()
            ->with(['department', 'lead.user'])
            ->withCount('members');

        if ($q = trim((string) $request->query('q'))) {
            $query->where(fn (Builder $w) => $w->where('name', 'like', "%{$q}%")->orWhere('code', 'like', "%{$q}%"));
        }
        if ($request->filled('department_id')) {
            $query->where('department_id', $request->query('department_id'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }
        if ($request->filled('leadless') && $request->query('leadless') === '1') {
            $query->whereNull('lead_id');
        }

        match ($request->query('sort', 'name')) {
            'department' => $query->join('departments', 'departments.id', '=', 'teams.department_id')->orderBy('departments.name')->select('teams.*'),
            'created' => $query->latest(),
            'members' => $query->orderByDesc('members_count'),
            default => $query->orderBy('name'),
        };

        return view('teams.index', [
            'title' => 'Teams',
            'breadcrumbs' => [['label' => 'People Management'], ['label' => 'Departments & Teams']],
            'teams' => $query->paginate(12)->withQueryString(),
            'departments' => Department::orderBy('name')->get(),
            'stats' => [
                'total' => Team::count(),
                'active' => Team::where('status', 'active')->count(),
                'inactive' => Team::where('status', 'inactive')->count(),
                'members' => \App\Models\Organization\TeamMember::count(),
                'leadless' => Team::whereNull('lead_id')->count(),
                'byDepartment' => Team::join('departments', 'departments.id', '=', 'teams.department_id')
                    ->selectRaw('departments.name, count(*) as c')->groupBy('departments.name')->orderByDesc('c')->limit(6)->pluck('c', 'name'),
            ],
            'filters' => $request->only(['q', 'department_id', 'status', 'leadless', 'sort']),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Team::class);

        return view('teams.form', $this->formData(null) + [
            'title' => 'New Team',
            'breadcrumbs' => [['label' => 'Teams', 'href' => '/teams'], ['label' => 'New Team']],
        ]);
    }

    public function store(StoreTeamRequest $request): RedirectResponse
    {
        $team = $this->teams->create($request->validated(), $request->input('members', []), $request->user());

        return redirect()->route('teams.show', $team)->with('success', 'Team created.');
    }

    public function show(Team $team): View
    {
        $this->authorize('view', $team);

        $team->load(['department', 'lead.user']);

        return view('teams.show', [
            'title' => $team->name,
            'breadcrumbs' => [['label' => 'Teams', 'href' => '/teams'], ['label' => $team->name]],
            'team' => $team,
            'members' => $team->employees()->with(['user', 'designation'])->orderBy('employee_code')->paginate(15, ['*'], 'mem_page'),
            'summary' => [
                'members' => $team->members()->count(),
                'leads' => $team->members()->where('role', 'lead')->count(),
            ],
        ]);
    }

    public function edit(Team $team): View
    {
        $this->authorize('update', $team);

        $data = $this->formData($team);
        $data['memberIds'] = $team->employees()->pluck('employee_profiles.id')->all();

        return view('teams.form', $data + [
            'title' => 'Edit '.$team->name,
            'breadcrumbs' => [['label' => 'Teams', 'href' => '/teams'], ['label' => $team->name, 'href' => route('teams.show', $team)], ['label' => 'Edit']],
        ]);
    }

    public function update(UpdateTeamRequest $request, Team $team): RedirectResponse
    {
        // Lead changes require the assign-lead permission specifically.
        if ((int) $request->input('lead_id') !== (int) $team->lead_id) {
            $this->authorize('assignLead', $team);
        }

        try {
            $this->teams->update(
                $team,
                $request->validated(),
                $request->input('members', []),
                $request->input('remove_members', []),
                $request->user()
            );
        } catch (\DomainException $e) {
            return back()->withErrors(['department_id' => $e->getMessage()])->withInput();
        }

        return redirect()->route('teams.show', $team)->with('success', 'Team updated.');
    }

    public function addMember(Request $request, Team $team): RedirectResponse
    {
        $this->authorize('manageMembers', $team);

        $data = $request->validate(['employee_id' => ['required', 'integer', 'exists:employee_profiles,id']]);
        $this->teams->addMember($team, $data['employee_id'], $request->user());

        return back()->with('success', 'Member added.');
    }

    public function removeMember(Request $request, Team $team, int $employee): RedirectResponse
    {
        $this->authorize('manageMembers', $team);

        $this->teams->removeMember($team, $employee, $request->user());

        return back()->with('success', 'Member removed.');
    }

    /** JSON endpoint for dependent dropdowns (department → employees). */
    public function employeesByDepartment(Department $department): JsonResponse
    {
        $this->authorize('viewAny', Team::class);

        $employees = EmployeeProfile::with('user')
            ->where('department_id', $department->id)
            ->where('employment_status', 'active')
            ->orderBy('employee_code')
            ->get(['id', 'employee_code', 'user_id'])
            ->map(fn ($e) => ['id' => $e->id, 'label' => ($e->user?->name ?? $e->employee_code).' ('.$e->employee_code.')']);

        return response()->json(['employees' => $employees]);
    }

    private function formData(?Team $team): array
    {
        $deptId = $team?->department_id;
        $employees = EmployeeProfile::with('user')
            ->where('employment_status', 'active')
            ->when($deptId, fn ($q) => $q->where('department_id', $deptId))
            ->orderBy('employee_code')
            ->get();

        return [
            'team' => $team,
            'departments' => Department::where('status', 'active')->orderBy('name')->get(),
            'employees' => $employees,
            'allEmployees' => EmployeeProfile::with('user')->where('employment_status', 'active')->orderBy('employee_code')->get(),
            'statuses' => ['active' => 'Active', 'inactive' => 'Inactive'],
        ];
    }
}
