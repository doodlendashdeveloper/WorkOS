@extends('layouts.app')

@section('content')
@php
  $statusColor = ['active' => 'success', 'on_leave' => 'warning', 'inactive' => 'secondary', 'terminated' => 'danger'];
  $statusLabel = ['active' => 'Active', 'on_leave' => 'On Leave', 'inactive' => 'Inactive', 'terminated' => 'Terminated'];
  $status = $employee->employment_status ?? 'active';
  $emergency = $employee->emergency_contact ?? [];
  $initials = $employee->initials ?? strtoupper(mb_substr($employee->user?->name ?? '?', 0, 1));
  $infoIcon = 'avatar avatar-xs bg-light p-0 flex-shrink-0 rounded-circle text-dark me-2';
@endphp

<div class="mb-3">
  <a href="{{ url('/employees') }}" class="link-primary text-decoration-none"><i class="ti ti-arrow-narrow-left me-1"></i>Back to Staff Directory</a>
</div>

<div class="row">
  <div class="col-md-12">
    <div class="card">
      <div class="card-body pb-2">
        <div class="d-flex align-items-center justify-content-between flex-wrap">
          <div class="d-flex align-items-center mb-2">
            <div class="avatar avatar-xxl avatar-rounded me-3 flex-shrink-0" style="overflow:hidden;background:{{ $employee->color ?? 'var(--wo-primary)' }};">
              @if($imageUrl)
                <img src="{{ $imageUrl }}" alt="img" style="width:100%;height:100%;object-fit:cover;">
              @else
                <span class="w-100 h-100 d-flex align-items-center justify-content-center text-white fw-semibold" style="font-size:1.6rem;">{{ $initials }}</span>
              @endif
              @if($status === 'active')<span class="status online"></span>@endif
            </div>
            <div>
              <h5 class="mb-1">{{ $employee->user?->name ?? 'Employee' }}</h5>
              <p class="mb-2 text-muted">{{ $employee->designation?->name ?? 'Staff' }}{{ $employee->department ? ', '.$employee->department->name : '' }}</p>
              <div class="d-flex align-items-center flex-wrap">
                <span class="badge badge-soft-{{ $statusColor[$status] ?? 'secondary' }} border-0 me-2">{{ $statusLabel[$status] ?? ucfirst($status) }}</span>
                <span class="badge badge-soft-primary border-0 me-2"><i class="ti ti-id me-1"></i>{{ $employee->employee_code }}</span>
                @if($employee->team)<span class="badge badge-soft-info border-0"><i class="ti ti-users me-1"></i>{{ $employee->team->name }}</span>@endif
              </div>
            </div>
          </div>
          <div class="d-flex align-items-center flex-wrap gap-2">
            @can('update', $employee)
              <a href="{{ url('/employees/'.$employee->id.'/edit') }}" class="btn btn-primary"><i class="ti ti-edit me-1"></i>Edit Profile</a>
            @endcan
            <a href="{{ url('/timeline?employee='.$employee->id) }}" class="btn btn-dark"><i class="ti ti-history me-1"></i>Timeline</a>
            <div class="act-dropdown">
              <a href="javascript:void(0);" data-bs-toggle="dropdown" class="action-icon btn btn-icon btn-sm btn-outline-light shadow" aria-expanded="false">
                <i class="ti ti-dots-vertical"></i>
              </a>
              <div class="dropdown-menu dropdown-menu-end">
                <a class="dropdown-item" href="{{ url('/employees') }}"><i class="ti ti-arrow-narrow-left me-1"></i>Back to Directory</a>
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
            <span class="{{ $infoIcon }}"><i class="ti ti-mail fs-14"></i></span>
            <p class="mb-0">{{ $employee->user?->email ?? '—' }}</p>
          </div>
          <div class="d-flex align-items-center mb-2">
            <span class="{{ $infoIcon }}"><i class="ti ti-phone fs-14"></i></span>
            <p class="mb-0">{{ $employee->phone ?? '—' }}</p>
          </div>
          <div class="d-flex align-items-center mb-3">
            <span class="{{ $infoIcon }}"><i class="ti ti-id fs-14"></i></span>
            <p class="mb-0">{{ $employee->employee_code }}</p>
          </div>
          <div class="d-flex align-items-center">
            <span class="{{ $infoIcon }}"><i class="ti ti-calendar-exclamation fs-14"></i></span>
            <p class="mb-0">Joined {{ $employee->joining_date?->format('d M Y') ?? '—' }}</p>
          </div>
        </div>
        <h6 class="mb-3 fw-semibold">Other Information</h6>
        <ul class="border-bottom mb-3 pb-3">
          <li class="row mb-2"><span class="col-6">Department</span><span class="col-6 text-dark">{{ $employee->department?->name ?? '—' }}</span></li>
          <li class="row mb-2"><span class="col-6">Team</span><span class="col-6 text-dark">{{ $employee->team?->name ?? '—' }}</span></li>
          <li class="row mb-2"><span class="col-6">Designation</span><span class="col-6 text-dark">{{ $employee->designation?->name ?? '—' }}</span></li>
          <li class="row mb-2"><span class="col-6">Manager</span><span class="col-6 text-dark">{{ $employee->reportingManager?->user?->name ?? '—' }}</span></li>
          <li class="row mb-2"><span class="col-6">Schedule</span><span class="col-6 text-dark">{{ $employee->workSchedule?->name ?? 'Default' }}</span></li>
          <li class="row"><span class="col-6">Status</span><span class="col-6 text-dark">{{ $statusLabel[$status] ?? ucfirst($status) }}</span></li>
        </ul>
        @if(!empty($employee->skills))
          <h6 class="mb-3 fw-semibold">Skills</h6>
          <div class="border-bottom mb-3 pb-3">
            @foreach($employee->skills as $skill)
              <a href="javascript:void(0);" class="badge badge-soft-primary fw-medium me-1 mb-1">{{ $skill }}</a>
            @endforeach
          </div>
        @endif
        @if(!empty($emergency))
          <h6 class="mb-3 fw-semibold">Emergency Contact</h6>
          <ul class="mb-0">
            <li class="row mb-2"><span class="col-6">Name</span><span class="col-6 text-dark">{{ $emergency['name'] ?? '—' }}</span></li>
            <li class="row mb-2"><span class="col-6">Phone</span><span class="col-6 text-dark">{{ $emergency['phone'] ?? '—' }}</span></li>
            <li class="row"><span class="col-6">Relation</span><span class="col-6 text-dark">{{ $emergency['relationship'] ?? '—' }}</span></li>
          </ul>
        @endif
        <hr>
        <h6 class="mb-3 fw-semibold">Account</h6>
        <div class="mb-3">
          <p class="mb-1">{{ $employee->user?->email }}</p>
          <p class="text-muted mb-0 fs-13">
            {{ $employee->user?->is_active ? 'Login enabled' : 'Login disabled' }} ·
            {{ $employee->user?->last_login_at ? 'Last seen '.$employee->user->last_login_at->diffForHumans() : 'Never signed in' }}
          </p>
        </div>
        @can('update', $employee)
          <form method="POST" action="{{ url('/employees/'.$employee->id.'/status') }}">
            @csrf
            <label class="form-label fs-13">Employment Status</label>
            <select name="employment_status" class="form-select form-select-sm mb-2" onchange="this.form.submit()">
              @foreach($statusLabel as $v => $l)<option value="{{ $v }}" @selected($status === $v)>{{ $l }}</option>@endforeach
            </select>
            <p class="text-muted mb-0 fs-12">Inactive/terminated blocks application sign-in.</p>
          </form>
        @endcan
      </div>
    </div>
  </div>

  <div class="col-xl-9">
    <ul class="nav nav-tabs nav-bordered mb-3" role="tablist">
      <li class="nav-item" role="presentation">
        <a href="#emp_tab_overview" data-bs-toggle="tab" aria-expanded="true" aria-selected="true" role="tab" class="nav-link active border-3">Overview</a>
      </li>
      <li class="nav-item" role="presentation">
        <a href="#emp_tab_projects" data-bs-toggle="tab" aria-expanded="false" aria-selected="false" role="tab" tabindex="-1" class="nav-link border-3">Projects</a>
      </li>
      <li class="nav-item" role="presentation">
        <a href="{{ url('/timeline?employee='.$employee->id) }}" class="nav-link border-3"><i class="ti ti-history me-1"></i>Activity Timeline</a>
      </li>
    </ul>
    <div class="tab-content pt-0">
      <div class="tab-pane active show" id="emp_tab_overview">
        <div class="card">
          <div class="card-header d-flex align-items-center justify-content-between flex-wrap row-gap-3">
            <h5 class="fw-semibold mb-0">Contact &amp; Employment</h5>
          </div>
          <div class="card-body">
            <div class="row g-4">
              <div class="col-md-6">
                <h6 class="fw-semibold mb-3">Contact</h6>
                <ul class="list-unstyled mb-0">
                  <li class="d-flex align-items-center mb-3"><span class="{{ $infoIcon }}"><i class="ti ti-mail fs-14"></i></span><span class="fs-14">{{ $employee->user?->email ?? '—' }}</span></li>
                  <li class="d-flex align-items-center mb-3"><span class="{{ $infoIcon }}"><i class="ti ti-phone fs-14"></i></span><span class="fs-14">{{ $employee->phone ?? '—' }}</span></li>
                  <li class="d-flex align-items-center"><span class="{{ $infoIcon }}"><i class="ti ti-id fs-14"></i></span><span class="fs-14">{{ $employee->employee_code }}</span></li>
                </ul>
              </div>
              <div class="col-md-6">
                <h6 class="fw-semibold mb-3">Employment</h6>
                <ul class="list-unstyled mb-0">
                  <li class="d-flex align-items-center mb-3"><span class="{{ $infoIcon }}"><i class="ti ti-affiliate fs-14"></i></span><span class="fs-14">{{ $employee->department?->name ?? '—' }}</span></li>
                  <li class="d-flex align-items-center mb-3"><span class="{{ $infoIcon }}"><i class="ti ti-users fs-14"></i></span><span class="fs-14">{{ $employee->team?->name ?? '—' }}</span></li>
                  <li class="d-flex align-items-center mb-3"><span class="{{ $infoIcon }}"><i class="ti ti-briefcase fs-14"></i></span><span class="fs-14">{{ $employee->designation?->name ?? '—' }}</span></li>
                  <li class="d-flex align-items-center mb-3"><span class="{{ $infoIcon }}"><i class="ti ti-user-cog fs-14"></i></span><span class="fs-14">{{ $employee->reportingManager?->user?->name ?? '—' }}</span></li>
                  <li class="d-flex align-items-center"><span class="{{ $infoIcon }}"><i class="ti ti-calendar fs-14"></i></span><span class="fs-14">Joined {{ $employee->joining_date?->format('d M Y') ?? '—' }}</span></li>
                </ul>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="tab-pane fade" id="emp_tab_projects">
        <div class="card">
          <div class="card-header d-flex align-items-center justify-content-between flex-wrap row-gap-3">
            <h5 class="fw-semibold mb-0">Assigned Projects</h5>
            <span class="badge badge-soft-primary">{{ $employee->projects->count() }}</span>
          </div>
          <div class="card-body">
            @if($employee->projects->isNotEmpty())
              <div class="table-responsive custom-table table-nowrap">
                <table class="table table-nowrap">
                  <thead class="table-light">
                    <tr><th>Project</th><th>Product</th><th>Status</th><th class="no-sort">Action</th></tr>
                  </thead>
                  <tbody>
                    @foreach($employee->projects as $p)
                      @php($pc = ['Planning' => 'secondary', 'In Progress' => 'primary', 'On Hold' => 'warning', 'Completed' => 'success', 'Cancelled' => 'danger'][$p->status] ?? 'secondary')
                      <tr>
                        <td class="fw-medium">{{ $p->name }} <span class="text-muted fs-13">({{ $p->code }})</span></td>
                        <td>{{ $p->product?->name ?? '—' }}</td>
                        <td><span class="badge badge-soft-{{ $pc }}">{{ $p->status }}</span></td>
                        <td><a href="{{ url('/projects/'.$p->id) }}" class="action-icon btn btn-icon btn-sm btn-outline-light shadow"><i class="ti ti-eye"></i></a></td>
                      </tr>
                    @endforeach
                  </tbody>
                </table>
              </div>
            @else
              <div class="text-center text-muted py-5">
                <i class="ti ti-briefcase d-block mb-2" style="font-size:2rem;"></i>
                Not assigned to any projects yet.
              </div>
            @endif
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
