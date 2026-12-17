@extends('layouts.app')

@section('content')
@php
  $allTasks = $tasksByStatus->flatten();
  $totalTasks = $allTasks->count();
  $completedTasks = $tasksByStatus->filter(fn ($tasks, $statusId) => $columns->firstWhere('id', $statusId)?->name && preg_match('/done|complete|closed/i', $columns->firstWhere('id', $statusId)->name))->flatten()->count();
  $pendingTasks = $totalTasks - $completedTasks;
  $statusIcon = fn ($name) => preg_match('/progress|review/i', $name) ? 'ti-player-play' : (preg_match('/done|complete|closed/i', $name) ? 'ti-circle-check' : (preg_match('/hold|block/i', $name) ? 'ti-player-pause' : 'ti-circle-dashed'));
@endphp

<div class="wo-page-header">
  <div>
    <h1 class="wo-page-title">Kanban Boards</h1>
    <p class="wo-page-subtitle">Drag and drop cards between columns to update workflow status in real time.</p>
  </div>
  @can('create', \App\Models\Tasks\Task::class)
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#quickTaskModal">
      <i class="ti ti-plus me-1"></i>New Task
    </button>
  @endcan
</div>

{{-- Filter bar --}}
<div class="card mb-3">
  <div class="card-body py-2 px-3 d-flex flex-wrap align-items-center gap-2">
    <form method="GET" action="{{ url('/kanban') }}" class="d-flex gap-2 align-items-center">
      <select name="project" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
        <option value="" {{ $projectFilter === 'All' ? 'selected' : '' }}>All Projects</option>
        @foreach($allProjects as $p)
          <option value="{{ $p->id }}" {{ (string) $projectFilter === (string) $p->id ? 'selected' : '' }}>{{ $p->code }} — {{ $p->name }}</option>
        @endforeach
      </select>
    </form>
    <select id="kanbanPriorityFilter" class="form-select form-select-sm" style="width: auto;">
      <option value="">All Priorities</option>
      <option value="low">Low</option>
      <option value="medium">Medium</option>
      <option value="high">High</option>
      <option value="critical">Critical</option>
    </select>
    <select id="kanbanStatusFilter" class="form-select form-select-sm" style="width: auto;">
      <option value="">All Statuses</option>
      @foreach($columns as $col)<option value="{{ $col->name }}">{{ $col->name }}</option>@endforeach
    </select>
    <div class="ms-auto d-flex gap-2">
      <span class="wo-badge wo-badge-neutral">Total Task : {{ $totalTasks }}</span>
      <span class="wo-badge wo-badge-warning">Pending : {{ $pendingTasks }}</span>
      <span class="wo-badge wo-badge-success">Completed : {{ $completedTasks }}</span>
    </div>
  </div>
</div>

<div class="wo-kanban-board">
  @foreach($columns as $col)
    @php($colTasks = $tasksByStatus->get($col->id, collect()))
    <div class="wo-kanban-col kanban-col" data-status="{{ $col->name }}">
      <div class="kanban-col-header d-flex align-items-center gap-2 mb-2 px-1">
        <i class="ti {{ $statusIcon($col->name) }}" style="font-size: 17px; color: var(--wo-primary);"></i>
        <span class="fw-semibold small">{{ $col->name }}</span>
        <span class="wo-badge wo-badge-neutral wo-col-count ms-auto">{{ $colTasks->count() }}</span>
      </div>
      <div class="wo-kanban-list kanban-list-items" style="min-height: 120px;">
        @if($colTasks->isEmpty())
          <div class="kanban-empty text-muted text-center py-4" style="font-size: 12px; border: 1px dashed var(--wo-border); border-radius: 10px;">
            <i class="ti ti-inbox d-block mb-1" style="font-size: 18px; opacity: .5;"></i>No tasks — drop here
          </div>
        @endif
        @foreach($colTasks as $t)
          @php($assignees = $t->assignees ?? collect())
          @php($pct = $t->estimated_hours > 0 ? min(100, round(($t->logged_hours / $t->estimated_hours) * 100)) : 0)
          <div class="wo-kanban-card kanban-task" draggable="true" data-task-id="{{ $t->id }}" data-priority="{{ strtolower($t->priority) }}" data-status="{{ $col->name }}">
            <div class="d-flex justify-content-between align-items-start mb-1">
              <span class="text-muted fw-semibold" style="font-size: 11px;">{{ $t->reference }} · {{ $t->project?->code ?? '' }}</span>
              <i class="ti ti-grip-vertical text-muted kanban-drag-handle" style="font-size: 14px;" title="Drag"></i>
            </div>
            <a href="{{ url('/tasks/'.$t->id) }}" class="fw-medium small d-block mb-2 text-reset">{{ $t->title }}</a>
            @if($t->estimated_hours > 0)
              <div class="progress mb-2" style="height: 5px;">
                <div class="progress-bar" role="progressbar" style="width: {{ $pct }}%; background: var(--wo-primary);"></div>
              </div>
            @else
              <div class="mb-2"></div>
            @endif
            <div class="d-flex justify-content-between align-items-center">
              <div class="d-flex align-items-center gap-1">
                @foreach($assignees->take(3) as $a)
                  @php($uname = $a->user?->name ?? '?')
                  <span class="wo-avatar wo-avatar-sm" title="{{ $uname }}">{{ strtoupper(mb_substr($uname, 0, 1)) }}</span>
                @endforeach
                @if($assignees->count() > 3)<span class="text-muted" style="font-size: 10px;">+{{ $assignees->count() - 3 }}</span>@endif
                @if($t->estimated_hours > 0)<span class="text-muted ms-1" style="font-size: 11px;">{{ $t->logged_hours }}/{{ $t->estimated_hours }}h</span>@endif
              </div>
              <span class="wo-badge {{ statusBadgeClass($t->priority) }}">{{ $t->priority }}</span>
            </div>
            @if($t->due_date)
              <div class="d-flex align-items-center gap-1 mt-2 text-muted" style="font-size: 11px;">
                <i class="ti ti-calendar"></i>Due {{ $t->due_date->format('M d, Y') }}
              </div>
            @endif
          </div>
        @endforeach
      </div>
    </div>
  @endforeach
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
  let draggedCard = null;

  const priorityFilter = document.getElementById('kanbanPriorityFilter');
  const statusFilter = document.getElementById('kanbanStatusFilter');
  function applyFilters() {
    const p = priorityFilter.value, s = statusFilter.value;
    document.querySelectorAll('.kanban-task').forEach((card) => {
      card.style.display = (!p || card.dataset.priority === p) && (!s || card.dataset.status === s) ? '' : 'none';
    });
    syncEmptyStates();
    updateCounts();
  }

  function updateCounts() {
    document.querySelectorAll('.wo-kanban-col').forEach((c) => {
      c.querySelector('.wo-col-count').textContent = c.querySelectorAll('.wo-kanban-card:not([style*="display: none"])').length;
    });
  }

  function syncEmptyStates() {
    document.querySelectorAll('.wo-kanban-col').forEach((c) => {
      const list = c.querySelector('.wo-kanban-list');
      const visible = list.querySelectorAll('.wo-kanban-card:not([style*="display: none"])').length;
      let empty = list.querySelector('.kanban-empty');
      if (visible === 0) {
        if (!empty) {
          empty = document.createElement('div');
          empty.className = 'kanban-empty text-muted text-center py-4';
          empty.style.cssText = 'font-size: 12px; border: 1px dashed var(--wo-border); border-radius: 10px;';
          empty.innerHTML = '<i class="ti ti-inbox d-block mb-1" style="font-size: 18px; opacity: .5;"></i>No tasks — drop here';
          list.appendChild(empty);
        }
      } else if (empty) {
        empty.remove();
      }
    });
  }
  priorityFilter?.addEventListener('change', applyFilters);
  statusFilter?.addEventListener('change', applyFilters);

  document.querySelectorAll('.wo-kanban-card').forEach((card) => {
    card.addEventListener('dragstart', () => {
      draggedCard = card;
      card.classList.add('dragging');
    });
    card.addEventListener('dragend', () => {
      card.classList.remove('dragging');
      draggedCard = null;
    });
  });

  document.querySelectorAll('.wo-kanban-col').forEach((col) => {
    col.addEventListener('dragover', (e) => {
      e.preventDefault();
      col.classList.add('drag-over');
    });
    col.addEventListener('dragleave', () => col.classList.remove('drag-over'));
    col.addEventListener('drop', async (e) => {
      e.preventDefault();
      col.classList.remove('drag-over');
      if (!draggedCard) return;

      const list = col.querySelector('.wo-kanban-list');
      list.querySelector('.kanban-empty')?.remove();
      list.appendChild(draggedCard);
      draggedCard.dataset.status = col.dataset.status;
      const taskId = draggedCard.dataset.taskId;
      const newStatus = col.dataset.status;

      syncEmptyStates();
      updateCounts();

      const res = await fetch(`{{ url('/api/tasks') }}/${taskId}/status`, {
        method: 'PATCH',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
        body: JSON.stringify({ status: newStatus })
      });
      if (!res.ok) {
        window.location.reload();
      }
    });
  });
});
</script>
@endpush
