@extends('layouts.app')

@section('content')
@php $statusBadge = ['active' => 'wo-badge-success', 'inactive' => 'wo-badge-neutral']; @endphp

<div class="wo-page-header">
  <div>
    <h1 class="wo-page-title">Teams</h1>
    <p class="wo-page-subtitle">{{ $stats['total'] }} team(s) · {{ $stats['members'] }} memberships.</p>
  </div>
  <div class="d-flex gap-2">
    <a href="{{ url('/departments') }}" class="btn btn-wo-outline"><i class="bi bi-diagram-3 me-1"></i>Departments</a>
    @can('create', \App\Models\Organization\Team::class)
      <a href="{{ url('/teams/create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>New Team</a>
    @endcan
  </div>
</div>

@if(session('success'))<div class="alert alert-success py-2 small">{{ session('success') }}</div>@endif

<div class="row g-3 mb-4">
  <div class="col-6 col-md-2"><div class="wo-kpi-card"><div class="wo-kpi-label">Total</div><div class="wo-kpi-value">{{ $stats['total'] }}</div></div></div>
  <div class="col-6 col-md-2"><div class="wo-kpi-card"><div class="wo-kpi-label">Active</div><div class="wo-kpi-value text-success">{{ $stats['active'] }}</div></div></div>
  <div class="col-6 col-md-2"><div class="wo-kpi-card"><div class="wo-kpi-label">Inactive</div><div class="wo-kpi-value text-danger">{{ $stats['inactive'] }}</div></div></div>
  <div class="col-6 col-md-2"><div class="wo-kpi-card"><div class="wo-kpi-label">Members</div><div class="wo-kpi-value">{{ $stats['members'] }}</div></div></div>
  <div class="col-6 col-md-2"><div class="wo-kpi-card"><div class="wo-kpi-label">No Lead</div><div class="wo-kpi-value">{{ $stats['leadless'] }}</div></div></div>
  <div class="col-6 col-md-2"><div class="wo-kpi-card"><div class="wo-kpi-label">Depts</div><div class="wo-kpi-value">{{ $stats['byDepartment']->count() }}</div></div></div>
</div>

<div class="wo-card p-3 mb-4">
  <form method="GET" action="{{ url('/teams') }}" class="row g-2">
    <div class="col-md-3"><input type="text" name="q" class="form-control" placeholder="Search name or code…" value="{{ $filters['q'] ?? '' }}"></div>
    <div class="col-6 col-md-2">
      <select name="department_id" class="form-select">
        <option value="">All Departments</option>
        @foreach($departments as $d)<option value="{{ $d->id }}" @selected(($filters['department_id'] ?? '') == $d->id)>{{ $d->name }}</option>@endforeach
      </select>
    </div>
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
        <option value="department" @selected(($filters['sort'] ?? '') === 'department')>Department</option>
        <option value="members" @selected(($filters['sort'] ?? '') === 'members')>Members</option>
        <option value="created" @selected(($filters['sort'] ?? '') === 'created')>Newest</option>
      </select>
    </div>
    <div class="col-6 col-md-1">
      <div class="form-check mt-1">
        <input class="form-check-input" type="checkbox" name="leadless" value="1" id="leadless" @checked(($filters['leadless'] ?? '') === '1')>
        <label class="form-check-label small" for="leadless">No lead</label>
      </div>
    </div>
    <div class="col-md-2 d-flex gap-2">
      <button class="btn btn-primary"><i class="bi bi-funnel me-1"></i>Filter</button>
      <a href="{{ url('/teams') }}" class="btn btn-wo-outline">Clear</a>
    </div>
  </form>
</div>

<div class="wo-card">
  <div class="wo-table-wrap">
    <table class="wo-table wo-sticky-table">
      <thead><tr><th>Team</th><th>Code</th><th>Department</th><th>Lead</th><th>Members</th><th>Status</th><th></th></tr></thead>
      <tbody>
        @forelse($teams as $t)
          <tr>
            <td><a href="{{ route('teams.show', $t) }}" class="fw-medium text-decoration-none">{{ $t->name }}</a></td>
            <td class="text-muted" style="font-size:12px;">{{ $t->code ?? '—' }}</td>
            <td><a href="{{ route('departments.show', $t->department) }}" class="text-decoration-none">{{ $t->department?->name ?? '—' }}</a></td>
            <td>{{ $t->lead?->user?->name ?? '—' }}</td>
            <td>{{ $t->members_count }}</td>
            <td><span class="wo-badge {{ $statusBadge[$t->status] ?? 'wo-badge-neutral' }}">{{ ucfirst($t->status) }}</span></td>
            <td class="text-end">
              @can('update', $t)
                <a href="{{ url('/teams/'.$t->id.'/edit') }}" class="btn btn-sm btn-wo-outline"><i class="bi bi-pencil"></i></a>
              @endcan
            </td>
          </tr>
        @empty
          <tr><td colspan="7" class="text-center text-muted py-5">No teams found.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  @if($teams->hasPages())<div class="p-3 border-top">{{ $teams->links() }}</div>@endif
</div>
@endsection
