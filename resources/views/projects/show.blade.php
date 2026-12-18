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
    @can('delete', $project)
      <form method="POST" action="{{ route('projects.destroy', $project) }}" data-confirm="Delete this project? This cannot be undone." data-confirm-btn="Yes, delete">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn btn-wo-outline text-danger"><i class="ti ti-trash me-1"></i>Delete Project</button>
      </form>
    @endcan
    @can('update', $project)
      <a href="{{ route('projects.edit', $project) }}" class="btn btn-wo-outline"><i class="ti ti-pencil me-1"></i>Edit Project</a>
    @endcan
    @can('create', \App\Models\Tasks\Task::class)
      @can('view', $project)
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#quickTaskModal" data-project-id="{{ $project->id }}">
          <i class="ti ti-plus me-1"></i>Add Task
        </button>
      @endcan
    @endcan
  </div>
</div>

<!-- Project Workspace Tabs -->
<div class="wo-tabs">
  @php($tabs = [
    ['key' => 'overview', 'label' => 'Overview', 'icon' => 'ti-info-circle'],
    ['key' => 'tasks', 'label' => 'Tasks ('.$projectTasks->count().')', 'icon' => 'ti-list-check'],
    ['key' => 'kanban', 'label' => 'Kanban', 'icon' => 'ti-layout-kanban'],
    ['key' => 'milestones', 'label' => 'Milestones ('.$projectMilestones->count().')', 'icon' => 'ti-flag'],
    ['key' => 'files', 'label' => 'Files', 'icon' => 'ti-folders'],
    ['key' => 'calendar', 'label' => 'Calendar', 'icon' => 'ti-calendar'],
    ['key' => 'activity', 'label' => 'Activity', 'icon' => 'ti-activity'],
  ])
  @foreach($tabs as $t)
    <a href="{{ url('/projects/'.$project->id) }}?tab={{ $t['key'] }}" class="wo-tab-link {{ $tab === $t['key'] ? 'active' : '' }}">
      <i class="ti {{ $t['icon'] }} me-1" aria-hidden="true"></i>{{ $t['label'] }}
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
              <td>{{ $t->assignees->pluck('user.name')->filter()->implode(', ') ?: 'Unassigned' }}</td>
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
  <?php
    $statusDot = function ($col) {
      $c = strtolower($col->color ?? $col->slug ?? '');
      return match (true) {
        str_contains($c, 'green') => '#16A34A',
        str_contains($c, 'red') => '#DC2626',
        str_contains($c, 'yellow') || str_contains($c, 'amber') || str_contains($c, 'orange') => '#F59E0B',
        str_contains($c, 'blue') => '#3B82F6',
        str_contains($c, 'purple') => '#8B5CF6',
        str_contains($c, 'gray') || str_contains($c, 'grey') => '#9CA3AF',
        default => '#E41F07',
      };
    };
    $prioBadge = fn ($p) => match (strtolower((string) $p)) {
      'low' => 'wo-badge-success', 'medium' => 'wo-badge-warning',
      'high' => 'wo-badge-danger', 'critical' => 'wo-badge-danger pboard-prio-urgent',
      default => 'wo-badge-neutral',
    };
  ?>
  <div class="card mb-3 pboard-shell">
    <div class="pboard-toolbar d-flex flex-wrap align-items-center gap-2 px-3 py-2">
      <input type="text" id="pkSearch" class="form-control form-control-sm pboard-select" style="max-width: 200px;" placeholder="Search tasks...">
      <select id="pkPriority" class="form-select form-select-sm pboard-select" style="width: auto;">
        <option value="">All Priorities</option>
        <option value="low">Low</option><option value="medium">Medium</option>
        <option value="high">High</option><option value="critical">Critical</option>
      </select>
      <select id="pkAssignee" class="form-select form-select-sm pboard-select" style="width: auto;">
        <option value="">All Assignees</option>
        @foreach($project->employees as $emp)
          <option value="{{ $emp->id }}">{{ $emp->user?->name ?? $emp->employee_code }}</option>
        @endforeach
      </select>
      <label class="form-check form-check-inline small text-muted mb-0 ms-auto">
        <input class="form-check-input" type="checkbox" id="pkOverdue"> Overdue only
      </label>
      @can('create', \App\Models\Tasks\Task::class)
        @can('view', $project)
          <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#quickTaskModal" data-project-id="{{ $project->id }}">
            <i class="ti ti-plus me-1"></i>New Task
          </button>
        @endcan
      @endcan
    </div>
  </div>
  <div class="pboard-board" id="projectKanban" style="border:1px solid var(--wo-border); border-radius:12px;">
    @foreach($kanbanColumns as $col)
      @php($colTasks = $projectTasks->where('status_id', $col->id))
      <div class="pboard-col" data-status="{{ $col->name }}">
        <div class="pboard-col-header d-flex align-items-center gap-2">
          <span class="pboard-dot" style="background: {{ $statusDot($col) }};"></span>
          <span class="fw-semibold small">{{ $col->name }}</span>
          <span class="pboard-count">{{ str_pad($colTasks->count(), 2, '0', STR_PAD_LEFT) }}</span>
        </div>
        <div class="pboard-list">
          @forelse($colTasks as $t)
            @php($pct = $t->estimated_hours > 0 ? min(100, round(($t->logged_hours / $t->estimated_hours) * 100)) : ($t->progress ?? 0))
            @php($taskOverdue = $t->due_date && $t->due_date->isPast() && ! ($t->status?->is_closed))
            @php($canDrag = auth()->user()->can('update', $t))
            <div class="pboard-card pk-task {{ $canDrag ? 'can-drag' : '' }}" draggable="{{ $canDrag ? 'true' : 'false' }}"
               data-task-id="{{ $t->id }}"
               data-title="{{ strtolower($t->title) }}"
               data-priority="{{ strtolower($t->priority) }}"
               data-assignees="{{ $t->assignees->pluck('id')->implode(',') }}"
               data-overdue="{{ $taskOverdue ? '1' : '0' }}">
              <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="pboard-prio {{ $prioBadge($t->priority) }}">{{ $t->priority ?? '—' }}</span>
                <i class="ti ti-grip-vertical text-muted" style="font-size: 14px; opacity: .45; {{ $canDrag ? 'cursor: grab;' : '' }}"></i>
              </div>
              <a href="{{ url('/tasks/'.$t->id) }}" class="pboard-card-link text-reset text-decoration-none">
                <div class="fw-semibold small mb-2" style="font-size: 0.82rem;">{{ $t->title }}</div>
                <div class="pboard-info">
                  <div><span class="pboard-info-label">Assignee</span>
                    <span class="pboard-info-value text-truncate d-block">{{ $t->assignees->pluck('user.name')->filter()->implode(', ') ?: 'Unassigned' }}</span></div>
                  <div><span class="pboard-info-label">Due</span>
                    <span class="pboard-info-value {{ $taskOverdue ? 'text-danger' : '' }}">{{ $t->due_date?->format('d M') ?? '—' }}</span>
                    @if($taskOverdue)<span class="wo-badge wo-badge-danger" style="font-size: 9px; padding: 1px 5px;">Overdue</span>@endif</div>
                  <div><span class="pboard-info-label">Hours</span>
                    <span class="pboard-info-value">{{ $t->logged_hours }}/{{ $t->estimated_hours }}h</span></div>
                </div>
                <div class="pboard-progress"><div class="pboard-progress-bar" style="width: {{ $pct }}%;"></div></div>
              </a>
              <div class="pboard-footer">
                <div class="wo-avatar-stack">
                  @foreach($t->assignees->take(3) as $a)
                    @php($uname = $a->user?->name ?? '?')
                    <span class="wo-avatar wo-avatar-sm" title="{{ $uname }}">{{ strtoupper(mb_substr($uname, 0, 1)) }}</span>
                  @endforeach
                  @if($t->assignees->count() > 3)<span class="wo-avatar wo-avatar-sm wo-avatar-more">+{{ $t->assignees->count() - 3 }}</span>@endif
                </div>
                <span class="pboard-meta"><i class="ti ti-list-check"></i> {{ $t->subtasks_count }} subtasks</span>
              </div>
            </div>
          @empty
            <div class="pboard-empty">No tasks</div>
          @endforelse
        </div>
      </div>
    @endforeach
  </div>
@elseif($tab === 'milestones')
  <div class="d-flex justify-content-end mb-3">
    @can('create', \App\Models\Projects\Milestone::class)
      @can('view', $project)
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#projectMilestoneModal">
          <i class="ti ti-plus me-1"></i>Add Milestone
        </button>
      @endcan
    @endcan
  </div>
  <div class="wo-card">
    <div class="wo-table-wrap">
      <table class="wo-table">
        <thead><tr><th>#</th><th>Milestone</th><th>Owner</th><th>Due Date</th><th>Progress</th><th>Status</th><th>Action</th></tr></thead>
        <tbody>
          @forelse($projectMilestones as $sequence => $m)
            <tr>
              <td>{{ $sequence + 1 }}</td>
              <td class="fw-medium">{{ $m->title }}</td>
              <td>{{ $m->owner?->user?->name ?? '—' }}</td>
              <td>{{ optional($m->due_date)->format('Y-m-d') ?? '—' }}</td>
              <td>{{ $m->progressPercent() }}%</td>
              <td><span class="wo-badge {{ statusBadgeClass($m->status) }}">{{ $m->status }}</span></td>
              <td>
                @can('update', $m)
                  <a href="{{ route('milestones.edit', ['milestone' => $m, 'return_to_project' => 1]) }}" class="btn btn-wo-outline btn-sm" title="Edit milestone" aria-label="Edit milestone {{ $m->title }}"><i class="ti ti-pencil" aria-hidden="true"></i></a>
                @endcan
                @can('delete', $m)
                  <form action="{{ route('milestones.destroy', $m) }}" method="POST" class="d-inline" data-confirm="Delete {{ $m->title }}? This cannot be undone." data-confirm-btn="Yes, delete">
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="return_to_project" value="1">
                    <button type="submit" class="btn btn-wo-outline btn-sm text-danger" title="Delete milestone" aria-label="Delete milestone {{ $m->title }}"><i class="ti ti-trash" aria-hidden="true"></i></button>
                  </form>
                @endcan
              </td>
            </tr>
          @empty
            <tr><td colspan="7" class="text-center text-muted py-4">No milestones defined.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
  @can('create', \App\Models\Projects\Milestone::class)
    @can('view', $project)
      <div class="modal fade" id="projectMilestoneModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
          <form class="modal-content" action="{{ url('/milestones') }}" method="POST">
            @csrf
            <input type="hidden" name="project_id" value="{{ $project->id }}">
            <input type="hidden" name="return_to_project" value="1">
            <div class="modal-header">
              <h5 class="modal-title fw-semibold">Add Milestone</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
              <div class="mb-3">
                <label for="projectMilestoneTitle" class="form-label">Milestone title</label>
                <input id="projectMilestoneTitle" type="text" name="title" class="form-control" maxlength="191" required>
              </div>
              <div class="mb-3">
                <label for="projectMilestoneDescription" class="form-label">Description</label>
                <textarea id="projectMilestoneDescription" name="description" class="form-control" rows="2"></textarea>
              </div>
              <div class="row g-3">
                <div class="col-md-6">
                  <label for="projectMilestoneOwner" class="form-label">Owner</label>
                  <select id="projectMilestoneOwner" name="owner_id" class="form-select">
                    <option value="">Me</option>
                    @foreach($project->employees as $member)
                      <option value="{{ $member->id }}">{{ $member->user?->name ?? $member->employee_code }}</option>
                    @endforeach
                  </select>
                </div>
                <div class="col-md-6">
                  <label for="projectMilestoneDue" class="form-label">Due date</label>
                  <input id="projectMilestoneDue" type="date" name="due_date" class="form-control">
                </div>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-wo-outline" data-bs-dismiss="modal">Cancel</button>
              <button type="submit" class="btn btn-primary">Create Milestone</button>
            </div>
          </form>
        </div>
      </div>
    @endcan
  @endcan
@elseif($tab === 'files')
  @can('create', \App\Models\FileManagement\File::class)
    @can('view', $project)
      <div class="wo-card p-3 mb-3">
        <form action="{{ url('/files') }}" method="POST" enctype="multipart/form-data" class="row g-2 align-items-end">
          @csrf
          <input type="hidden" name="project_id" value="{{ $project->id }}">
          <div class="col-md-8">
            <label for="projectDocument" class="form-label small fw-medium">Upload a project file</label>
            <input id="projectDocument" type="file" name="document" class="form-control" required>
          </div>
          <div class="col-md-4">
            <button type="submit" class="btn btn-primary"><i class="ti ti-upload me-1"></i>Upload File</button>
          </div>
        </form>
      </div>
    @endcan
  @endcan
  <div class="row g-3">
    @forelse($projectFiles as $f)
      <div class="col-md-3">
        <div class="wo-card p-3">
          <i class="ti ti-file-text fs-4 text-primary d-block mb-2"></i>
          <div class="fw-medium small text-truncate">{{ $f->name }}</div>
          <div class="text-muted" style="font-size: 11px;">{{ app(\App\Services\FileService::class)->humanSize((int) $f->size_bytes) }} · {{ $f->updated_at?->format('Y-m-d') }}</div>
          <div class="d-flex gap-2 mt-2">
            @if($f->supportsPreview() && !str_starts_with($f->path ?? '', 'virtual/'))
              <a href="{{ route('files.view', $f) }}" class="btn btn-wo-outline btn-sm" target="_blank" rel="noopener noreferrer"><i class="ti ti-eye me-1" aria-hidden="true"></i>View</a>
            @endif
            @unless(str_starts_with($f->path ?? '', 'virtual/'))
              <a href="{{ route('files.download', $f) }}" class="btn btn-wo-outline btn-sm"><i class="ti ti-download me-1" aria-hidden="true"></i>Download</a>
            @endunless
          </div>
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

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  var taskModal = document.getElementById('quickTaskModal');
  if (!taskModal) return;
  taskModal.addEventListener('show.bs.modal', function (event) {
    var projectId = event.relatedTarget && event.relatedTarget.getAttribute('data-project-id');
    if (projectId) {
      var projectSelect = taskModal.querySelector('select[name="project_id"]');
      if (projectSelect) projectSelect.value = projectId;
    }
  });
});
</script>
@endpush

@if($tab === 'kanban')
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
  const search = document.getElementById('pkSearch');
  const priority = document.getElementById('pkPriority');
  const assignee = document.getElementById('pkAssignee');
  const overdueOnly = document.getElementById('pkOverdue');
  if (!search) return;

  function apply() {
    const q = search.value.trim().toLowerCase();
    const p = priority.value;
    const a = assignee.value;
    const o = overdueOnly.checked;
    document.querySelectorAll('#projectKanban .pk-task').forEach((card) => {
      const ok = (!q || card.dataset.title.includes(q))
        && (!p || card.dataset.priority === p)
        && (!a || card.dataset.assignees.split(',').includes(a))
        && (!o || card.dataset.overdue === '1');
      card.style.display = ok ? '' : 'none';
    });
    document.querySelectorAll('#projectKanban .pboard-col').forEach((col) => {
      const el = col.querySelector('.pboard-count');
      const visible = col.querySelectorAll('.pk-task:not([style*="display: none"])').length;
      if (el) el.textContent = String(visible).padStart(2, '0');
      const list = col.querySelector('.pboard-list');
      let empty = list.querySelector('.pboard-empty');
      if (visible === 0 && !empty) {
        empty = document.createElement('div');
        empty.className = 'pboard-empty';
        empty.textContent = 'No tasks';
        list.appendChild(empty);
      } else if (visible > 0 && empty) {
        empty.remove();
      }
    });
  }
  [search, priority, assignee, overdueOnly].forEach((el) => el.addEventListener('input', apply));
  apply();

  // Drag & drop task cards between status columns
  let dragged = null;
  document.querySelectorAll('#projectKanban .pk-task.can-drag').forEach((card) => {
    card.addEventListener('dragstart', () => {
      dragged = { card, col: card.closest('.pboard-col'), next: card.nextElementSibling };
      card.classList.add('dragging');
    });
    card.addEventListener('dragend', () => card.classList.remove('dragging'));
  });

  document.querySelectorAll('#projectKanban .pboard-col').forEach((col) => {
    col.addEventListener('dragover', (e) => { e.preventDefault(); col.classList.add('drag-over'); });
    col.addEventListener('dragleave', () => col.classList.remove('drag-over'));
    col.addEventListener('drop', async (e) => {
      e.preventDefault();
      col.classList.remove('drag-over');
      if (!dragged) return;
      const { card } = dragged;
      if (card.closest('.pboard-col') === col) { dragged = null; return; }

      const list = col.querySelector('.pboard-list');
      list.appendChild(card);
      apply();

      const res = await fetch(`{{ url('/api/tasks') }}/${card.dataset.taskId}/status`, {
        method: 'PATCH',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
        body: JSON.stringify({ status: col.dataset.status })
      });

      if (!res.ok) {
        const origList = dragged.col.querySelector('.pboard-list');
        if (dragged.next && dragged.next.parentElement === origList) origList.insertBefore(card, dragged.next);
        else origList.appendChild(card);
        apply();
        window.location.reload();
      }
      dragged = null;
    });
  });
});
</script>
@endpush
@endif
