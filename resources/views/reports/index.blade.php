@extends('layouts.app')

@section('content')
<div class="wo-page-header">
  <div>
    <h1 class="wo-page-title">Reports &amp; Analytics</h1>
    <p class="wo-page-subtitle">Dynamic workforce reports generated from live WorksOS data.</p>
  </div>
  <a href="{{ url('/reports/export?'.http_build_query(array_merge(['type'=>$type], array_filter($filters)))) }}" class="btn btn-primary">
    <i class="ti ti-download me-1"></i>Export CSV
  </a>
</div>

<div class="wo-card p-3 mb-3">
  <form method="GET" action="{{ url('/reports') }}" class="row g-2 align-items-end">
    <div class="col-md-3">
      <label class="form-label small text-muted mb-1">Report</label>
      <select name="type" class="form-select form-select-sm" onchange="this.form.submit()">
        @foreach($reportTypes as $k => $label)
          <option value="{{ $k }}" {{ $type === $k ? 'selected' : '' }}>{{ $label }}</option>
        @endforeach
      </select>
    </div>
    <div class="col-md-2">
      <label class="form-label small text-muted mb-1">Department</label>
      <select name="department" class="form-select form-select-sm">
        <option value="">All</option>
        @foreach($departments as $d)
          <option value="{{ $d->name }}" {{ ($filters['department'] ?? '') === $d->name ? 'selected' : '' }}>{{ $d->name }}</option>
        @endforeach
      </select>
    </div>
    <div class="col-md-2">
      <label class="form-label small text-muted mb-1">Employee</label>
      <select name="employee" class="form-select form-select-sm">
        <option value="">All</option>
        @foreach($employees as $e)
          <option value="{{ $e->id }}" {{ (string)($filters['employee'] ?? '') === (string)$e->id ? 'selected' : '' }}>{{ $e->name }}</option>
        @endforeach
      </select>
    </div>
    <div class="col-md-2">
      <label class="form-label small text-muted mb-1">Project</label>
      <select name="project" class="form-select form-select-sm">
        <option value="">All</option>
        @foreach($projects as $p)
          <option value="{{ $p->id }}" {{ (string)($filters['project'] ?? '') === (string)$p->id ? 'selected' : '' }}>{{ $p->name }}</option>
        @endforeach
      </select>
    </div>
    <div class="col-md-1"><label class="form-label small text-muted mb-1">From</label><input type="date" name="from" class="form-control form-control-sm" value="{{ $filters['from'] ?? '' }}"></div>
    <div class="col-md-1"><label class="form-label small text-muted mb-1">To</label><input type="date" name="to" class="form-control form-control-sm" value="{{ $filters['to'] ?? '' }}"></div>
    <div class="col-md-1"><button class="btn btn-primary btn-sm w-100" type="submit">Run</button></div>
  </form>
</div>

@php $summaryKeys = array_keys($report['summary']); @endphp
<div class="row g-3 mb-3">
  @foreach($summaryKeys as $k)
    <div class="col-md-3">
      <div class="wo-kpi-card">
        <div class="wo-kpi-label">{{ $k }}</div>
        <div class="wo-kpi-value" style="font-size:1.3rem;">{{ $report['summary'][$k] }}</div>
      </div>
    </div>
  @endforeach
</div>

<div class="wo-card">
  <div class="wo-card-header"><h2 class="wo-card-title">{{ $report['title'] }}</h2></div>
  <div class="wo-table-wrap">
    <table class="wo-table">
      <thead><tr>
        <th>#</th>
        @foreach($report['columns'] as $c)<th>{{ $c }}</th>@endforeach
      </tr></thead>
      <tbody>
        @forelse($report['rows'] as $i => $row)
          <tr><td class="text-muted">{{ $i + 1 }}</td>@foreach($row as $cell)<td>{{ $cell ?? '—' }}</td>@endforeach</tr>
        @empty
          <tr><td colspan="{{ count($report['columns']) + 1 }}" class="text-center text-muted py-5">No records for this report and filter set.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  <div class="p-3 text-muted small">Showing {{ count($report['rows']) }} records — exports include the full filtered dataset.</div>
</div>
@endsection
