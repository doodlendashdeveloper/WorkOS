@extends('layouts.app')

@section('content')
@php
  $badgeMap = ['task'=>'wo-badge-info','project'=>'wo-badge-warning','attendance'=>'wo-badge-success','employee'=>'wo-badge-primary','performance'=>'wo-badge-danger','file'=>'wo-badge-neutral','other'=>'wo-badge-neutral'];
  $iconTint = ['task'=>'text-primary','project'=>'text-warning','attendance'=>'text-success','employee'=>'text-primary','performance'=>'text-danger','file'=>'text-muted','other'=>'text-muted'];
@endphp
<div class="wo-page-header">
  <div>
    <h1 class="wo-page-title">Employee Timeline</h1>
    <p class="wo-page-subtitle">Chronological record of real workforce events — tasks, attendance, projects, and performance.</p>
  </div>
  <span class="wo-badge wo-badge-neutral">{{ number_format($total) }} events</span>
</div>

<div class="wo-card mb-3">
  <div class="p-3">
    <form method="GET" action="{{ url('/timeline') }}" class="row g-2 align-items-end">
      <div class="col-md-3">
        <label class="form-label small text-muted mb-1">Employee</label>
        <select name="employee" class="form-select form-select-sm">
          <option value="all" {{ ($filters['employee'] ?? 'all') === 'all' ? 'selected' : '' }}>All employees</option>
          @foreach($employees as $id => $name)
            <option value="{{ $id }}" {{ (string)($filters['employee'] ?? '') === (string)$id ? 'selected' : '' }}>{{ $name }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label small text-muted mb-1">Category</label>
        <select name="category" class="form-select form-select-sm">
          @foreach($categories as $k => $label)
            <option value="{{ $k }}" {{ ($filters['category'] ?? 'all') === $k ? 'selected' : '' }}>{{ $label }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label small text-muted mb-1">Search</label>
        <input type="text" name="q" class="form-control form-control-sm" placeholder="Search events…" value="{{ $filters['q'] ?? '' }}">
      </div>
      <div class="col-md-2">
        <label class="form-label small text-muted mb-1">From</label>
        <input type="date" name="from" class="form-control form-control-sm" value="{{ $filters['from'] ?? '' }}">
      </div>
      <div class="col-md-2">
        <label class="form-label small text-muted mb-1">To</label>
        <input type="date" name="to" class="form-control form-control-sm" value="{{ $filters['to'] ?? '' }}">
      </div>
      <div class="col-md-1">
        <label class="form-label small text-muted mb-1">Sort</label>
        <select name="sort" class="form-select form-select-sm">
          <option value="desc" {{ ($filters['sort'] ?? 'desc') === 'desc' ? 'selected' : '' }}>Newest</option>
          <option value="asc" {{ ($filters['sort'] ?? '') === 'asc' ? 'selected' : '' }}>Oldest</option>
        </select>
      </div>
      <div class="col-12 d-flex gap-2">
        <button class="btn btn-primary btn-sm" type="submit"><i class="ti ti-filter me-1"></i>Apply</button>
        <a href="{{ url('/timeline') }}" class="btn btn-light btn-sm">Reset</a>
      </div>
    </form>
  </div>
</div>

<div class="wo-card p-4">
  @forelse($timelineEvents as $ev)
    @php($empName = $ev['employee_id'] ? ($employees[$ev['employee_id']] ?? null) : null)
    <div class="d-flex gap-3 pb-3 mb-3 border-bottom" style="border-color: var(--wo-border) !important;">
      <div class="d-flex flex-column align-items-center" style="width: 34px;">
        <span class="rounded-circle d-inline-flex align-items-center justify-content-center {{ $iconTint[$ev['category']] ?? 'text-muted' }}" style="width:34px;height:34px;background:var(--wo-surface-2);">
          <i class="ti {{ $ev['icon'] }}"></i>
        </span>
      </div>
      <div class="flex-fill">
        <div class="d-flex flex-wrap align-items-center gap-2">
          <span class="wo-badge {{ $badgeMap[$ev['category']] ?? 'wo-badge-neutral' }}">{{ ucfirst($ev['category']) }}</span>
          <span class="fw-semibold small">{{ $ev['title'] }}</span>
        </div>
        <div class="text-muted small mt-1">
          {{ $ev['occurred_at']->format('M j, Y · H:i') }}
          @if($empName) · <span class="fw-medium text-body">{{ $empName }}</span>@endif
          @if($ev['description']) · {{ $ev['description'] }}@endif
        </div>
      </div>
    </div>
  @empty
    <div class="text-center text-muted py-5">
      <i class="ti ti-timeline fs-1 d-block mb-2"></i>
      No timeline events match the selected filters.
    </div>
  @endforelse

  @if($hasMore)
    <div class="text-center mt-2">
      <a href="{{ url('/timeline?'.http_build_query(array_merge($filters, ['page' => $page + 1]))) }}" class="btn btn-light btn-sm">Load more ({{ $total - ($page * $perPage) }} remaining)</a>
    </div>
  @endif
</div>
@endsection
