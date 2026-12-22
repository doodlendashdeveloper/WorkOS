@extends('layouts.app')

@section('content')
@php
  $statusColor = ['active' => 'success', 'inactive' => 'secondary'];
  $empStatusColor = ['active' => 'success', 'on_leave' => 'warning', 'inactive' => 'secondary', 'terminated' => 'danger'];
  $infoIcon = 'avatar avatar-xs bg-light p-0 flex-shrink-0 rounded-circle text-dark me-2';
@endphp

<div class="mb-3">
  <a href="{{ url('/departments') }}" class="link-primary text-decoration-none"><i class="ti ti-arrow-narrow-left me-1"></i>Back to Departments</a>
</div>

<div class="row">
  <div class="col-md-12">
    <div class="card">
      <div class="card-body pb-2">
        <div class="d-flex align-items-center justify-content-between flex-wrap">
          <div class="d-flex align-items-center mb-2">
            <div class="avatar avatar-xxl avatar-rounded me-3 flex-shrink-0 bg-soft-primary text-primary">
              <i class="ti ti-building fs-24"></i>
            </div>
            <div>
              <h5 class="mb-1">{{ $department->name }}</h5>
              <p class="mb-2 text-muted">{{ $department->code ?? 'No code' }}</p>
              <div class="d-flex align-items-center flex-wrap">
                <span class="badge badge-soft-{{ $statusColor[$department->status] ?? 'secondary' }} border-0 me-2">{{ ucfirst($department->status) }}</span>
                <span class="badge badge-soft-info border-0"><i class="ti ti-users me-1"></i>{{ $summary['employees'] }} employees</span>
              </div>
            </div>
          </div>
          <div class="d-flex align-items-center flex-wrap gap-2">
            @can('update', $department)
              <a href="{{ url('/departments/'.$department->id.'/edit') }}" class="btn btn-primary"><i class="ti ti-edit me-1"></i>Edit Department</a>
            @endcan
            <div class="act-dropdown">
              <a href="javascript:void(0);" data-bs-toggle="dropdown" class="action-icon btn btn-icon btn-sm btn-outline-light shadow" aria-expanded="false">
                <i class="ti ti-dots-vertical"></i>
              </a>
              <div class="dropdown-menu dropdown-menu-end">
                <a class="dropdown-item" href="{{ url('/departments') }}"><i class="ti ti-arrow-narrow-left me-1"></i>Back to Departments</a>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="col-xl-3">
    <div class="card">
      <div class="card-body p-3">
        <h6 class="mb-3 fw-semibold">Basic Information</h6>
        <div class="border-bottom mb-3 pb-3">
          <div class="d-flex align-items-center mb-2">
            <span class="{{ $infoIcon }}"><i class="ti ti-id fs-14"></i></span>
            <p class="mb-0">{{ $department->code ?? '—' }}</p>
          </div>
          <div class="d-flex align-items-center mb-2">
            <span class="{{ $infoIcon }}"><i class="ti ti-user-cog fs-14"></i></span>
            <p class="mb-0">{{ $department->head?->user?->name ?? 'No head assigned' }}</p>
          </div>
          <div class="d-flex align-items-center mb-2">
            <span class="{{ $infoIcon }}"><i class="ti ti-calendar fs-14"></i></span>
            <p class="mb-0">Created {{ $department->created_at?->format('d M Y') ?? '—' }}</p>
          </div>
          <div class="d-flex align-items-center">
            <span class="{{ $infoIcon }}"><i class="ti ti-refresh fs-14"></i></span>
            <p class="mb-0">Updated {{ $department->updated_at?->diffForHumans() ?? '—' }}</p>
          </div>
        </div>
        <h6 class="mb-3 fw-semibold">Summary</h6>
        <ul class="border-bottom mb-3 pb-3">
          <li class="row mb-2"><span class="col-6">Employees</span><span class="col-6 text-dark">{{ $summary['employees'] }}</span></li>
          <li class="row mb-2"><span class="col-6">Active</span><span class="col-6 text-dark">{{ $summary['activeEmployees'] }}</span></li>
          <li class="row mb-2"><span class="col-6">Inactive</span><span class="col-6 text-dark">{{ $summary['inactiveEmployees'] }}</span></li>
          <li class="row"><span class="col-6">Teams</span><span class="col-6 text-dark">{{ $summary['teams'] }}</span></li>
        </ul>
        @if($department->designations->isNotEmpty())
          <h6 class="mb-3 fw-semibold">Designations</h6>
          <div class="mb-0">
            @foreach($department->designations as $d)
              <a href="javascript:void(0);" class="badge badge-soft-primary fw-medium me-1 mb-1">{{ $d->name }}</a>
            @endforeach
          </div>
        @endif
      </div>
    </div>
  </div>

  <div class="col-xl-9">
    <ul class="nav nav-tabs nav-bordered mb-3" role="tablist">
      <li class="nav-item" role="presentation">
        <a href="#dept_tab_overview" data-bs-toggle="tab" aria-expanded="true" aria-selected="true" role="tab" class="nav-link active border-3">Overview</a>
      </li>
      <li class="nav-item" role="presentation">
        <a href="#dept_tab_employees" data-bs-toggle="tab" aria-expanded="false" aria-selected="false" role="tab" tabindex="-1" class="nav-link border-3">Employees</a>
      </li>
      <li class="nav-item" role="presentation">
        <a href="#dept_tab_teams" data-bs-toggle="tab" aria-expanded="false" aria-selected="false" role="tab" tabindex="-1" class="nav-link border-3">Teams</a>
      </li>
    </ul>
    <div class="tab-content pt-0">
      <div class="tab-pane active show" id="dept_tab_overview">
        <div class="card">
          <div class="card-header"><h5 class="fw-semibold mb-0">Overview</h5></div>
          <div class="card-body">
            <p class="text-muted mb-0" style="white-space:pre-line;">{{ $department->description ?: 'No description provided.' }}</p>
          </div>
        </div>
      </div>

      <div class="tab-pane fade" id="dept_tab_employees">
        <div class="card">
          <div class="card-header d-flex align-items-center justify-content-between flex-wrap row-gap-3">
            <h5 class="fw-semibold mb-0">Employees</h5>
            <span class="badge badge-soft-primary">{{ $employees->total() }}</span>
          </div>
          <div class="card-body">
            <div class="table-responsive custom-table table-nowrap">
              <table class="table table-nowrap">
                <thead class="table-light">
                  <tr><th>Employee</th><th>ID</th><th>Designation</th><th>Team</th><th>Status</th><th class="no-sort">Action</th></tr>
                </thead>
                <tbody>
                  @forelse($employees as $e)
                    <tr>
                      <td>
                        <div class="d-flex align-items-center">
                          <span class="avatar avatar-sm rounded-circle me-2 bg-soft-primary text-primary" style="width:30px;height:30px;font-size:11px;">{{ strtoupper(mb_substr($e->user?->name ?? '?', 0, 1)) }}</span>
                          <a href="{{ is_numeric($e->id) ? url('/employees/'.$e->id) : '#' }}" class="fw-medium text-dark text-decoration-none">{{ $e->user?->name ?? '—' }}</a>
                        </div>
                      </td>
                      <td class="text-muted fs-13">{{ $e->employee_code }}</td>
                      <td>{{ $e->designation?->name ?? '—' }}</td>
                      <td>{{ $e->team?->name ?? '—' }}</td>
                      <td><span class="badge badge-soft-{{ $empStatusColor[$e->employment_status] ?? 'secondary' }}">{{ ucfirst(str_replace('_', ' ', $e->employment_status)) }}</span></td>
                      <td><a href="{{ is_numeric($e->id) ? url('/employees/'.$e->id) : '#' }}" class="action-icon btn btn-icon btn-sm btn-outline-light shadow"><i class="ti ti-eye"></i></a></td>
                    </tr>
                  @empty
                    <tr><td colspan="6" class="text-center text-muted py-5">No employees in this department.</td></tr>
                  @endforelse
                </tbody>
              </table>
            </div>
            @if($employees->hasPages())<div class="mt-3">{{ $employees->links() }}</div>@endif
          </div>
        </div>
      </div>

      <div class="tab-pane fade" id="dept_tab_teams">
        <div class="card">
          <div class="card-header d-flex align-items-center justify-content-between flex-wrap row-gap-3">
            <h5 class="fw-semibold mb-0">Teams</h5>
            <a href="{{ url('/teams/create?department_id='.$department->id) }}" class="btn btn-sm btn-primary"><i class="ti ti-plus me-1"></i>New Team</a>
          </div>
          <div class="card-body">
            @forelse($teams as $t)
              <a href="{{ route('teams.show', $t) }}" class="d-flex align-items-center justify-content-between py-3 text-reset text-decoration-none border-bottom">
                <div class="d-flex align-items-center">
                  <span class="avatar avatar-sm rounded me-2 bg-soft-info text-info"><i class="ti ti-users fs-16"></i></span>
                  <div>
                    <div class="fw-medium text-dark">{{ $t->name }}</div>
                    <div class="text-muted fs-13">{{ $t->lead?->user?->name ?? 'No lead' }} · {{ $t->members->count() }} members</div>
                  </div>
                </div>
                <span class="badge badge-soft-{{ $statusColor[$t->status] ?? 'secondary' }}">{{ ucfirst($t->status) }}</span>
              </a>
            @empty
              <div class="text-center text-muted py-5">No teams in this department.</div>
            @endforelse
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
