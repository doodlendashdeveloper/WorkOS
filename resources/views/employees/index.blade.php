@extends('layouts.app')

@section('content')
@php
  $statusBadge = ['active' => 'wo-badge-success', 'on_leave' => 'wo-badge-warning', 'inactive' => 'wo-badge-neutral', 'terminated' => 'wo-badge-danger'];
  $statusLabel = ['active' => 'Active', 'on_leave' => 'On Leave', 'inactive' => 'Inactive', 'terminated' => 'Terminated'];
@endphp

<div class="wo-page-header">
  <div>
    <h1 class="wo-page-title">Employees</h1>
    <p class="wo-page-subtitle">{{ $stats['total'] }} employee(s) in scope.</p>
  </div>
  <div class="d-flex gap-2">
    <a href="{{ url('/departments') }}" class="btn btn-wo-outline"><i class="bi bi-diagram-3 me-1"></i>Departments</a>
    @can('create', \App\Models\Organization\EmployeeProfile::class)
      <a href="{{ url('/employees/create') }}" class="btn btn-primary"><i class="bi bi-person-plus me-1"></i>Add Employee</a>
    @endcan
  </div>
</div>

@if(session('success'))<div class="alert alert-success py-2 small">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger py-2 small">{{ $errors->first() }}</div>@endif

{{-- Stats --}}
<div class="row g-3 mb-4">
  <div class="col-6 col-md-3">
    <div class="wo-kpi-card"><div class="wo-kpi-label">Total</div><div class="wo-kpi-value">{{ $stats['total'] }}</div></div>
  </div>
  <div class="col-6 col-md-3">
    <div class="wo-kpi-card"><div class="wo-kpi-label">Active</div><div class="wo-kpi-value text-success">{{ $stats['active'] }}</div></div>
  </div>
  <div class="col-6 col-md-3">
    <div class="wo-kpi-card"><div class="wo-kpi-label">Inactive / Terminated</div><div class="wo-kpi-value text-danger">{{ $stats['inactive'] }}</div></div>
  </div>
  <div class="col-6 col-md-3">
    <div class="wo-kpi-card"><div class="wo-kpi-label">Recently Joined</div><div class="wo-kpi-value" style="font-size:1.4rem;">{{ $stats['recent']->count() }}</div></div>
  </div>
</div>

{{-- Filters --}}
<div class="wo-card p-3 mb-4">
  <form method="GET" action="{{ url('/employees') }}">
    <input type="hidden" name="sort" value="{{ $filters['sort'] ?? 'name' }}">
    <div class="row g-2">
      <div class="col-md-3">
        <input type="text" name="q" class="form-control" placeholder="Search name, ID, email, phone…" value="{{ $filters['q'] ?? '' }}">
      </div>
      <div class="col-6 col-md-2">
        <select name="department_id" class="form-select">
          <option value="">All Departments</option>
          @foreach($departments as $d)<option value="{{ $d->id }}" @selected(($filters['department_id'] ?? '') == $d->id)>{{ $d->name }}</option>@endforeach
        </select>
      </div>
      <div class="col-6 col-md-2">
        <select name="team_id" class="form-select">
          <option value="">All Teams</option>
          @foreach($teams as $t)<option value="{{ $t->id }}" @selected(($filters['team_id'] ?? '') == $t->id)>{{ $t->name }}</option>@endforeach
        </select>
      </div>
      <div class="col-6 col-md-2">
        <select name="designation_id" class="form-select">
          <option value="">All Designations</option>
          @foreach($designations as $d)<option value="{{ $d->id }}" @selected(($filters['designation_id'] ?? '') == $d->id)>{{ $d->name }}</option>@endforeach
        </select>
      </div>
      <div class="col-6 col-md-1">
        <select name="employment_status" class="form-select">
          <option value="">Status</option>
          @foreach($statuses as $v => $l)<option value="{{ $v }}" @selected(($filters['employment_status'] ?? '') === $v)>{{ $l }}</option>@endforeach
        </select>
      </div>
      <div class="col-6 col-md-1">
        <select name="sort" class="form-select" onchange="this.form.submit()">
          <option value="name" @selected(($filters['sort'] ?? 'name') === 'name')>Name ↑</option>
          <option value="name_desc" @selected(($filters['sort'] ?? '') === 'name_desc')>Name ↓</option>
          <option value="employee_code" @selected(($filters['sort'] ?? '') === 'employee_code')>ID</option>
          <option value="joining_date" @selected(($filters['sort'] ?? '') === 'joining_date')>Joined</option>
          <option value="employment_status" @selected(($filters['sort'] ?? '') === 'employment_status')>Status</option>
        </select>
      </div>
      <div class="col-6 col-md-1 d-flex gap-1">
        <button class="btn btn-primary flex-fill" type="submit"><i class="bi bi-funnel"></i></button>
        <a href="{{ url('/employees') }}" class="btn btn-wo-outline" title="Clear filters"><i class="bi bi-x-lg"></i></a>
      </div>
    </div>
    <div class="row g-2 mt-1">
      <div class="col-6 col-md-2">
        <input type="date" name="joined_from" class="form-control form-control-sm" value="{{ $filters['joined_from'] ?? '' }}" title="Joined from">
      </div>
      <div class="col-6 col-md-2">
        <input type="date" name="joined_to" class="form-control form-control-sm" value="{{ $filters['joined_to'] ?? '' }}" title="Joined to">
      </div>
    </div>
  </form>
</div>

{{-- Table --}}
<div class="wo-card">
  <div class="wo-table-wrap">
    <table class="wo-table wo-sticky-table">
      <thead>
        <tr>
          <th>Employee</th><th>ID</th><th>Department</th><th>Designation</th><th>Team</th><th>Joined</th><th>Status</th><th class="text-end">Actions</th>
        </tr>
      </thead>
      <tbody>
        @forelse($employees as $e)
          @php($status = $e->employment_status ?? 'active')
          <tr>
            <td>
              <div class="d-flex align-items-center gap-2">
                @if($imageUrl($e))
                  <img src="{{ $imageUrl($e) }}" class="rounded-circle" width="34" height="34" style="object-fit:cover;" alt="">
                @else
                  <span class="wo-avatar wo-avatar-sm">{{ strtoupper(mb_substr($e->user?->name ?? '?', 0, 1)) }}</span>
                @endif
                <div>
                  <a href="{{ route('employees.show', $e) }}" class="fw-medium text-decoration-none">{{ $e->user?->name ?? '—' }}</a>
                  <div class="text-muted" style="font-size:11px;">{{ $e->user?->email }}</div>
                </div>
              </div>
            </td>
            <td class="text-muted" style="font-size:12px;">{{ $e->employee_code }}</td>
            <td>{{ $e->department?->name ?? '—' }}</td>
            <td>{{ $e->designation?->name ?? '—' }}</td>
            <td>{{ $e->team?->name ?? '—' }}</td>
            <td class="text-muted" style="font-size:12px;">{{ $e->joining_date?->format('M j, Y') ?? '—' }}</td>
            <td><span class="wo-badge {{ $statusBadge[$status] ?? 'wo-badge-neutral' }}">{{ $statusLabel[$status] ?? ucfirst($status) }}</span></td>
            <td class="text-end">
              <div class="d-inline-flex gap-1">
                @can('update', $e)
                  <a href="{{ route('employees.show', $e) }}" class="btn btn-sm btn-wo-outline" title="View"><i class="bi bi-eye"></i></a>
                  <a href="{{ url('/employees/'.$e->id.'/edit') }}" class="btn btn-sm btn-wo-outline" title="Edit"><i class="bi bi-pencil"></i></a>
                @else
                  <a href="{{ route('employees.show', $e) }}" class="btn btn-sm btn-wo-outline" title="View"><i class="bi bi-eye"></i></a>
                @endcan
              </div>
            </td>
          </tr>
        @empty
          <tr><td colspan="8" class="text-center text-muted py-5">
            <i class="bi bi-people" style="font-size:2rem;"></i>
            <div class="mt-2">No employees found.</div>
            <div class="small">Adjust filters or <a href="{{ url('/employees') }}">clear them</a>.</div>
          </td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  @if($employees->hasPages())
    <div class="p-3 border-top">{{ $employees->links() }}</div>
  @endif
</div>
@endsection
