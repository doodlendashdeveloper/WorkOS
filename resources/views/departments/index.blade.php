@extends('layouts.app')

@section('content')
@php
  $isGrid = request()->query('view') === 'grid';
  $statusColor = ['active' => 'success', 'inactive' => 'secondary'];
  $base = collect($filters ?? [])->except(['q', 'view'])->filter(fn ($v) => $v !== '' && $v !== null);
  if ($isGrid) { $base->put('view', 'grid'); }
  $link = fn (array $over = []) => url('/departments?'.http_build_query($base->merge($over)->all()));
  $sortOptions = ['name' => 'Name (A–Z)', 'employees' => 'Most Employees', 'created' => 'Newest'];
@endphp

<div class="d-flex align-items-center justify-content-between gap-2 mb-4 flex-wrap">
  <div>
    <h4 class="mb-1">Departments<span class="badge badge-soft-primary ms-2">{{ $departments->total() }}</span></h4>
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb mb-0 p-0">
        <li class="breadcrumb-item"><a href="{{ url('/') }}">Home</a></li>
        <li class="breadcrumb-item"><a href="{{ url('/departments') }}">Organization</a></li>
        <li class="breadcrumb-item active" aria-current="page">Departments</li>
      </ol>
    </nav>
  </div>
  <div class="gap-2 d-flex align-items-center flex-wrap">
    <a href="{{ $link() }}" class="btn btn-icon btn-outline-light shadow" data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh"><i class="ti ti-refresh"></i></a>
    <button type="button" class="btn btn-icon btn-outline-light shadow" data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-transition-top"></i></button>
  </div>
</div>

<div class="card" id="deptShell">
  <div class="card-header d-flex align-items-center justify-content-between gap-2 flex-wrap">
    <form method="GET" action="{{ url('/departments') }}" class="m-0">
      @foreach($base as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
      <input type="hidden" name="view" value="{{ $isGrid ? 'grid' : 'list' }}">
      <div class="input-icon input-icon-start position-relative">
        <span class="input-icon-addon text-dark"><i class="ti ti-search"></i></span>
        <input type="text" name="q" class="form-control" placeholder="Search" value="{{ $filters['q'] ?? '' }}">
      </div>
    </form>
    <div class="d-inline-flex align-items-center flex-wrap gap-3">
      <div class="d-inline-flex align-items-center shadow p-1 rounded border view-icons bg-white">
        <a href="{{ $link(['view' => 'list']) }}" class="btn p-2 border-0 fs-14 {{ $isGrid ? '' : 'active text-primary' }}"><i class="ti ti-list-tree"></i></a>
        <a href="{{ $link(['view' => 'grid']) }}" class="btn p-2 border-0 ms-1 fs-14 {{ $isGrid ? 'active text-primary' : 'text-muted' }}"><i class="ti ti-grid-dots"></i></a>
      </div>
      @can('create', \App\Models\Organization\Department::class)
        <a href="{{ url('/departments/create') }}" class="btn btn-primary"><i class="ti ti-square-rounded-plus-filled me-1"></i>Add Department</a>
      @endcan
    </div>
  </div>
  <div class="card-body" id="deptBody">

    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
      <div class="d-flex align-items-center gap-2 flex-wrap">
        <div class="dropdown">
          <a href="javascript:void(0);" class="dropdown-toggle btn btn-outline-light shadow" data-bs-toggle="dropdown"><i class="ti ti-sort-ascending-2 me-2"></i>Sort By : {{ $sortOptions[$filters['sort'] ?? 'name'] ?? 'Name' }}</a>
          <div class="dropdown-menu">
            <ul>
              @foreach($sortOptions as $val => $label)
                <li><a href="{{ $link(['sort' => $val]) }}" class="dropdown-item {{ ($filters['sort'] ?? 'name') === $val ? 'active' : '' }}">{{ $label }}</a></li>
              @endforeach
            </ul>
          </div>
        </div>
      </div>
      <div class="d-flex align-items-center gap-2 flex-wrap">
        <div class="dropdown">
          <a href="javascript:void(0);" class="btn btn-outline-light shadow px-2" data-bs-toggle="dropdown" data-bs-auto-close="outside"><i class="ti ti-filter me-2"></i>Filter<i class="ti ti-chevron-down ms-2"></i></a>
          <div class="filter-dropdown-menu dropdown-menu dropdown-menu-lg p-0">
            <div class="filter-header d-flex align-items-center justify-content-between border-bottom">
              <h4 class="mb-0 fs-16"><i class="ti ti-filter me-1"></i>Filter</h4>
              <button type="button" class="btn-close close-filter-btn" data-bs-dismiss="dropdown" aria-label="Close"></button>
            </div>
            <form method="GET" action="{{ url('/departments') }}">
              @foreach(collect($filters ?? [])->except(['status','view']) as $k => $v)
                @if($v !== '')<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endif
              @endforeach
              <input type="hidden" name="view" value="{{ $isGrid ? 'grid' : 'list' }}">
              <div class="filter-set-view p-3">
                <div class="accordion" id="deptFilterAccordion">
                  <div class="filter-set-content">
                    <div class="filter-set-content-head">
                      <a href="#" data-bs-toggle="collapse" data-bs-target="#deptFStatus" aria-expanded="true" aria-controls="deptFStatus">Status</a>
                    </div>
                    <div class="filter-set-contents accordion-collapse collapse show" id="deptFStatus" data-bs-parent="#deptFilterAccordion">
                      <div class="filter-content-list bg-light rounded border p-2 shadow mt-2">
                        <ul class="mb-0">
                          <li class="mb-1">
                            <label class="dropdown-item px-2 d-flex align-items-center">
                              <input class="form-check-input m-0 me-1" type="radio" name="status" value="" @checked(($filters['status'] ?? '') === '')>All
                            </label>
                          </li>
                          <li class="mb-1">
                            <label class="dropdown-item px-2 d-flex align-items-center">
                              <input class="form-check-input m-0 me-1" type="radio" name="status" value="active" @checked(($filters['status'] ?? '') === 'active')>Active
                            </label>
                          </li>
                          <li>
                            <label class="dropdown-item px-2 d-flex align-items-center">
                              <input class="form-check-input m-0 me-1" type="radio" name="status" value="inactive" @checked(($filters['status'] ?? '') === 'inactive')>Inactive
                            </label>
                          </li>
                        </ul>
                      </div>
                    </div>
                  </div>
                </div>
                <div class="d-flex align-items-center gap-2 mt-3">
                  <a href="{{ url('/departments') }}" class="btn btn-outline-light w-100">Reset</a>
                  <button type="submit" class="btn btn-primary w-100">Filter</button>
                </div>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>

    @if($isGrid)
      <div class="row">
        @forelse($departments as $d)
          <div class="col-xl-4 col-md-6">
            <div class="card border shadow mb-3">
              <div class="card-body">
                <div class="d-flex align-items-center justify-content-between mb-3">
                  <div class="d-flex align-items-center">
                    <span class="avatar avatar-md rounded me-2 bg-soft-primary text-primary"><i class="ti ti-building fs-18"></i></span>
                    <div>
                      <div class="fs-14 mb-1"><a href="{{ route('departments.show', $d) }}" class="fw-semibold text-dark text-decoration-none">{{ $d->name }}</a></div>
                      <p class="text-default mb-0 fs-13">{{ $d->code ?? '—' }}</p>
                    </div>
                  </div>
                  <div class="dropdown table-action">
                    <a href="javascript:void(0);" class="action-icon btn btn-icon btn-sm btn-outline-light shadow" data-bs-toggle="dropdown"><i class="ti ti-dots-vertical"></i></a>
                    <div class="dropdown-menu dropdown-menu-end">
                      <a class="dropdown-item" href="{{ route('departments.show', $d) }}"><i class="ti ti-eye text-blue me-1"></i>View</a>
                      @can('update', $d)<a class="dropdown-item" href="{{ url('/departments/'.$d->id.'/edit') }}"><i class="ti ti-edit text-blue me-1"></i>Edit</a>@endcan
                    </div>
                  </div>
                </div>
                <div class="bg-light p-3 border rounded">
                  <div class="d-flex align-items-center justify-content-between mb-2">
                    <span><i class="ti ti-user text-dark"></i> Head</span><span class="fw-medium text-dark">{{ $d->head?->user?->name ?? '—' }}</span>
                  </div>
                  <div class="d-flex align-items-center justify-content-between mb-2">
                    <span><i class="ti ti-users text-dark"></i> Employees</span><span class="fw-medium text-dark">{{ $d->employees_count }}</span>
                  </div>
                  <div class="d-flex align-items-center justify-content-between mb-0">
                    <span><i class="ti ti-affiliate text-dark"></i> Teams</span>
                    <span class="fw-medium"><span class="badge badge-soft-{{ $statusColor[$d->status] ?? 'secondary' }}">{{ ucfirst($d->status) }}</span></span>
                  </div>
                </div>
              </div>
            </div>
          </div>
        @empty
          <div class="col-12"><div class="text-center text-muted py-5">No departments found.</div></div>
        @endforelse
      </div>
    @else
      <div class="table-responsive custom-table table-nowrap">
        <table class="table table-nowrap">
          <thead class="table-light">
            <tr>
              <th>Code</th>
              <th>Department Name</th>
              <th>Department Head</th>
              <th>Employees</th>
              <th>Teams</th>
              <th>Created</th>
              <th>Status</th>
              <th class="text-end no-sort">Action</th>
            </tr>
          </thead>
          <tbody>
            @forelse($departments as $d)
              <tr>
                <td class="text-muted fs-13">{{ $d->code ?? '—' }}</td>
                <td><a href="{{ route('departments.show', $d) }}" class="fw-medium text-dark text-decoration-none">{{ $d->name }}</a></td>
                <td>{{ $d->head?->user?->name ?? '—' }}</td>
                <td>{{ $d->employees_count }}</td>
                <td>{{ $d->teams_count }}</td>
                <td class="text-muted fs-13">{{ $d->created_at->format('d M Y') }}</td>
                <td><span class="badge badge-soft-{{ $statusColor[$d->status] ?? 'secondary' }}">{{ ucfirst($d->status) }}</span></td>
                <td class="text-end">
                  <div class="d-flex align-items-center justify-content-end gap-1">
                    <a href="{{ route('departments.show', $d) }}" class="action-icon btn btn-icon btn-sm btn-outline-light shadow" title="View"><i class="ti ti-eye"></i></a>
                    @can('update', $d)
                      <a href="{{ url('/departments/'.$d->id.'/edit') }}" class="action-icon btn btn-icon btn-sm btn-outline-light shadow" title="Edit"><i class="ti ti-edit"></i></a>
                    @endcan
                  </div>
                </td>
              </tr>
            @empty
              <tr><td colspan="8" class="text-center text-muted py-5">No departments found.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    @endif

    @if($departments->hasPages())
      <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mt-3">
        <div class="text-muted fs-13">Showing {{ $departments->firstItem() }}–{{ $departments->lastItem() }} of {{ $departments->total() }}</div>
        <div>{{ $departments->links() }}</div>
      </div>
    @endif
  </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  document.getElementById('collapse-header')?.addEventListener('click', function () {
    document.getElementById('deptBody')?.classList.toggle('d-none');
  });
});
</script>
@endpush
