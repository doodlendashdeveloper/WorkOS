@extends('layouts.app')

@section('content')
@php
  $statusColor = ['active' => 'success', 'inactive' => 'secondary'];
  $base = collect($filters ?? [])->except(['q', 'department_id', 'status', 'leadless'])->filter(fn ($v) => $v !== '' && $v !== null);
  $link = fn (array $over = []) => url('/teams?'.http_build_query($base->merge($over)->all()));
  $sortOptions = ['name' => 'Name (A–Z)', 'department' => 'Department', 'members' => 'Most Members', 'created' => 'Newest'];
@endphp

<div class="d-flex align-items-center justify-content-between gap-2 mb-4 flex-wrap">
  <div>
    <h4 class="mb-1">Teams<span class="badge badge-soft-primary ms-2">{{ $teams->total() }}</span></h4>
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb mb-0 p-0">
        <li class="breadcrumb-item"><a href="{{ url('/') }}">Home</a></li>
        <li class="breadcrumb-item"><a href="{{ url('/teams') }}">Organization</a></li>
        <li class="breadcrumb-item active" aria-current="page">Teams</li>
      </ol>
    </nav>
  </div>
  <div class="gap-2 d-flex align-items-center flex-wrap">
    <a href="{{ $link() }}" class="btn btn-icon btn-outline-light shadow" data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh"><i class="ti ti-refresh"></i></a>
    <button type="button" class="btn btn-icon btn-outline-light shadow" data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-transition-top"></i></button>
  </div>
</div>

<div class="card" id="teamShell">
  <div class="card-header d-flex align-items-center justify-content-between gap-2 flex-wrap">
    <form method="GET" action="{{ url('/teams') }}" class="m-0">
      @foreach($base as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
      <div class="input-icon input-icon-start position-relative">
        <span class="input-icon-addon text-dark"><i class="ti ti-search"></i></span>
        <input type="text" name="q" class="form-control" placeholder="Search" value="{{ $filters['q'] ?? '' }}">
      </div>
    </form>
    @can('create', \App\Models\Organization\Team::class)
      <a href="{{ url('/teams/create') }}" class="btn btn-primary"><i class="ti ti-square-rounded-plus-filled me-1"></i>Add Team</a>
    @endcan
  </div>
  <div class="card-body" id="teamBody">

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
            <form method="GET" action="{{ url('/teams') }}">
              @foreach(collect($filters ?? [])->except(['department_id','status','leadless','sort','q']) as $k => $v)
                @if($v !== '')<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endif
              @endforeach
              <input type="hidden" name="q" value="{{ $filters['q'] ?? '' }}">
              <input type="hidden" name="sort" value="{{ $filters['sort'] ?? 'name' }}">
              <div class="filter-set-view p-3">
                <div class="accordion" id="teamFilterAccordion">
                  <div class="filter-set-content">
                    <div class="filter-set-content-head">
                      <a href="#" data-bs-toggle="collapse" data-bs-target="#teamFDept" aria-expanded="true" aria-controls="teamFDept">Department</a>
                    </div>
                    <div class="filter-set-contents accordion-collapse collapse show" id="teamFDept" data-bs-parent="#teamFilterAccordion">
                      <div class="filter-content-list bg-light rounded border p-2 shadow mt-2">
                        <ul class="mb-0" style="max-height:220px; overflow-y:auto;">
                          <li class="mb-1">
                            <label class="dropdown-item px-2 d-flex align-items-center">
                              <input class="form-check-input m-0 me-1" type="radio" name="department_id" value="" @checked(($filters['department_id'] ?? '') === '')>All Departments
                            </label>
                          </li>
                          @foreach($departments as $d)
                            <li class="mb-1">
                              <label class="dropdown-item px-2 d-flex align-items-center">
                                <input class="form-check-input m-0 me-1" type="radio" name="department_id" value="{{ $d->id }}" @checked((string)($filters['department_id'] ?? '') === (string) $d->id)>{{ $d->name }}
                              </label>
                            </li>
                          @endforeach
                        </ul>
                      </div>
                    </div>
                  </div>
                  <div class="filter-set-content">
                    <div class="filter-set-content-head">
                      <a href="#" class="collapsed" data-bs-toggle="collapse" data-bs-target="#teamFStatus" aria-expanded="false" aria-controls="teamFStatus">Status</a>
                    </div>
                    <div class="filter-set-contents accordion-collapse collapse" id="teamFStatus" data-bs-parent="#teamFilterAccordion">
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
                          <li class="mb-1">
                            <label class="dropdown-item px-2 d-flex align-items-center">
                              <input class="form-check-input m-0 me-1" type="radio" name="status" value="inactive" @checked(($filters['status'] ?? '') === 'inactive')>Inactive
                            </label>
                          </li>
                          <li>
                            <label class="dropdown-item px-2 d-flex align-items-center">
                              <input class="form-check-input m-0 me-1" type="checkbox" name="leadless" value="1" @checked(($filters['leadless'] ?? '') === '1')>No Team Lead only
                            </label>
                          </li>
                        </ul>
                      </div>
                    </div>
                  </div>
                </div>
                <div class="d-flex align-items-center gap-2 mt-3">
                  <a href="{{ url('/teams') }}" class="btn btn-outline-light w-100">Reset</a>
                  <button type="submit" class="btn btn-primary w-100">Filter</button>
                </div>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>

    <div class="table-responsive custom-table table-nowrap">
      <table class="table table-nowrap">
        <thead class="table-light">
          <tr>
            <th>Code</th>
            <th>Team Name</th>
            <th>Department</th>
            <th>Team Lead</th>
            <th>Members</th>
            <th>Status</th>
            <th class="text-end no-sort">Action</th>
          </tr>
        </thead>
        <tbody>
          @forelse($teams as $t)
            <tr>
              <td class="text-muted fs-13">{{ $t->code ?? '—' }}</td>
              <td><a href="{{ route('teams.show', $t) }}" class="fw-medium text-dark text-decoration-none">{{ $t->name }}</a></td>
              <td><a href="{{ $t->department ? route('departments.show', $t->department) : '#' }}" class="text-decoration-none">{{ $t->department?->name ?? '—' }}</a></td>
              <td>{{ $t->lead?->user?->name ?? '—' }}</td>
              <td>{{ $t->members_count }}</td>
              <td><span class="badge badge-soft-{{ $statusColor[$t->status] ?? 'secondary' }}">{{ ucfirst($t->status) }}</span></td>
              <td class="text-end">
                <div class="d-flex align-items-center justify-content-end gap-1">
                  <a href="{{ route('teams.show', $t) }}" class="action-icon btn btn-icon btn-sm btn-outline-light shadow" title="View"><i class="ti ti-eye"></i></a>
                  @can('update', $t)
                    <a href="{{ url('/teams/'.$t->id.'/edit') }}" class="action-icon btn btn-icon btn-sm btn-outline-light shadow" title="Edit"><i class="ti ti-edit"></i></a>
                  @endcan
                </div>
              </td>
            </tr>
          @empty
            <tr><td colspan="7" class="text-center text-muted py-5">No teams found.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>

    @if($teams->hasPages())
      <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mt-3">
        <div class="text-muted fs-13">Showing {{ $teams->firstItem() }}–{{ $teams->lastItem() }} of {{ $teams->total() }}</div>
        <div>{{ $teams->links() }}</div>
      </div>
    @endif
  </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  document.getElementById('collapse-header')?.addEventListener('click', function () {
    document.getElementById('teamBody')?.classList.toggle('d-none');
  });
});
</script>
@endpush
