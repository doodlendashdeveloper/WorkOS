@extends('layouts.app')

@section('content')
@php
  $statusBadge = ['active' => 'wo-badge-success', 'on_leave' => 'wo-badge-warning', 'inactive' => 'wo-badge-neutral', 'terminated' => 'wo-badge-danger'];
  $statusLabel = ['active' => 'Active', 'on_leave' => 'On Leave', 'inactive' => 'Inactive', 'terminated' => 'Terminated'];
  $status = $employee->employment_status ?? 'active';
  $emergency = $employee->emergency_contact ?? [];
@endphp

<div class="wo-page-header">
  <div class="d-flex align-items-center gap-3">
    @if($imageUrl)
      <img src="{{ $imageUrl }}" class="rounded-circle" width="56" height="56" style="object-fit:cover;" alt="">
    @else
      <span class="wo-avatar wo-avatar-lg">{{ strtoupper(mb_substr($employee->user?->name ?? '?', 0, 1)) }}</span>
    @endif
    <div>
      <h1 class="wo-page-title mb-1">{{ $employee->user?->name ?? 'Employee' }}</h1>
      <div class="d-flex align-items-center gap-2">
        <span class="text-muted small">{{ $employee->employee_code }}</span>
        <span class="wo-badge {{ $statusBadge[$status] ?? 'wo-badge-neutral' }}">{{ $statusLabel[$status] ?? ucfirst($status) }}</span>
      </div>
    </div>
  </div>
  <div class="d-flex gap-2">
    <a href="{{ url('/employees') }}" class="btn btn-wo-outline"><i class="bi bi-arrow-left me-1"></i>Back</a>
    @can('update', $employee)
      <a href="{{ url('/employees/'.$employee->id.'/edit') }}" class="btn btn-primary"><i class="bi bi-pencil me-1"></i>Edit</a>
    @endcan
  </div>
</div>

@if(session('success'))<div class="alert alert-success py-2 small">{{ session('success') }}</div>@endif

<div class="row g-3">
  <div class="col-lg-8">
    <div class="wo-card mb-3">
      <div class="wo-card-header"><span class="wo-card-title">Overview</span></div>
      <div class="wo-card-body">
        <div class="row g-3">
          <div class="col-md-6"><div class="text-muted" style="font-size:11px;">Email</div><div class="small fw-medium">{{ $employee->user?->email ?? '—' }}</div></div>
          <div class="col-md-6"><div class="text-muted" style="font-size:11px;">Phone</div><div class="small fw-medium">{{ $employee->phone ?? '—' }}</div></div>
          <div class="col-md-6"><div class="text-muted" style="font-size:11px;">Designation</div><div class="small fw-medium">{{ $employee->designation?->name ?? '—' }}</div></div>
          <div class="col-md-6"><div class="text-muted" style="font-size:11px;">Employee ID</div><div class="small fw-medium">{{ $employee->employee_code }}</div></div>
        </div>
      </div>
    </div>

    <div class="wo-card mb-3">
      <div class="wo-card-header"><span class="wo-card-title">Employment</span></div>
      <div class="wo-card-body">
        <div class="row g-3">
          <div class="col-md-4"><div class="text-muted" style="font-size:11px;">Department</div><div class="small fw-medium">{{ $employee->department?->name ?? '—' }}</div></div>
          <div class="col-md-4"><div class="text-muted" style="font-size:11px;">Team</div><div class="small fw-medium">{{ $employee->team?->name ?? '—' }}</div></div>
          <div class="col-md-4"><div class="text-muted" style="font-size:11px;">Work schedule</div><div class="small fw-medium">{{ $employee->workSchedule?->name ?? 'Default' }}</div></div>
          <div class="col-md-4"><div class="text-muted" style="font-size:11px;">Reporting manager</div><div class="small fw-medium">{{ $employee->reportingManager?->user?->name ?? '—' }}</div></div>
          <div class="col-md-4"><div class="text-muted" style="font-size:11px;">Joining date</div><div class="small fw-medium">{{ $employee->joining_date?->format('M j, Y') ?? '—' }}</div></div>
          <div class="col-md-4"><div class="text-muted" style="font-size:11px;">Employment status</div><div class="small fw-medium">{{ $statusLabel[$status] ?? ucfirst($status) }}</div></div>
        </div>
      </div>
    </div>

    <div class="wo-card mb-3">
      <div class="wo-card-header"><span class="wo-card-title">Skills &amp; Expertise</span></div>
      <div class="wo-card-body">
        @if(!empty($employee->skills))
          <div class="d-flex flex-wrap gap-1">
            @foreach($employee->skills as $skill)<span class="wo-badge wo-badge-primary">{{ $skill }}</span>@endforeach
          </div>
        @else
          <span class="text-muted small">No skills listed.</span>
        @endif
      </div>
    </div>

    <div class="wo-card mb-3">
      <div class="wo-card-header"><span class="wo-card-title">Assigned Projects</span></div>
      <div class="wo-card-body">
        @if($employee->projects->isNotEmpty())
          <div class="d-flex flex-wrap gap-2">
            @foreach($employee->projects as $p)
              <a href="{{ url('/projects/'.$p->id) }}" class="wo-badge wo-badge-neutral text-decoration-none">{{ $p->name }}</a>
            @endforeach
          </div>
        @else
          <span class="text-muted small">Not assigned to any projects yet.</span>
        @endif
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="wo-card mb-3">
      <div class="wo-card-header"><span class="wo-card-title">Emergency Contact</span></div>
      <div class="wo-card-body">
        @if(!empty($emergency))
          <div class="small fw-medium">{{ $emergency['name'] ?? '—' }}</div>
          <div class="text-muted" style="font-size:12px;">{{ $emergency['phone'] ?? '' }}</div>
          <div class="text-muted" style="font-size:12px;">{{ $emergency['relationship'] ?? '' }}</div>
        @else
          <span class="text-muted small">Not provided.</span>
        @endif
      </div>
    </div>

    @can('update', $employee)
    <div class="wo-card mb-3">
      <div class="wo-card-header"><span class="wo-card-title">Employment Status</span></div>
      <div class="wo-card-body">
        <form method="POST" action="{{ url('/employees/'.$employee->id.'/status') }}">
          @csrf
          <select name="employment_status" class="form-select form-select-sm mb-2" onchange="this.form.submit()">
            @foreach($statusLabel as $v => $l)<option value="{{ $v }}" @selected($status === $v)>{{ $l }}</option>@endforeach
          </select>
          <div class="text-muted" style="font-size:11px;">Inactive/terminated blocks application sign-in.</div>
        </form>
      </div>
    </div>
    @endcan

    <div class="wo-card">
      <div class="wo-card-header"><span class="wo-card-title">Account</span></div>
      <div class="wo-card-body">
        <div class="small">{{ $employee->user?->email }}</div>
        <div class="text-muted mt-1" style="font-size:11px;">
          {{ $employee->user?->is_active ? 'Login enabled' : 'Login disabled' }} ·
          {{ $employee->user?->last_login_at ? 'Last seen '.$employee->user->last_login_at->diffForHumans() : 'Never signed in' }}
        </div>
        <a href="{{ url('/admin/users/'.$employee->user?->id.'/edit') }}" class="btn btn-sm btn-wo-outline mt-2">Manage account</a>
      </div>
    </div>
  </div>
</div>
@endsection
