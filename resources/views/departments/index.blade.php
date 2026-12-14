@extends('layouts.app')

@section('content')
@php $statusBadge = ['active' => 'wo-badge-success', 'inactive' => 'wo-badge-neutral']; @endphp

<div class="wo-page-header">
  <div>
    <h1 class="wo-page-title">Departments</h1>
    <p class="wo-page-subtitle">{{ $stats['total'] }} department(s) · {{ $stats['employees'] }} employees · {{ $stats['teams'] }} teams.</p>
  </div>
  <div class="d-flex gap-2">
    <a href="{{ url('/teams') }}" class="btn btn-wo-outline"><i class="bi bi-people me-1"></i>Teams</a>
    @can('create', \App\Models\Organization\Department::class)
      <a href="{{ url('/departments/create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>New Department</a>
    @endcan
  </div>
</div>

@if(session('success'))<div class="alert alert-success py-2 small">{{ session('success') }}</div>@endif

<div class="row g-3 mb-4">
  <div class="col-6 col-md-2"><div class="wo-kpi-card"><div class="wo-kpi-label">Total</div><div class="wo-kpi-value">{{ $stats['total'] }}</div></div></div>
  <div class="col-6 col-md-2"><div class="wo-kpi-card"><div class="wo-kpi-label">Active</div><div class="wo-kpi-value text-success">{{ $stats['active'] }}</div></div></div>
  <div class="col-6 col-md-2"><div class="wo-kpi-card"><div class="wo-kpi-label">Inactive</div><div class="wo-kpi-value text-danger">{{ $stats['inactive'] }}</div></div></div>
  <div class="col-6 col-md-2"><div class="wo-kpi-card"><div class="wo-kpi-label">Employees</div><div class="wo-kpi-value">{{ $stats['employees'] }}</div></div></div>
  <div class="col-6 col-md-2"><div class="wo-kpi-card"><div class="wo-kpi-label">Teams</div><div class="wo-kpi-value">{{ $stats['teams'] }}</div></div></div>
  <div class="col-6 col-md-2"><div class="wo-kpi-card"><div class="wo-kpi-label">No Head</div><div class="wo-kpi-value">{{ $stats['headless'] }}</div></div></div>
</div>

<div class="wo-card p-3 mb-4">
  <form method="GET" action="{{ url('/departments') }}" class="row g-2">
    <div class="col-md-4"><input type="text" name="q" class="form-control" placeholder="Search name or code…" value="{{ $filters['q'] ?? '' }}"></div>
    <div class="col-6 col-md-2">
      <select name="status" class="form-select">
        <option value="">All statuses</option>
        <option value="active" @selected(($filters['status'] ?? '') === 'active')>Active</option>
        <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Inactive</option>
      </select>
    </div>
    <div class="col-6 col-md-2">
      <select name="sort" class="form-select">
        <option value="name" @selected(($filters['sort'] ?? 'name') === 'name')>Name</option>
        <option value="employees" @selected(($filters['sort'] ?? '') === 'employees')>Employees</option>
        <option value="created" @selected(($filters['sort'] ?? '') === 'created')>Newest</option>
      </select>
    </div>
    <div class="col-md-4 d-flex gap-2">
      <button class="btn btn-primary"><i class="bi bi-funnel me-1"></i>Filter</button>
      <a href="{{ url('/departments') }}" class="btn btn-wo-outline">Clear</a>
    </div>
  </form>
</div>

<div class="wo-card">
  <div class="wo-table-wrap">
    <table class="wo-table wo-sticky-table">
      <thead><tr><th>Department</th><th>Code</th><th>Head</th><th>Employees</th><th>Teams</th><th>Status</th><th>Created</th><th></th></tr></thead>
      <tbody>
        @forelse($departments as $d)
          <tr>
            <td><a href="{{ route('departments.show', $d) }}" class="fw-medium text-decoration-none">{{ $d->name }}</a></td>
            <td class="text-muted" style="font-size:12px;">{{ $d->code ?? '—' }}</td>
            <td>{{ $d->head?->user?->name ?? '—' }}</td>
            <td>{{ $d->employees_count }}</td>
            <td>{{ $d->teams_count }}</td>
            <td><span class="wo-badge {{ $statusBadge[$d->status] ?? 'wo-badge-neutral' }}">{{ ucfirst($d->status) }}</span></td>
            <td class="text-muted" style="font-size:12px;">{{ $d->created_at->format('M j, Y') }}</td>
            <td class="text-end">
              @can('update', $d)
                <a href="{{ url('/departments/'.$d->id.'/edit') }}" class="btn btn-sm btn-wo-outline"><i class="bi bi-pencil"></i></a>
              @endcan
            </td>
          </tr>
        @empty
          <tr><td colspan="8" class="text-center text-muted py-5">No departments found.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  @if($departments->hasPages())<div class="p-3 border-top">{{ $departments->links() }}</div>@endif
</div>
@endsection
