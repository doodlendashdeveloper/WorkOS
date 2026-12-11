@extends('layouts.app')

@section('content')
<div class="wo-page-header">
  <div>
    <h1 class="wo-page-title">Employee Timeline</h1>
    <p class="wo-page-subtitle">Workforce milestones, onboarding history, and performance calibration events.</p>
  </div>
</div>

<div class="wo-card p-4">
  @foreach($timelineEvents as $ev)
    <div class="d-flex gap-3 pb-3 mb-3 border-bottom" style="border-color: var(--wo-border) !important;">
      <div class="text-muted small text-nowrap" style="width: 95px;">{{ $ev['date'] }}</div>
      <div>
        <span class="wo-badge {{ $ev['type'] === 'Onboarding' ? 'wo-badge-info' : 'wo-badge-success' }} mb-1">{{ $ev['type'] }}</span>
        <div class="fw-semibold small">{{ $ev['title'] }}</div>
        <div class="text-muted small">{{ $ev['subtitle'] }}</div>
      </div>
    </div>
  @endforeach
</div>
@endsection
