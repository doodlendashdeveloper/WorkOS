@extends('layouts.app')

@section('content')
<div class="wo-page-header">
  <div>
    <h1 class="wo-page-title">Kanban Boards</h1>
    <p class="wo-page-subtitle">Drag and drop cards between columns to update workflow status in real time.</p>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <form method="GET" action="{{ url('/kanban') }}" class="d-flex gap-2">
      <select name="project" class="form-select" onchange="this.form.submit()">
        <option value="" {{ $projectFilter === 'All' ? 'selected' : '' }}>All Projects</option>
        @foreach($allProjects as $p)
          <option value="{{ $p->id }}" {{ (string) $projectFilter === (string) $p->id ? 'selected' : '' }}>{{ $p->code }} — {{ $p->name }}</option>
        @endforeach
      </select>
    </form>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#quickTaskModal">
      <i class="bi bi-plus-lg me-1"></i>New Task
    </button>
  </div>
</div>

<div class="wo-kanban-board">
  @foreach($columns as $col)
    @php($colTasks = $tasksByStatus->get($col->id, collect()))
    <div class="wo-kanban-col" data-status="{{ $col->name }}">
      <div class="d-flex align-items-center justify-content-between mb-2">
        <span class="fw-semibold small">{{ $col->name }}</span>
        <span class="wo-badge wo-badge-neutral wo-col-count">{{ $colTasks->count() }}</span>
      </div>
      <div class="wo-kanban-list" style="min-height: 120px;">
        @foreach($colTasks as $t)
          @php($ass = $t->assignee)
          <div class="wo-kanban-card" draggable="true" data-task-id="{{ $t->id }}">
            <div class="d-flex justify-content-between align-items-center mb-1">
              <span class="text-muted fw-semibold" style="font-size: 11px;">{{ $t->reference }} · {{ $t->project?->code ?? '' }}</span>
              <span class="wo-badge {{ statusBadgeClass($t->priority) }}">{{ $t->priority }}</span>
            </div>
            <a href="{{ url('/tasks/'.$t->id) }}" class="fw-medium small d-block mb-2 text-reset">{{ $t->title }}</a>
            <div class="d-flex justify-content-between align-items-center pt-2 border-top" style="border-color: var(--wo-border) !important;">
              <div class="d-flex align-items-center gap-1">
                @if($ass)
                  <span class="wo-avatar wo-avatar-sm" title="{{ $ass->user?->name }}">{{ strtoupper(mb_substr($ass->user?->name ?? '?', 0, 1)) }}</span>
                @endif
                <span class="text-muted" style="font-size: 11px;">{{ $t->logged_hours }}/{{ $t->estimated_hours }}h</span>
              </div>
              <span class="text-muted" style="font-size: 11px;">{{ optional($t->due_date)->format('Y-m-d') }}</span>
            </div>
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
      list.appendChild(draggedCard);
      const taskId = draggedCard.dataset.taskId;
      const newStatus = col.dataset.status;

      // Update column counts
      document.querySelectorAll('.wo-kanban-col').forEach((c) => {
        c.querySelector('.wo-col-count').textContent = c.querySelectorAll('.wo-kanban-card').length;
      });

      const res = await fetch(`/api/tasks/${taskId}/status`, {
        method: 'PATCH',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
        body: JSON.stringify({ status: newStatus })
      });
      if (!res.ok) {
        // Revert on failure
        window.location.reload();
      }
    });
  });
});
</script>
@endpush
