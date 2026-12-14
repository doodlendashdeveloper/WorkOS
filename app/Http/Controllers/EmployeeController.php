<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEmployeeRequest;
use App\Http\Requests\UpdateEmployeeRequest;
use App\Models\Organization\Department;
use App\Models\Organization\Designation;
use App\Models\Organization\EmployeeProfile;
use App\Models\Organization\Team;
use App\Models\Organization\WorkSchedule;
use App\Services\EmployeeService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function __construct(private EmployeeService $employees) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', EmployeeProfile::class);

        $query = $this->scopedQuery($request->user())
            ->with(['user', 'department', 'designation', 'team', 'workSchedule']);

        // Search: name / employee code / email / phone
        if ($q = trim((string) $request->query('q'))) {
            $query->where(function (Builder $q2) use ($q) {
                $q2->where('employee_code', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%"));
            });
        }

        foreach (['department_id' => 'department_id', 'team_id' => 'team_id', 'designation_id' => 'designation_id', 'employment_status' => 'employment_status'] as $param => $column) {
            if ($request->filled($param)) {
                $query->where($column, $request->query($param));
            }
        }

        if ($request->filled('joined_from')) {
            $query->whereDate('joining_date', '>=', $request->query('joined_from'));
        }
        if ($request->filled('joined_to')) {
            $query->whereDate('joining_date', '<=', $request->query('joined_to'));
        }

        $sort = $request->query('sort', 'name');
        if (in_array($sort, ['name', 'name_desc'], true)) {
            $query->join('users', 'users.id', '=', 'employee_profiles.user_id')
                ->orderBy('users.name', $sort === 'name_desc' ? 'desc' : 'asc')
                ->select('employee_profiles.*');
        } else {
            $query->orderBy(match ($sort) {
                'employee_code' => 'employee_code',
                'joining_date' => 'joining_date',
                'employment_status' => 'employment_status',
                default => 'employee_code',
            }, $sort === 'joining_date' ? 'desc' : 'asc');
        }

        $employees = $query->paginate(15)->withQueryString();

        $statsQuery = $this->scopedQuery($request->user());

        return view('employees.index', [
            'title' => 'Employees',
            'breadcrumbs' => [['label' => 'People Management'], ['label' => 'Employees']],
            'employees' => $employees,
            'stats' => [
                'total' => (clone $statsQuery)->count(),
                'active' => (clone $statsQuery)->where('employment_status', 'active')->count(),
                'inactive' => (clone $statsQuery)->whereIn('employment_status', ['inactive', 'terminated'])->count(),
                'byDepartment' => (clone $statsQuery)->join('departments', 'departments.id', '=', 'employee_profiles.department_id')
                    ->selectRaw('departments.name, count(*) as c')->groupBy('departments.name')->orderByDesc('c')->limit(6)->pluck('c', 'name'),
                'byStatus' => (clone $statsQuery)->selectRaw('employment_status, count(*) as c')->groupBy('employment_status')->pluck('c', 'employment_status'),
                'recent' => (clone $statsQuery)->with('user')->latest('joining_date')->limit(5)->get(),
            ],
            'departments' => Department::orderBy('name')->get(),
            'teams' => Team::orderBy('name')->get(),
            'designations' => Designation::orderBy('name')->get(),
            'statuses' => ['active' => 'Active', 'on_leave' => 'On Leave', 'inactive' => 'Inactive', 'terminated' => 'Terminated'],
            'filters' => $request->only(['q', 'department_id', 'team_id', 'designation_id', 'employment_status', 'joined_from', 'joined_to', 'sort']),
            'imageUrl' => fn (EmployeeProfile $e) => $this->employees->imageUrl($e),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', EmployeeProfile::class);

        return view('employees.form', $this->formData(null) + [
            'title' => 'New Employee',
            'breadcrumbs' => [['label' => 'Employees', 'href' => '/employees'], ['label' => 'New Employee']],
        ]);
    }

    public function store(StoreEmployeeRequest $request): RedirectResponse
    {
        $employee = $this->employees->create($request->validated(), $request->user());

        return redirect()->route('employees.show', $employee)
            ->with('success', "Employee {$employee->employee_code} created.");
    }

    public function edit(EmployeeProfile $employee): View
    {
        $this->authorize('update', $employee);

        return view('employees.form', $this->formData($employee) + [
            'title' => 'Edit '.$employee->employee_code,
            'breadcrumbs' => [['label' => 'Employees', 'href' => '/employees'], ['label' => $employee->employee_code, 'href' => route('employees.show', $employee)], ['label' => 'Edit']],
        ]);
    }

    public function update(UpdateEmployeeRequest $request, EmployeeProfile $employee): RedirectResponse
    {
        $this->employees->update($employee, $request->validated(), $request->user());

        return redirect()->route('employees.show', $employee)->with('success', 'Employee updated.');
    }

    public function updateStatus(Request $request, EmployeeProfile $employee): RedirectResponse
    {
        $this->authorize('update', $employee);

        $data = $request->validate(['employment_status' => ['required', 'in:active,inactive,on_leave,terminated']]);

        $this->employees->updateStatus($employee, $data['employment_status'], $request->user());

        return back()->with('success', 'Status updated to '.ucfirst(str_replace('_', ' ', $data['employment_status'])).'.');
    }

    public function show(Request $request, EmployeeProfile $employee): View
    {
        $this->authorize('view', $employee);

        $employee->load(['user', 'department', 'designation', 'team', 'reportingManager.user', 'workSchedule', 'projects.product']);

        return view('employees.show', [
            'title' => $employee->user?->name ?? $employee->employee_code,
            'breadcrumbs' => [['label' => 'Employees', 'href' => '/employees'], ['label' => $employee->employee_code]],
            'employee' => $employee,
            'imageUrl' => $this->employees->imageUrl($employee),
        ]);
    }

    /** Dropdown data + old-input-friendly defaults for the form view. */
    private function formData(?EmployeeProfile $employee): array
    {
        $emp = $employee;

        return [
            'employee' => $emp,
            'departments' => Department::orderBy('name')->get(),
            'designations' => Designation::orderBy('name')->get(),
            'teams' => Team::with('department')->orderBy('name')->get(),
            'schedules' => WorkSchedule::orderBy('name')->get(),
            'managers' => EmployeeProfile::with('user')->where('employment_status', 'active')
                ->when($emp, fn ($q) => $q->where('id', '!=', $emp->id))
                ->orderBy('id')->get(),
            'statuses' => ['active' => 'Active', 'on_leave' => 'On Leave', 'inactive' => 'Inactive', 'terminated' => 'Terminated'],
        ];
    }

    /**
     * Row-level scoping mirroring EmployeeProfilePolicy:
     * dept heads → own department, team leads → own teams,
     * PMs → projects they manage/belong to, employees → self.
     */
    private function scopedQuery(\App\Models\User $user): Builder
    {
        $q = EmployeeProfile::query();
        $profile = $user->employeeProfile;

        if ($user->hasAnyRole(['Super Admin', 'Management', 'HR'])) {
            return $q;
        }

        if (! $profile) {
            return $q->whereRaw('1 = 0');
        }

        if ($user->hasRole('Department Head')) {
            $deptIds = Department::where('head_id', $profile->id)->pluck('id')
                ->push($profile->department_id)->filter()->unique();

            return $q->whereIn('department_id', $deptIds);
        }

        if ($user->hasRole('Team Lead')) {
            return $q->whereHas('teams', fn ($t) => $t->where('teams.lead_id', $profile->id))
                ->orWhere('employee_profiles.id', $profile->id);
        }

        if ($user->hasRole('Project Manager')) {
            return $q->whereHas('projects', fn ($p) => $p->where('manager_id', $profile->id))
                ->orWhereHas('projects.members', fn ($m) => $m->where('employee_id', $profile->id))
                ->orWhere('employee_profiles.id', $profile->id);
        }

        // Plain employee: own record only.
        return $q->where('employee_profiles.id', $profile->id);
    }
}
