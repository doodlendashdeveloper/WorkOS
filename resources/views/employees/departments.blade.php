@extends('layouts.app')

@section('content')
<div class="wo-page-header">
  <div>
    <h1 class="wo-page-title">Departments &amp; Teams</h1>
    <p class="wo-page-subtitle">Organizational structure, department leads, and cross-functional team pods.</p>
  </div>
</div>

<div class="row g-3">
  @foreach($departments as $d)
    @php($lead = getEmployeeById($d['leadId'] ?? null))
    @php($members = array_values(array_filter($allEmployees, fn ($e) => ($e['departmentId'] ?? null) === ($d['id'] ?? null))))
    <div class="col-md-6">
      <div class="wo-card h-100 p-4">
        <div class="d-flex justify-content-between align-items-start mb-2">
          <div>
            <h2 class="h5 fw-semibold mb-1">{{ $d['name'] }}</h2>
            <p class="text-muted small mb-0">{{ $d['description'] }}</p>
          </div>
          <span class="wo-badge wo-badge-primary">{{ count($members) }} Members</span>
        </div>

        <div class="d-flex flex-wrap gap-1 my-3">
          @foreach($d['teams'] ?? [] as $tm)
            <span class="wo-badge wo-badge-neutral">{{ $tm }}</span>
          @endforeach
        </div>

        <div class="mb-3">
          <div class="d-flex justify-content-between small mb-1">
            <span class="text-muted">Productivity Index</span>
            <span class="fw-semibold">{{ $d['productivity'] }}%</span>
          </div>
          <div class="progress" style="height: 6px;">
            <div class="progress-bar" style="width: {{ $d['productivity'] }}%; background: var(--wo-primary);"></div>
          </div>
        </div>

        <div class="d-flex justify-content-between align-items-center pt-3 border-top" style="border-color: var(--wo-border) !important;">
          <div class="d-flex align-items-center gap-2">
            @if($lead)
              <span class="wo-avatar wo-avatar-sm" style="background-color: {{ $lead['color'] }}">{{ $lead['initials'] }}</span>
              <div class="small"><span class="text-muted">Lead:</span>
                @if(is_numeric($lead['id']))
                  <a href="{{ url('/employees/'.$lead['id']) }}" class="fw-medium text-reset">{{ $lead['name'] }}</a>
                @else
                  <span class="fw-medium">{{ $lead['name'] }}</span>
                @endif
              </div>
            @endif
          </div>
          <span class="text-muted small">Budget: {{ $d['budget'] }}</span>
        </div>
      </div>
    </div>
  @endforeach
</div>
@endsection
