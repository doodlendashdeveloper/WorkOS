@extends('layouts.app')

@section('content')
@php $statusBadge = ['active' => 'wo-badge-success', 'inactive' => 'wo-badge-neutral']; @endphp

<div class="wo-page-header">
  <div>
    <h1 class="wo-page-title">{{ $department->name }}</h1>
    <p class="wo-page-subtitle">{{ $department->code ?? 'No code' }} · {{ ucfirst($department->status) }}</p>
  </div>
  <div class="d-flex gap-2">
    <a href="{{ url('/departments') }}" class="btn btn-wo-outline"><i class="bi bi-arrow-left me-1"></i>Back</a>
    @can('update', $department)
      <a href="{{ url('/departments/'.$department->id.'/edit') }}" class="btn btn-primary"><i class="bi bi-pencil me-1"></i>Edit</a>
    @endcan
  </div>
</div>

@if(session('success'))<div class="alert alert-success py-2 small">{{ session('success') }}</div>@endif

<div class="row g-3 mb-4">
  <div class="col-6 col-md-3"><div class="wo-kpi-card"><div class="wo-kpi-label">Employees</div><div class="wo-kpi-value">{{ $summary['employees'] }}</div></div></div>
  <div class="col-6 col-md-3"><div class="wo-kpi-card"><div class="wo-kpi-label">Active</div><div class="wo-kpi-value text-success">{{ $summary['activeEmployees'] }}</div></div></div>
  <div class="col-6 col-md-3"><div class="wo-kpi-card"><div class="wo-kpi-label">Inactive</div><div class="wo-kpi-value text-danger">{{ $summary['inactiveEmployees'] }}</div></div></div>
  <div class="col-6 col-md-3"><div class="wo-kpi-card"><div class="wo-kpi-label">Teams</div><div class="wo-kpi-value">{{ $summary['teams'] }}</div></div></div>
</div>

<div class="row g-3">
  <div class="col-lg-8">
    <div class="wo-card mb-3">
      <div class="wo-card-header"><span class="wo-card-title">Overview</span></div>
      <div class="wo-card-body">
        <div class="row g-3">
          <div class="col-md-6"><div class="text-muted" style="font-size:11px;">Department head</div><div class="small fw-medium">{{ $department->head?->user?->name ?? '—' }}</div></div>
          <div class="col-md-6"><div class="text-muted" style="font-size:11px;">Status</div><div><span class="wo-badge {{ $statusBadge[$department->status] ?? 'wo-badge-neutral' }}">{{ ucfirst($department->status) }}</span></div></div>
          <div class="col-12"><div class="text-muted" style="font-size:11px;">Description</div><div class="small">{{ $department->description ?: '—' }}</div></div>
        </div>
      </div>
    </div>

    <div class="wo-card mb-3">
      <div class="wo-card-header d-flex justify-content-between align-items-center">
        <span class="wo-card-title">Employees</span>
        <span class="text-muted" style="font-size:11px;">{{ $employees->total() }} total</span>
      </div>
      <div class="wo-table-wrap">
        <table class="wo-table">
          <thead><tr><th>Name</th><th>ID</th><th>Designation</th><th>Team</th><th>Status</th></tr></thead>
          <tbody>
            @forelse($employees as $e)
              <tr>
                <td><a href="{{ is_numeric($e->id) ? url('/employees/'.$e->id) : '#' }}" class="fw-medium text-decoration-none">{{ $e->user?->name ?? '—' }}</a></td>
                <td class="text-muted" style="font-size:12px;">{{ $e->employee_code }}</td>
                <td>{{ $e->designation?->name ?? '—' }}</td>
                <td>{{ $e->team?->name ?? '—' }}</td>
                <td><span class="wo-badge {{ $e->employment_status === 'active' ? 'wo-badge-success' : 'wo-badge-neutral' }}">{{ ucfirst(str_replace('_', ' ', $e->employment_status)) }}</span></td>
              </tr>
            @empty
              <tr><td colspan="5" class="text-center text-muted py-4">No employees in this department.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
      @if($employees->hasPages())<div class="p-3 border-top">{{ $employees->links() }}</div>@endif
    </div>
  </div>

  <div class="col-lg-4">
    <div class="wo-card mb-3">
      <div class="wo-card-header"><span class="wo-card-title">Teams</span></div>
      <div class="wo-card-body">
        @forelse($teams as $t)
          <a href="{{ route('teams.show', $t) }}" class="d-flex justify-content-between align-items-center py-2 text-reset text-decoration-none border-bottom" style="border-color: var(--wo-border) !important;">
            <div>
              <div class="small fw-medium">{{ $t->name }}</div>
              <div class="text-muted" style="font-size:11px;">{{ $t->lead?->user?->name ?? 'No lead' }} · {{ $t->members->count() }} members</div>
            </div>
            <span class="wo-badge {{ $t->status === 'active' ? 'wo-badge-success' : 'wo-badge-neutral' }}">{{ ucfirst($t->status) }}</span>
          </a>
        @empty
          <span class="text-muted small">No teams in this department.</span>
        @endforelse
        <a href="{{ url('/teams/create?department_id='.$department->id) }}" class="btn btn-sm btn-wo-outline mt-2"><i class="bi bi-plus-lg me-1"></i>New Team</a>
      </div>
    </div>

    @if($department->designations->isNotEmpty())
    <div class="wo-card">
      <div class="wo-card-header"><span class="wo-card-title">Designations</span></div>
      <div class="wo-card-body">
        <div class="d-flex flex-wrap gap-1">
          @foreach($department->designations as $d)<span class="wo-badge wo-badge-neutral">{{ $d->name }}</span>@endforeach
        </div>
      </div>
    </div>
    @endif
  </div>
</div>
@endsection
