<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDepartmentRequest;
use App\Http\Requests\UpdateDepartmentRequest;
use App\Models\Organization\Department;
use App\Models\Organization\EmployeeProfile;
use App\Services\DepartmentService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DepartmentController extends Controller
{
    public function __construct(private DepartmentService $departments) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Department::class);

        $query = Department::query()->with('head.user')->withCount(['employees', 'teams']);

        if ($q = trim((string) $request->query('q'))) {
            $query->where(fn (Builder $w) => $w->where('name', 'like', "%{$q}%")->orWhere('code', 'like', "%{$q}%"));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        match ($request->query('sort', 'name')) {
            'employees' => $query->withCount('employees')->orderByDesc('employees_count'),
            'created' => $query->latest(),
            default => $query->orderBy('name'),
        };

        $departments = $query->paginate(12)->withQueryString();

        return view('departments.index', [
            'title' => 'Departments',
            'breadcrumbs' => [['label' => 'People Management'], ['label' => 'Departments & Teams']],
            'departments' => $departments,
            'stats' => [
                'total' => Department::count(),
                'active' => Department::where('status', 'active')->count(),
                'inactive' => Department::where('status', 'inactive')->count(),
                'employees' => EmployeeProfile::count(),
                'teams' => \App\Models\Organization\Team::count(),
                'headless' => Department::whereNull('head_id')->orWhere('head_id', 0)->count(),
            ],
            'filters' => $request->only(['q', 'status', 'sort']),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Department::class);

        return view('departments.form', $this->formData(null) + [
            'title' => 'New Department',
            'breadcrumbs' => [['label' => 'Departments', 'href' => '/departments'], ['label' => 'New Department']],
        ]);
    }

    public function store(StoreDepartmentRequest $request): RedirectResponse
    {
        $dept = $this->departments->create($request->validated(), $request->user());

        return redirect()->route('departments.show', $dept)->with('success', 'Department created.');
    }

    public function show(Department $department): View
    {
        $this->authorize('view', $department);

        $department->load(['head.user', 'designations']);

        return view('departments.show', [
            'title' => $department->name,
            'breadcrumbs' => [['label' => 'Departments', 'href' => '/departments'], ['label' => $department->name]],
            'department' => $department,
            'employees' => $department->employees()->with(['user', 'designation', 'team'])->orderBy('employee_code')->paginate(10, ['*'], 'emp_page'),
            'teams' => $department->teams()->with(['lead.user', 'members'])->latest()->get(),
            'summary' => [
                'employees' => $department->employees()->count(),
                'activeEmployees' => $department->employees()->where('employment_status', 'active')->count(),
                'inactiveEmployees' => $department->employees()->whereIn('employment_status', ['inactive', 'terminated'])->count(),
                'teams' => $department->teams()->count(),
            ],
        ]);
    }

    public function edit(Department $department): View
    {
        $this->authorize('update', $department);

        return view('departments.form', $this->formData($department) + [
            'title' => 'Edit '.$department->name,
            'breadcrumbs' => [['label' => 'Departments', 'href' => '/departments'], ['label' => $department->name, 'href' => route('departments.show', $department)], ['label' => 'Edit']],
        ]);
    }

    public function update(UpdateDepartmentRequest $request, Department $department): RedirectResponse
    {
        $this->departments->update($department, $request->validated(), $request->user());

        return redirect()->route('departments.show', $department)->with('success', 'Department updated.');
    }

    public function storeDesignation(Request $request, Department $department): JsonResponse
    {
        if (! $request->user()->can('employees.create')) {
            $this->authorize('update', $department);
        }

        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:191',
                Rule::unique('designations', 'name')->where('department_id', $department->id),
            ],
        ]);

        $designation = $department->designations()->create($data);

        return response()->json([
            'designation' => [
                'id' => $designation->id,
                'name' => $designation->name,
            ],
        ], 201);
    }

    private function formData(?Department $department): array
    {
        return [
            'department' => $department,
            'heads' => EmployeeProfile::with('user')->where('employment_status', 'active')
                ->when($department?->head_id, fn ($q) => $q->orWhere('id', $department->head_id))
                ->orderBy('id')->get(),
            'statuses' => ['active' => 'Active', 'inactive' => 'Inactive'],
        ];
    }
}
