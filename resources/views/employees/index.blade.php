@extends('layouts.app')

@section('content')
@php
  $isGrid = request()->query('view') === 'grid';
  $statusColor = ['active' => 'success', 'on_leave' => 'warning', 'inactive' => 'secondary', 'terminated' => 'danger'];
  $statusLabel = ['active' => 'Active', 'on_leave' => 'On Leave', 'inactive' => 'Inactive', 'terminated' => 'Terminated'];
  $base = collect($filters ?? [])->except(['q', 'view'])->filter(fn ($v) => $v !== '' && $v !== null);
  if ($isGrid) { $base->put('view', 'grid'); }
  $link = fn (array $over = []) => url('/employees?'.http_build_query($base->merge($over)->all()));
  $sortOptions = [
    'name' => 'Name (A–Z)', 'name_desc' => 'Name (Z–A)', 'employee_code' => 'Employee ID',
    'joining_date' => 'Recently Joined', 'employment_status' => 'Status',
  ];
  $hiddenInputs = fn () => $base->map(fn ($v, $k) => '<input type="hidden" name="'.e($k).'" value="'.e($v).'">')->implode('');
  $avatar = function ($e) use ($imageUrl) {
    $url = $imageUrl($e);
    $name = $e->user?->name ?? '?';
    return $url
      ? '<img src="'.e($url).'" class="rounded-circle" width="36" height="36" style="object-fit:cover;" alt="">'
      : '<span class="avatar avatar-rounded" style="background:'.e($e->color ?? 'var(--wo-primary)').';font-size:12px;">'.e($e->initials ?? strtoupper(mb_substr($name, 0, 1))).'</span>';
  };
@endphp

<div class="d-flex align-items-center justify-content-between gap-2 mb-4 flex-wrap">
  <div>
    <h4 class="mb-1">Staff Directory</h4>
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb mb-0 p-0">
        <li class="breadcrumb-item"><a href="{{ url('/') }}">Home</a></li>
        <li class="breadcrumb-item"><a href="{{ url('/employees') }}">Organization</a></li>
        <li class="breadcrumb-item active" aria-current="page">Staff Directory</li>
      </ol>
    </nav>
  </div>
  <div class="gap-2 d-flex align-items-center flex-wrap">
    <div class="dropdown">
      <a href="javascript:void(0);" class="dropdown-toggle btn btn-outline-light px-2 shadow" data-bs-toggle="dropdown"><i class="ti ti-package-export me-2"></i>Export</a>
      <div class="dropdown-menu dropdown-menu-end">
        <ul>
          <li><a href="{{ url('/reports/export?type=employees') }}" class="dropdown-item"><i class="ti ti-file-type-csv me-1"></i>Export as CSV</a></li>
        </ul>
      </div>
    </div>
    <a href="{{ $link() }}" class="btn btn-icon btn-outline-light shadow" data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh"><i class="ti ti-refresh"></i></a>
    <button type="button" class="btn btn-icon btn-outline-light shadow" data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-transition-top"></i></button>
  </div>
</div>

@if($errors->any())<div class="alert alert-danger py-2 small">{{ $errors->first() }}</div>@endif

<div class="card" id="empShell">
  <div class="card-header d-flex align-items-center justify-content-between gap-2 flex-wrap">
    <form method="GET" action="{{ url('/employees') }}" class="m-0">
      {!! $hiddenInputs() !!}
      <input type="hidden" name="view" value="{{ $isGrid ? 'grid' : 'list' }}">
      <div class="input-icon input-icon-start position-relative">
        <span class="input-icon-addon text-dark"><i class="ti ti-search"></i></span>
        <input type="text" name="q" class="form-control" placeholder="Search name, ID, email, phone…" value="{{ $filters['q'] ?? '' }}">
      </div>
    </form>
    <div class="d-flex align-items-center gap-2 flex-wrap">
      <div class="d-flex align-items-center shadow p-2 rounded border view-icons bg-white">
        <a href="{{ $link(['view' => 'list']) }}" class="btn btn-sm p-1 border-0 fs-14 {{ $isGrid ? '' : 'active text-primary' }}"><i class="ti ti-list-tree"></i></a>
        <a href="{{ $link(['view' => 'grid']) }}" class="btn btn-sm p-1 border-0 ms-1 fs-14 {{ $isGrid ? 'active text-primary' : 'text-muted' }}"><i class="ti ti-grid-dots"></i></a>
      </div>
      @can('create', \App\Models\Organization\EmployeeProfile::class)
        <a href="{{ url('/employees/create') }}" class="btn btn-primary"><i class="ti ti-square-rounded-plus-filled me-1"></i>Add Employee</a>
      @endcan
    </div>
  </div>
  <div class="card-body" id="empBody">

    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
      <div class="d-flex align-items-center gap-2 flex-wrap">
        <div class="dropdown">
          <a href="javascript:void(0);" class="dropdown-toggle btn btn-outline-light shadow" data-bs-toggle="dropdown"><i class="ti ti-sort-ascending-2 me-2"></i>Sort By</a>
          <div class="dropdown-menu">
            <ul>
              @foreach($sortOptions as $val => $label)
                <li><a href="{{ $link(['sort' => $val]) }}" class="dropdown-item {{ ($filters['sort'] ?? 'name') === $val ? 'active' : '' }}">{{ $label }}</a></li>
              @endforeach
            </ul>
          </div>
        </div>
        <form method="GET" action="{{ url('/employees') }}" class="m-0" id="joinedRangeForm">
          {!! $hiddenInputs() !!}
          <input type="hidden" name="view" value="{{ $isGrid ? 'grid' : 'list' }}">
          <input type="hidden" name="joined_from" id="joinedFrom" value="{{ $filters['joined_from'] ?? '' }}">
          <input type="hidden" name="joined_to" id="joinedTo" value="{{ $filters['joined_to'] ?? '' }}">
          <div id="reportrange" class="reportrange-picker d-flex align-items-center shadow" style="cursor:pointer;">
            <i class="ti ti-calendar-due text-dark fs-14 me-1"></i>
            <input type="text" data-provider="flatpickr" data-range-date="true" data-date-format="Y-m-d" class="form-control border-0 shadow-none p-0 bg-transparent" style="width:190px;" placeholder="Joined date range" value="{{ isset($filters['joined_from'],$filters['joined_to']) && $filters['joined_from'] ? $filters['joined_from'].' to '.$filters['joined_to'] : '' }}">
          </div>
        </form>
      </div>
      <div class="d-flex align-items-center gap-2 flex-wrap">
        <div class="dropdown">
          <a href="javascript:void(0);" class="btn btn-outline-light shadow px-2" data-bs-toggle="dropdown" data-bs-auto-close="outside"><i class="ti ti-filter me-2"></i>Filter<i class="ti ti-chevron-down ms-2"></i></a>
          <div class="filter-dropdown-menu dropdown-menu dropdown-menu-lg p-0">
            <div class="filter-header d-flex align-items-center justify-content-between border-bottom">
              <h4 class="mb-0 fs-16"><i class="ti ti-filter me-1"></i>Filter</h4>
              <button type="button" class="btn-close close-filter-btn" data-bs-dismiss="dropdown" aria-label="Close"></button>
            </div>
            <form method="GET" action="{{ url('/employees') }}">
              <input type="hidden" name="q" value="{{ $filters['q'] ?? '' }}">
              <input type="hidden" name="sort" value="{{ $filters['sort'] ?? 'name' }}">
              <input type="hidden" name="view" value="{{ $isGrid ? 'grid' : 'list' }}">
              <input type="hidden" name="joined_from" value="{{ $filters['joined_from'] ?? '' }}">
              <input type="hidden" name="joined_to" value="{{ $filters['joined_to'] ?? '' }}">
              <div class="filter-set-view p-3">
                <div class="accordion" id="empFilterAccordion">
                  @php
                    $sections = [
                      'Department' => ['department_id', $departments ?? collect(), fn ($d) => $d->name],
                      'Team' => ['team_id', $teams ?? collect(), fn ($t) => $t->name],
                      'Designation' => ['designation_id', $designations ?? collect(), fn ($d) => $d->name],
                    ];
                  @endphp
                  @foreach($sections as $i => [$label, $items, $nameFn])
                    <div class="filter-set-content">
                      <div class="filter-set-content-head">
                        <a href="#" class="{{ $i === 0 ? '' : 'collapsed' }}" data-bs-toggle="collapse" data-bs-target="#empF{{ $i }}" aria-expanded="{{ $i === 0 ? 'true' : 'false' }}" aria-controls="empF{{ $i }}">{{ $label }}</a>
                      </div>
                      <div class="filter-set-contents accordion-collapse collapse {{ $i === 0 ? 'show' : '' }}" id="empF{{ $i }}" data-bs-parent="#empFilterAccordion">
                        <div class="filter-content-list bg-light rounded border p-2 shadow mt-2">
                          <ul class="mb-0" style="max-height:220px; overflow-y:auto;">
                            <li class="mb-1">
                              <label class="dropdown-item px-2 d-flex align-items-center">
                                <input class="form-check-input m-0 me-1" type="radio" name="{{ $label === 'Department' ? 'department_id' : ($label === 'Team' ? 'team_id' : 'designation_id') }}" value="">
                                All
                              </label>
                            </li>
                            @foreach($items as $item)
                              <li class="mb-1">
                                <label class="dropdown-item px-2 d-flex align-items-center">
                                  <input class="form-check-input m-0 me-1" type="radio" name="{{ $label === 'Department' ? 'department_id' : ($label === 'Team' ? 'team_id' : 'designation_id') }}" value="{{ $item->id }}" @checked((string)($filters[$label === 'Department' ? 'department_id' : ($label === 'Team' ? 'team_id' : 'designation_id')] ?? '') === (string) $item->id)>
                                  {{ $nameFn($item) }}
                                </label>
                              </li>
                            @endforeach
                          </ul>
                        </div>
                      </div>
                    </div>
                  @endforeach
                  <div class="filter-set-content">
                    <div class="filter-set-content-head">
                      <a href="#" class="collapsed" data-bs-toggle="collapse" data-bs-target="#empFStatus" aria-expanded="false" aria-controls="empFStatus">Status</a>
                    </div>
                    <div class="filter-set-contents accordion-collapse collapse" id="empFStatus" data-bs-parent="#empFilterAccordion">
                      <div class="filter-content-list bg-light rounded border p-2 shadow mt-2">
                        <ul class="mb-0">
                          <li class="mb-1">
                            <label class="dropdown-item px-2 d-flex align-items-center">
                              <input class="form-check-input m-0 me-1" type="radio" name="employment_status" value="">
                              All
                            </label>
                          </li>
                          @foreach($statuses as $v => $l)
                            <li class="mb-1">
                              <label class="dropdown-item px-2 d-flex align-items-center">
                                <input class="form-check-input m-0 me-1" type="radio" name="employment_status" value="{{ $v }}" @checked(($filters['employment_status'] ?? '') === $v)>
                                {{ $l }}
                              </label>
                            </li>
                          @endforeach
                        </ul>
                      </div>
                    </div>
                  </div>
                </div>
                <div class="d-flex align-items-center gap-2 mt-3">
                  <a href="{{ url('/employees') }}" class="btn btn-outline-light w-100">Reset</a>
                  <button type="submit" class="btn btn-primary w-100">Filter</button>
                </div>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>

    @if($isGrid)
      {{-- Grid view --}}
      <div class="row">
        @forelse($employees as $e)
          @php($status = $e->employment_status ?? 'active')
          <div class="col-xl-4 col-md-6">
            <div class="card border shadow mb-3">
              <div class="card-body">
                <div class="d-flex align-items-center justify-content-between mb-3">
                  <a href="{{ route('employees.show', $e) }}" class="avatar avatar-md flex-shrink-0 me-2 position-relative">
                    @if($imageUrl($e))
                      <img src="{{ $imageUrl($e) }}" alt="img" class="rounded-circle" width="45" height="45" style="object-fit:cover;">
                    @else
                      <span class="avatar avatar-rounded bg-primary text-white" style="width:45px;height:45px;font-size:14px;">{{ strtoupper(mb_substr($e->user?->name ?? '?', 0, 1)) }}</span>
                    @endif
                    @if($status === 'active')<span class="online text-success position-absolute end-0 bottom-0 fs-8"><i class="ti ti-circle-filled d-flex bg-white rounded-circle border border-1 border-white"></i></span>@endif
                  </a>
                  <div>
                    <div class="fs-14 mb-1 text-dark"><a href="{{ route('employees.show', $e) }}" class="fw-semibold">{{ $e->user?->name ?? '—' }}</a></div>
                    <p class="text-default mb-0 fs-13">{{ $e->user?->email }}</p>
                  </div>
                  <div class="dropdown table-action">
                    <a href="javascript:void(0);" class="action-icon btn btn-icon btn-sm btn-outline-light shadow" data-bs-toggle="dropdown" aria-expanded="false">
                      <i class="ti ti-dots-vertical"></i>
                    </a>
                    <div class="dropdown-menu dropdown-menu-end">
                      <a class="dropdown-item" href="{{ route('employees.show', $e) }}"><i class="ti ti-eye text-blue me-1"></i>View</a>
                      @can('update', $e)
                        <a class="dropdown-item" href="{{ url('/employees/'.$e->id.'/edit') }}"><i class="ti ti-edit text-blue me-1"></i>Edit</a>
                      @endcan
                    </div>
                  </div>
                </div>
                <div class="bg-light p-3 border rounded">
                  <div class="d-flex align-items-center justify-content-between mb-2">
                    <span><i class="ti ti-briefcase text-dark"></i> Designation</span><span class="fw-medium text-dark text-truncate ms-2">{{ $e->designation?->name ?? '—' }}</span>
                  </div>
                  <div class="d-flex align-items-center justify-content-between mb-2">
                    <span><i class="ti ti-affiliate text-dark"></i> Department</span><span class="fw-medium text-dark text-truncate ms-2">{{ $e->department?->name ?? '—' }}</span>
                  </div>
                  <div class="d-flex align-items-center justify-content-between mb-0">
                    <span><i class="ti ti-users text-dark"></i> Team</span>
                    <span class="fw-medium text-dark">{{ $e->team?->name ?? '—' }} <span class="badge badge-soft-{{ $statusColor[$status] ?? 'secondary' }} ms-1">{{ $statusLabel[$status] ?? ucfirst($status) }}</span></span>
                  </div>
                </div>
              </div>
            </div>
          </div>
        @empty
          <div class="col-12">
            <div class="text-center text-muted py-5">
              <i class="ti ti-users d-block mb-2" style="font-size:2rem;"></i>
              No employees found. Adjust filters or <a href="{{ url('/employees') }}">clear them</a>.
            </div>
          </div>
        @endforelse
      </div>
    @else
      {{-- List view --}}
      <div class="table-responsive custom-table table-nowrap">
        <table class="table table-nowrap">
          <thead class="table-light">
            <tr>
              <th>Employee ID</th>
              <th>Employee Name</th>
              <th>Designation</th>
              <th>Department</th>
              <th>Team</th>
              <th>Phone</th>
              <th>Joined</th>
              <th>Status</th>
              <th class="no-sort">Action</th>
            </tr>
          </thead>
          <tbody>
            @forelse($employees as $e)
              @php($status = $e->employment_status ?? 'active')
              <tr>
                <td class="text-muted fs-13">{{ $e->employee_code }}</td>
                <td>
                  <div class="d-flex align-items-center">
                    <a href="{{ route('employees.show', $e) }}" class="avatar avatar-sm rounded-circle me-2 flex-shrink-0" style="width:34px;height:34px;overflow:hidden;">
                      @if($imageUrl($e))
                        <img src="{{ $imageUrl($e) }}" alt="img" style="width:100%;height:100%;object-fit:cover;">
                      @else
                        <span class="avatar avatar-rounded w-100 h-100 d-flex align-items-center justify-content-center text-white" style="background:{{ $e->color ?? 'var(--wo-primary)' }};font-size:12px;">{{ $e->initials ?? strtoupper(mb_substr($e->user?->name ?? '?', 0, 1)) }}</span>
                      @endif
                    </a>
                    <div>
                      <a href="{{ route('employees.show', $e) }}" class="fw-medium text-dark text-decoration-none">{{ $e->user?->name ?? '—' }}</a>
                      <p class="text-default mb-0 fs-13">{{ $e->user?->email }}</p>
                    </div>
                  </div>
                </td>
                <td>{{ $e->designation?->name ?? '—' }}</td>
                <td>{{ $e->department?->name ?? '—' }}</td>
                <td>{{ $e->team?->name ?? '—' }}</td>
                <td class="text-muted fs-13">{{ $e->phone ?? '—' }}</td>
                <td class="text-muted fs-13">{{ $e->joining_date?->format('d M Y') ?? '—' }}</td>
                <td><span class="badge badge-soft-{{ $statusColor[$status] ?? 'secondary' }}">{{ $statusLabel[$status] ?? ucfirst($status) }}</span></td>
                <td>
                  <div class="d-flex align-items-center gap-1">
                    <a href="{{ route('employees.show', $e) }}" class="action-icon btn btn-icon btn-sm btn-outline-light shadow" title="View"><i class="ti ti-eye"></i></a>
                    @can('update', $e)
                      <a href="{{ url('/employees/'.$e->id.'/edit') }}" class="action-icon btn btn-icon btn-sm btn-outline-light shadow" title="Edit"><i class="ti ti-edit"></i></a>
                    @endcan
                  </div>
                </td>
              </tr>
            @empty
              <tr><td colspan="9" class="text-center text-muted py-5">
                <i class="ti ti-users d-block mb-2" style="font-size:2rem;"></i>
                No employees found. Adjust filters or <a href="{{ url('/employees') }}">clear them</a>.
              </td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    @endif

    @if($employees->hasPages())
      <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mt-3">
        <div class="text-muted fs-13">Showing {{ $employees->firstItem() }}–{{ $employees->lastItem() }} of {{ $employees->total() }}</div>
        <div>{{ $employees->links() }}</div>
      </div>
    @endif
  </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  document.getElementById('collapse-header')?.addEventListener('click', function () {
    document.getElementById('empBody')?.classList.toggle('d-none');
  });
  // Split flatpickr range value into joined_from / joined_to and submit
  const rangeInput = document.querySelector('#joinedRangeForm input[data-range-date]');
  const rangeForm = document.getElementById('joinedRangeForm');
  if (rangeInput && rangeForm) {
    rangeInput.addEventListener('change', function () {
      const parts = (this.value || '').split(' to ');
      document.getElementById('joinedFrom').value = parts[0] || '';
      document.getElementById('joinedTo').value = parts[1] || '';
      rangeForm.submit();
    });
  }
});
</script>
@endpush
