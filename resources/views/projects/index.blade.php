@extends('layouts.app')

@section('content')
@php
  $statusBadge = [
    'Active' => 'bg-success', 'Completed' => 'bg-success', 'In Progress' => 'bg-primary',
    'Planning' => 'bg-secondary', 'Not Started' => 'bg-secondary', 'On Hold' => 'bg-warning',
    'Under Review' => 'bg-warning', 'Cancelled' => 'bg-danger',
  ];
  $priorityBadge = [
    'Critical' => ['danger', 'text-danger'], 'High' => ['danger', 'text-danger'],
    'Medium' => ['warning', 'text-warning'], 'Low' => ['success', 'text-success'],
  ];
  $statuses = ['All', 'Planning', 'Not Started', 'In Progress', 'On Hold', 'Under Review', 'Completed', 'Cancelled'];
  $priorities = ['All', 'Critical', 'High', 'Medium', 'Low'];
  $qs = fn (array $over = []) => http_build_query(array_merge([
    'q' => $filters['q'], 'status' => $filters['status'], 'priority' => $filters['priority'], 'view' => $filters['view'],
  ], $over));
@endphp

{{-- Page Header --}}
<div class="d-flex align-items-center justify-content-between gap-2 mb-4 flex-wrap">
  <div>
    <h4 class="mb-1">Projects <span class="badge badge-soft-primary ms-2">{{ $projects->total() }}</span></h4>
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb mb-0 p-0">
        <li class="breadcrumb-item"><a href="{{ url('/') }}">Home</a></li>
        <li class="breadcrumb-item active" aria-current="page">Projects</li>
      </ol>
    </nav>
  </div>
  <div class="gap-2 d-flex align-items-center flex-wrap">
    <div class="dropdown">
      <a href="javascript:void(0);" class="dropdown-toggle btn btn-outline-light px-2 shadow" data-bs-toggle="dropdown"><i class="ti ti-package-export me-2"></i>Export</a>
      <div class="dropdown-menu dropdown-menu-end">
        <ul>
          <li><a href="{{ url('/reports/export') }}?type=project_progress" class="dropdown-item"><i class="ti ti-file-type-csv me-1"></i>Export as CSV</a></li>
          <li><a href="{{ url('/reports/export') }}?type=project_delayed" class="dropdown-item"><i class="ti ti-file-type-csv me-1"></i>Delayed projects CSV</a></li>
        </ul>
      </div>
    </div>
    <a href="{{ url('/projects?'.$qs()) }}" class="btn btn-icon btn-outline-light shadow" data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh"><i class="ti ti-refresh"></i></a>
    <button type="button" class="btn btn-icon btn-outline-light shadow" data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-transition-top"></i></button>
  </div>
</div>

{{-- Toolbar: filter + search / view toggle + add --}}
<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
  <div class="d-flex align-items-center gap-2 flex-wrap">
    <div class="dropdown">
      <a href="javascript:void(0);" class="btn btn-outline-light shadow px-2" data-bs-toggle="dropdown" data-bs-auto-close="outside"><i class="ti ti-filter me-2"></i>Filter<i class="ti ti-chevron-down ms-2"></i></a>
      <div class="filter-dropdown-menu dropdown-menu dropdown-menu-lg p-0">
        <div class="filter-header d-flex align-items-center justify-content-between border-bottom">
          <h4 class="mb-0 fs-16"><i class="ti ti-filter me-1"></i>Filter</h4>
          <button type="button" class="btn-close close-filter-btn" data-bs-dismiss="dropdown" aria-label="Close"></button>
        </div>
        <form method="GET" action="{{ url('/projects') }}">
          <input type="hidden" name="view" value="{{ $filters['view'] }}">
          <input type="hidden" name="q" value="{{ $filters['q'] }}">
          <div class="filter-set-view p-3">
            <div class="accordion" id="projectFilterAccordion">
              <div class="filter-set-content">
                <div class="filter-set-content-head">
                  <a href="#" class="collapsed" data-bs-toggle="collapse" data-bs-target="#pf-status" aria-expanded="false"><i class="ti ti-filter me-1"></i>Status</a>
                </div>
                <div class="filter-set-contents accordion-collapse collapse" id="pf-status" data-bs-parent="#projectFilterAccordion">
                  <div class="filter-content-list bg-light rounded border p-2 shadow mt-2">
                    <ul>
                      @foreach($statuses as $s)
                        <li>
                          <label class="dropdown-item px-2 d-flex align-items-center">
                            <input class="form-check-input m-0 me-1 pf-single" type="checkbox" name="status" value="{{ $s }}" {{ $filters['status'] === $s ? 'checked' : '' }} data-group="status">
                            {{ $s }}
                          </label>
                        </li>
                      @endforeach
                    </ul>
                  </div>
                </div>
              </div>
              <div class="filter-set-content">
                <div class="filter-set-content-head">
                  <a href="#" class="collapsed" data-bs-toggle="collapse" data-bs-target="#pf-priority" aria-expanded="false"><i class="ti ti-filter me-1"></i>Priority</a>
                </div>
                <div class="filter-set-contents accordion-collapse collapse" id="pf-priority" data-bs-parent="#projectFilterAccordion">
                  <div class="filter-content-list bg-light rounded border p-2 shadow mt-2">
                    <ul>
                      @foreach($priorities as $pr)
                        <li>
                          <label class="dropdown-item px-2 d-flex align-items-center">
                            <input class="form-check-input m-0 me-1 pf-single" type="checkbox" name="priority" value="{{ $pr }}" {{ $filters['priority'] === $pr ? 'checked' : '' }} data-group="priority">
                            {{ $pr }}
                          </label>
                        </li>
                      @endforeach
                    </ul>
                  </div>
                </div>
              </div>
            </div>
            <div class="d-flex align-items-center gap-2 mt-3">
              <a href="{{ url('/projects') }}?view={{ $filters['view'] }}" class="btn btn-outline-light w-100">Reset</a>
              <button type="submit" class="btn btn-primary w-100">Filter</button>
            </div>
          </div>
        </form>
      </div>
    </div>
    <form method="GET" action="{{ url('/projects') }}" class="m-0">
      <input type="hidden" name="view" value="{{ $filters['view'] }}">
      <input type="hidden" name="status" value="{{ $filters['status'] }}">
      <input type="hidden" name="priority" value="{{ $filters['priority'] }}">
      <div class="input-icon input-icon-start position-relative">
        <span class="input-icon-addon text-dark"><i class="ti ti-search"></i></span>
        <input type="text" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Search">
      </div>
    </form>
  </div>
  <div class="d-flex align-items-center gap-2 flex-wrap">
    <div class="d-flex align-items-center shadow p-1 rounded border view-icons bg-white">
      <a href="{{ url('/projects?'.$qs(['view' => 'table'])) }}" class="btn btn-sm p-1 border-0 fs-14 {{ $filters['view'] === 'table' ? 'text-primary' : 'text-muted' }}"><i class="ti ti-list-tree"></i></a>
      <a href="{{ url('/projects?'.$qs(['view' => 'grid'])) }}" class="btn btn-sm p-1 border-0 ms-1 fs-14 {{ $filters['view'] === 'grid' ? 'text-primary' : 'text-muted' }}"><i class="ti ti-grid-dots"></i></a>
    </div>
    @can('create', \App\Models\Projects\Project::class)
      <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#quickProjectModal"><i class="ti ti-square-rounded-plus-filled me-1"></i>Add New Project</button>
    @endcan
  </div>
</div>

@if($projects->isEmpty())
  <div class="card border">
    <div class="card-body">
      <div class="wo-empty-state">
        <img src="{{ asset('assets/theme/img/priority/project-01.svg') }}" alt="" style="max-width: 140px;">
        <div class="wo-empty-title">No projects found</div>
        <div class="wo-empty-text mb-3">Adjust your filters or create a new project workspace.</div>
        @can('create', \App\Models\Projects\Project::class)
          <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#quickProjectModal">Create Project</button>
        @endcan
      </div>
    </div>
  </div>
@elseif($filters['view'] === 'grid')
  <div class="row" id="projectsGrid">
    @foreach($projects as $p)
      @php($pb = $priorityBadge[$p->priority] ?? ['secondary', 'text-secondary'])
      @php($sb = $statusBadge[$p->status] ?? 'bg-secondary')
      @php($members = $p->employees->take(3))
      @php($extraMembers = max(0, $p->employees->count() - 3))
      <div class="col-xxl-3 col-xl-4 col-md-6 mb-3">
        <div class="card border h-100">
          <div class="card-body d-flex flex-column">
            <div class="d-flex align-items-center justify-content-between mb-3">
              <div class="d-flex align-items-center">
                <span class="badge badge-tag badge-soft-{{ $pb[0] }} {{ $pb[1] }} me-2 border-0"><i class="ti ti-square-rounded-filled {{ $pb[1] }} fs-8 me-1"></i>{{ $p->priority }}</span>
                <span class="badge {{ $sb }}">{{ $p->status }}</span>
              </div>
              <span class="avatar avatar-xs fs-16"><i class="ti ti-star-filled text-warning"></i></span>
            </div>
            <div class="d-flex align-items-center justify-content-between bg-light rounded p-2 mb-3">
              <div class="d-flex align-items-center">
                <a href="{{ url('/projects/'.$p->id) }}" class="avatar border rounded-circle bg-white flex-shrink-0 me-2" style="width:36px;height:36px;">
                  <span class="d-inline-flex align-items-center justify-content-center w-100 h-100 fw-semibold" style="color: var(--wo-primary); font-size: 12px;">{{ strtoupper(mb_substr($p->name, 0, 1)) }}</span>
                </a>
                <div>
                  <h5 class="fw-medium fs-14 mb-0"><a href="{{ url('/projects/'.$p->id) }}" class="text-dark text-decoration-none">{{ $p->name }}</a></h5>
                  <p class="fs-13 mb-0">{{ $p->department?->name ?? 'Project' }}</p>
                </div>
              </div>
              <div class="dropdown table-action">
                <a href="#" class="action-icon btn btn-icon btn-sm btn-outline-light shadow" data-bs-toggle="dropdown" aria-expanded="false">
                  <i class="ti ti-dots-vertical"></i>
                </a>
                <div class="dropdown-menu dropdown-menu-end">
                  <a class="dropdown-item" href="{{ url('/projects/'.$p->id) }}"><i class="ti ti-eye text-info"></i> View</a>
                  @can('update', $p)
                    <a class="dropdown-item" href="{{ route('projects.edit', $p) }}"><i class="ti ti-edit text-blue"></i> Edit</a>
                  @endcan
                  @can('delete', $p)
                    <form method="POST" action="{{ route('projects.destroy', $p) }}" data-confirm="Delete {{ $p->name }}? This cannot be undone." data-confirm-btn="Yes, delete">
                      @csrf @method('DELETE')
                      <button type="submit" class="dropdown-item"><i class="ti ti-trash"></i> Delete</button>
                    </form>
                  @endcan
                </div>
              </div>
            </div>
            <div class="d-block flex-grow-1">
              <p class="mb-3">{{ \Illuminate\Support\Str::limit($p->description ?: 'No description provided.', 140) }}</p>
              <div class="mb-3">
                <p class="d-flex align-items-center mb-2 fs-13"><i class="ti ti-forbid-2 me-2"></i>Project ID : #{{ $p->code }}</p>
                <p class="d-flex align-items-center mb-2 fs-13"><i class="ti ti-report-money me-2"></i>Value : {{ $p->budget !== null ? '$'.number_format((float) $p->budget, 0) : '—' }}</p>
                <p class="d-flex align-items-center mb-2 fs-13"><i class="ti ti-calendar-exclamation me-2"></i>Due Date : {{ optional($p->target_date)->format('d M Y') ?? '—' }}</p>
              </div>
              <div class="d-flex align-items-center justify-content-between mb-3">
                <div class="avatar-list-stacked avatar-group-sm">
                  @foreach($members as $m)
                    <span class="avatar avatar-rounded" title="{{ $m->user?->name }}" style="background: {{ $m->color }}; font-size: 10px;">{{ $m->initials }}</span>
                  @endforeach
                  @if($extraMembers > 0)
                    <a class="avatar text-dark bg-light border avatar-rounded fs-10" href="{{ url('/projects/'.$p->id) }}">+{{ $extraMembers }}</a>
                  @endif
                  @if($p->employees->isEmpty())
                    <span class="text-muted" style="font-size: 12px;">No members</span>
                  @endif
                </div>
                <div class="d-flex align-items-center">
                  <span class="avatar avatar-sm p-1 border rounded-circle flex-shrink-0" title="{{ $p->department?->name ?? 'Project' }}">
                    <i class="ti ti-building" style="font-size: 14px; color: var(--wo-primary);"></i>
                  </span>
                </div>
              </div>
            </div>
            <div class="d-flex justify-content-between align-items-center pt-3 border-top mt-auto">
              <span class="badge badge-sm bg-soft-info text-info"><i class="ti ti-clock-stop me-2"></i>Progress : {{ (float) $p->progress }}%</span>
              <div class="d-flex align-items-center">
                <span class="d-inline-flex align-items-center me-2 fs-13" title="Milestones"><i class="ti ti-flag me-1"></i>{{ $p->milestones_count }}</span>
                <span class="d-inline-flex align-items-center fs-13" title="Tasks"><i class="ti ti-subtask me-1"></i>{{ $p->tasks_count }}</span>
              </div>
            </div>
          </div>
        </div>
      </div>
    @endforeach
  </div>
@else
  <div class="card border" id="projectsTable">
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
          <thead class="table-light">
            <tr>
              <th>Project</th>
              <th>Manager</th>
              <th>Team</th>
              <th>Start Date</th>
              <th>Due Date</th>
              <th>Progress</th>
              <th>Priority</th>
              <th>Status</th>
              <th class="text-end">Actions</th>
            </tr>
          </thead>
          <tbody>
            @foreach($projects as $p)
              <tr>
                <td>
                  <a href="{{ url('/projects/'.$p->id) }}" class="fw-semibold text-reset">{{ $p->name }}</a>
                  <div class="text-muted" style="font-size: 11px;">{{ $p->code }} · {{ $p->department?->name ?? '—' }}</div>
                </td>
                <td>{{ $p->manager?->user?->name ?? '—' }}</td>
                <td>
                  <div class="avatar-list-stacked avatar-group-sm">
                    @foreach($p->employees->take(3) as $m)
                      <span class="avatar avatar-rounded" style="background: {{ $m->color }}; font-size: 10px;" title="{{ $m->user?->name }}">{{ $m->initials }}</span>
                    @endforeach
                    @if($p->employees->count() > 3)
                      <a class="avatar text-dark bg-light border avatar-rounded fs-10" href="{{ url('/projects/'.$p->id) }}">+{{ $p->employees->count() - 3 }}</a>
                    @endif
                  </div>
                </td>
                <td>{{ optional($p->start_date)->format('d M Y') ?? '—' }}</td>
                <td>{{ optional($p->target_date)->format('d M Y') ?? '—' }}</td>
                <td style="min-width: 120px;">
                  <div class="d-flex align-items-center gap-2">
                    <div class="progress flex-grow-1" style="height: 6px;"><div class="progress-bar bg-primary" style="width: {{ (float) $p->progress }}%;"></div></div>
                    <span class="small">{{ (float) $p->progress }}%</span>
                  </div>
                </td>
                <td><span class="badge badge-tag badge-soft-{{ $priorityBadge[$p->priority][0] ?? 'secondary' }} {{ $priorityBadge[$p->priority][1] ?? 'text-secondary' }} border-0"><i class="ti ti-square-rounded-filled {{ $priorityBadge[$p->priority][1] ?? 'text-secondary' }} fs-8 me-1"></i>{{ $p->priority }}</span></td>
                <td><span class="badge {{ $statusBadge[$p->status] ?? 'bg-secondary' }}">{{ $p->status }}</span></td>
                <td class="text-end">
                  <a href="{{ url('/projects/'.$p->id) }}" class="btn btn-icon btn-sm btn-outline-light" title="View"><i class="ti ti-eye"></i></a>
                  @can('update', $p)
                    <a href="{{ route('projects.edit', $p) }}" class="btn btn-icon btn-sm btn-outline-light" title="Edit"><i class="ti ti-edit"></i></a>
                  @endcan
                  @can('delete', $p)
                    <form method="POST" action="{{ route('projects.destroy', $p) }}" class="d-inline" data-confirm="Delete {{ $p->name }}? This cannot be undone." data-confirm-btn="Yes, delete">
                      @csrf @method('DELETE')
                      <button type="submit" class="btn btn-icon btn-sm btn-outline-light text-danger" title="Delete"><i class="ti ti-trash"></i></button>
                    </form>
                  @endcan
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
  </div>
@endif

@if($projects->hasPages())
  <div class="mt-3">{{ $projects->links() }}</div>
@endif
@endsection

@push('scripts')
<script>
// Single-select checkboxes inside each filter group
document.querySelectorAll('.pf-single').forEach((cb) => {
  cb.addEventListener('change', function () {
    if (!this.checked) return;
    document.querySelectorAll(`.pf-single[data-group="${this.dataset.group}"]`).forEach((o) => {
      if (o !== this) o.checked = false;
    });
  });
});
// Unchecked "All" semantics: if nothing checked, no filter param is sent.
// Collapse header toggle
document.getElementById('collapse-header')?.addEventListener('click', function () {
  const grid = document.getElementById('projectsGrid') || document.getElementById('projectsTable');
  grid?.classList.toggle('d-none');
});
</script>
@endpush
