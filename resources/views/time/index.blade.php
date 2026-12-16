@extends('layouts.app')

@section('content')
<div class="wo-page-header">
  <div>
    <h1 class="wo-page-title">Time Tracking</h1>
    <p class="wo-page-subtitle">Live task stopwatch, daily/weekly totals, and manual time log entry.</p>
  </div>
</div>

<!-- Live Timer Card -->
<div class="wo-card p-4 mb-4">
  <div class="row g-3 align-items-center">
    <div class="col-lg-5">
      <label class="form-label">Active Task</label>
      <select id="timerTaskSelect" class="form-select">
        @foreach($allTasks as $t)
          <option value="{{ $t->id }}" {{ (string) ($activeTimer['taskId'] ?? '') === (string) $t->id ? 'selected' : '' }}>{{ $t->reference }} — {{ $t->title }}</option>
        @endforeach
      </select>
    </div>
    <div class="col-lg-4">
      <label class="form-label">Session Note</label>
      <input type="text" id="timerDescInput" class="form-control" value="{{ $activeTimer['description'] ?? '' }}" placeholder="What are you working on?">
    </div>
    <div class="col-lg-3 text-lg-end">
      <div class="font-monospace h3 fw-bold mb-2" id="timePageClock">{{ formatDuration($activeTimerSeconds) }}</div>
      <div class="d-flex gap-2 justify-content-lg-end">
        @if($activeTimer['isRunning'] ?? false)
          <button type="button" class="btn btn-wo-outline" onclick="workosTimerAction('pause', document.getElementById('timerTaskSelect').value, document.getElementById('timerDescInput').value)">
            <i class="ti ti-player-pause me-1"></i>Pause
          </button>
        @else
          <button type="button" class="btn btn-primary" onclick="workosTimerAction('start', document.getElementById('timerTaskSelect').value, document.getElementById('timerDescInput').value)">
            <i class="ti ti-player-play me-1"></i>Start
          </button>
        @endif
        <button type="button" class="btn btn-danger text-white" style="border-radius: 8px; font-size: 0.8125rem;" onclick="workosTimerAction('stop')" {{ $activeTimerSeconds === 0 ? 'disabled' : '' }}>
          <i class="ti ti-player-stop me-1"></i>Stop &amp; Save
        </button>
      </div>
    </div>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-md-4">
    <div class="wo-kpi-card"><div class="wo-kpi-label">Today's Tracked Time</div><div class="wo-kpi-value">{{ $todayHours }} hrs</div></div>
  </div>
  <div class="col-md-4">
    <div class="wo-kpi-card"><div class="wo-kpi-label">Weekly Tracked Time</div><div class="wo-kpi-value">{{ $weekHours }} hrs</div></div>
  </div>
  <div class="col-md-4">
    <div class="wo-kpi-card"><div class="wo-kpi-label">My Logged Sessions</div><div class="wo-kpi-value">{{ $myLogsCount }}</div></div>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-4">
    <div class="wo-card p-3">
      <h2 class="wo-card-title mb-3">Manual Time Entry</h2>
      <form action="{{ url('/time-logs') }}" method="POST">
        @csrf
        <div class="mb-3">
          <label class="form-label">Task</label>
          <select name="taskId" class="form-select">
            @foreach($allTasks as $t)
              <option value="{{ $t->id }}">{{ $t->reference }} — {{ $t->title }}</option>
            @endforeach
          </select>
        </div>
        <div class="row g-2 mb-3">
          <div class="col-6">
            <label class="form-label">Date</label>
            <input type="date" name="date" class="form-control" value="{{ now()->toDateString() }}">
          </div>
          <div class="col-6">
            <label class="form-label">Minutes</label>
            <input type="number" name="durationMinutes" class="form-control" value="60" min="5" step="5">
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label">Work Summary</label>
          <textarea name="description" class="form-control" rows="2" required placeholder="Describe completed work..."></textarea>
        </div>
        <button type="submit" class="btn btn-primary w-100">Add Time Entry</button>
      </form>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="wo-card">
      <div class="wo-card-header"><h2 class="wo-card-title">Time Log History</h2></div>
      <div class="wo-table-wrap">
        <table class="wo-table wo-sticky-table">
          <thead><tr><th>Employee</th><th>Task</th><th>Date</th><th>Duration</th><th>Description</th></tr></thead>
          <tbody>
            @forelse($timeLogs as $l)
              <tr>
                <td class="fw-medium">{{ $l->employee?->user?->name ?? '—' }}</td>
                <td><a href="{{ $l->task ? url('/tasks/'.$l->task->id) : '#' }}" class="text-primary">{{ $l->task?->reference ?? '—' }}</a></td>
                <td>{{ optional($l->started_at)->format('Y-m-d') }}</td>
                <td><span class="wo-badge wo-badge-primary">{{ number_format(($l->duration_seconds ?? 0) / 3600, 1) }}h ({{ (int) round(($l->duration_seconds ?? 0) / 60) }}m)</span></td>
                <td class="text-muted">{{ $l->description }}</td>
              </tr>
            @empty
              <tr><td colspan="5" class="text-center text-muted py-4">No time logged yet.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
@endsection
