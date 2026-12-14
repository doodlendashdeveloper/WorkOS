@extends('layouts.app')

@section('content')
@php($mgr = $project->manager?->user)

<div class="wo-page-header">
  <div>
    <div class="d-flex align-items-center gap-2 mb-1">
      <span class="wo-badge wo-badge-neutral">{{ $project->code }}</span>
      <span class="wo-badge {{ statusBadgeClass($project->status) }}">{{ $project->status }}</span>
      <span class="wo-badge {{ statusBadgeClass($project->priority) }}">{{ $project->priority }}</span>
    </div>
    <h1 class="wo-page-title">{{ $project->name }}</h1>
    <p class="wo-page-subtitle">{{ $project->department?->name ?? '—' }} · Lead: {{ $mgr?->name ?? '—' }} · Due {{ optional($project->target_date)->format('Y-m-d') ?? '—' }}</p>
  </div>
  <div class="d-flex gap-2">
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#quickTaskModal">
      <i class="bi bi-plus-lg me-1"></i>Add Task
    </button>
  </div>
</div>

<!-- Project Workspace Tabs -->
<div class="wo-tabs">
  @php($tabs = [
    ['key' => 'overview', 'label' => 'Overview', 'icon' => 'bi-info-circle'],
    ['key' => 'tasks', 'label' => 'Tasks ('.$projectTasks->count().')', 'icon' => 'bi-list-task'],
    ['key' => 'kanban', 'label' => 'Kanban', 'icon' => 'bi-kanban'],
    ['key' => 'milestones', 'label' => 'Milestones ('.$projectMilestones->count().')', 'icon' => 'bi-flag'],
    ['key' => 'files', 'label' => 'Files', 'icon' => 'bi-folder2'],
    ['key' => 'calendar', 'label' => 'Calendar', 'icon' => 'bi-calendar3'],
    ['key' => 'activity', 'label' => 'Activity', 'icon' => 'bi-activity'],
  ])
  @foreach($tabs as $t)
    <a href="{{ url('/projects/'.$project->id) }}?tab={{ $t['key'] }}" class="wo-tab-link {{ $tab === $t['key'] ? 'active' : '' }}">
      <i class="bi {{ $t['icon'] }} me-1"></i>{{ $t['label'] }}
    </a>
  @endforeach
</div>

@if($tab === 'overview')
  <div class="row g-3">
    <div class="col-lg-8">
      <div class="wo-card mb-3">
        <div class="wo-card-header"><h2 class="wo-card-title">Project Scope &amp; Objectives</h2></div>
        <div class="wo-card-body">
          <p class="mb-3">{{ $project->description ?: 'No description provided.' }}</p>
          <div class="row g-3">
            <div class="col-sm-4">
              <div class="p-3 rounded" style="background: var(--wo-surface-subtle);">
                <div class="text-muted small">Overall Progress</div>
                <div class="h4 fw-bold mb-1">{{ (float) $project->progress }}%</div>
                <div class="progress" style="height: 6px;"><div class="progress-bar" style="width: {{ (float) $project->progress }}%; background: var(--wo-primary);"></div></div>
              </div>
            </div>
            <div class="col-sm-4">
              <div class="p-3 rounded" style="background: var(--wo-surface-subtle);">
                <div class="text-muted small">Allocated Budget</div>
                <div class="h4 fw-bold mb-0">{{ $project->budget !== null ? '$'.number_format((float) $project->budget) : '—' }}</div>
              </div>
            </div>
            <div class="col-sm-4">
              <div class="p-3 rounded" style="background: var(--wo-surface-subtle);">
                <div class="text-muted small">Timeline</div>
                <div class="fw-semibold small mt-1">{{ optional($project->start_date)->format('Y-m-d') ?? '—' }} → {{ optional($project->target_date)->format('Y-m-d') ?? '—' }}</div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
    <div class="col-lg-4">
      <div class="wo-card">
        <div class="wo-card-header"><h2 class="wo-card-title">Assigned Team</h2></div>
        <div class="wo-card-body">
          @forelse($project->employees as $member)
            <a href="{{ url('/employees/'.$member->id) }}" class="d-flex align-items-center gap-2 mb-3 text-reset">
              <span class="wo-avatar">{{ strtoupper(mb_substr($member->user?->name ?? '?', 0, 1)) }}</span>
              <div>
                <div class="fw-medium small">{{ $member->user?->name ?? '—' }}</div>
                <div class="text-muted" style="font-size: 11px;">{{ $member->designation?->name ?? $member->pivot?->role ?? '' }}</div>
              </div>
            </a>
          @empty
            <p class="text-muted small mb-0">No team members assigned.</p>
          @endforelse
        </div>
      </div>
    </div>
  </div>
@elseif($tab === 'tasks')
  <div class="wo-card">
    <div class="wo-table-wrap">
      <table class="wo-table wo-sticky-table">
        <thead>
          <tr><th>Task</th><th>Assignee</th><th>Priority</th><th>Status</th><th>Due Date</th><th>Hours</th></tr>
        </thead>
        <tbody>
          @forelse($projectTasks as $t)
            <tr>
              <td><a href="{{ url('/tasks/'.$t->id) }}" class="fw-medium text-reset">{{ $t->reference }} — {{ $t->title }}</a></td>
              <td>{{ $t->assignee?->user?->name ?? 'Unassigned' }}</td>
              <td><span class="wo-badge {{ statusBadgeClass($t->priority) }}">{{ $t->priority }}</span></td>
              <td><span class="wo-badge {{ statusBadgeClass($t->status?->name) }}">{{ $t->status?->name }}</span></td>
              <td>{{ optional($t->due_date)->format('Y-m-d') ?? '—' }}</td>
              <td>{{ $t->logged_hours }} / {{ $t->estimated_hours }}h</td>
            </tr>
          @empty
            <tr><td colspan="6" class="text-center text-muted py-4">No tasks in this project yet.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@elseif($tab === 'kanban')
  <div class="wo-kanban-board">
    @foreach($kanbanColumns as $col)
      @php($colTasks = $projectTasks->where('status_id', $col->id))
      <div class="wo-kanban-col">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <span class="fw-semibold small">{{ $col->name }}</span>
          <span class="wo-badge wo-badge-neutral">{{ $colTasks->count() }}</span>
        </div>
        @foreach($colTasks as $t)
          <a href="{{ url('/tasks/'.$t->id) }}" class="wo-kanban-card d-block text-reset">
            <div class="d-flex justify-content-between mb-1">
              <span class="text-muted" style="font-size: 11px;">{{ $t->reference }}</span>
              <span class="wo-badge {{ statusBadgeClass($t->priority) }}">{{ $t->priority }}</span>
            </div>
            <div class="fw-medium small">{{ $t->title }}</div>
          </a>
        @endforeach
      </div>
    @endforeach
  </div>
@elseif($tab === 'milestones')
  <div class="wo-card">
    <div class="wo-table-wrap">
      <table class="wo-table">
        <thead><tr><th>Milestone</th><th>Owner</th><th>Due Date</th><th>Progress</th><th>Status</th></tr></thead>
        <tbody>
          @forelse($projectMilestones as $m)
            <tr>
              <td class="fw-medium">{{ $m->title }}</td>
              <td>{{ $m->owner?->user?->name ?? '—' }}</td>
              <td>{{ optional($m->due_date)->format('Y-m-d') ?? '—' }}</td>
              <td>{{ $m->progressPercent() }}%</td>
              <td><span class="wo-badge {{ statusBadgeClass($m->status) }}">{{ $m->status }}</span></td>
            </tr>
          @empty
            <tr><td colspan="5" class="text-center text-muted py-4">No milestones defined.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@elseif($tab === 'files')
  <div class="row g-3">
    @forelse($projectFiles as $f)
      <div class="col-md-3">
        <div class="wo-card p-3">
          <i class="bi bi-file-earmark-text fs-4 text-primary d-block mb-2"></i>
          <div class="fw-medium small text-truncate">{{ $f->name }}</div>
          <div class="text-muted" style="font-size: 11px;">{{ app(\App\Services\FileService::class)->humanSize((int) $f->size_bytes) }} · {{ $f->updated_at?->format('Y-m-d') }}</div>
        </div>
      </div>
    @empty
      <div class="col-12"><p class="text-muted small">No files linked to this project.</p></div>
    @endforelse
  </div>
@elseif($tab === 'calendar')
  <div class="wo-card p-3">
    @forelse($projectEvents as $ev)
      <div class="d-flex justify-content-between align-items-center py-2 border-bottom" style="border-color: var(--wo-border) !important;">
        <div>
          <div class="fw-medium small">{{ $ev->title }}</div>
          <div class="text-muted" style="font-size: 12px;">{{ optional($ev->start_at)->format('Y-m-d H:i') }} · {{ $ev->location }}</div>
        </div>
        <span class="wo-badge wo-badge-primary">{{ $ev->type }}</span>
      </div>
    @empty
      <p class="text-muted small mb-0">No calendar events linked to this project.</p>
    @endforelse
  </div>
@else
  <div class="wo-card p-3">
    @forelse($projectActivity as $a)
      <div class="d-flex justify-content-between py-2 border-bottom" style="border-color: var(--wo-border) !important;">
        <div class="small"><span class="fw-semibold">{{ $a->actor?->name ?? 'System' }}</span> — {{ $a->description }}</div>
        <span class="text-muted" style="font-size: 11px;">{{ optional($a->created_at)->format('Y-m-d H:i') }}</span>
      </div>
    @empty
      <p class="text-muted small mb-0">No activity recorded yet.</p>
    @endforelse
  </div>
@endif
@endsection
