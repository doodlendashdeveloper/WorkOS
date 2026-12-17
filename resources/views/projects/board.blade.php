@extends('layouts.app')

@section('content')
@php
  $user = auth()->user();
  $colDot = ['New' => '#F59E0B', 'Inprogress' => '#E41F07', 'On-hold' => '#DC2626', 'Completed' => '#16A34A'];
  $prioBadge = fn ($p) => match (strtolower((string) $p)) {
    'low' => 'wo-badge-success', 'medium' => 'wo-badge-warning',
    'high' => 'wo-badge-danger', 'critical', 'urgent' => 'wo-badge-danger pboard-prio-urgent',
    default => 'wo-badge-neutral',
  };
  $qs = http_build_query(request()->except('page'));
@endphp

{{-- Compact action row: refresh + expand --}}
<div class="d-flex justify-content-end gap-2 mb-2">
  <button type="button" class="btn btn-wo-outline btn-sm" onclick="location.reload()" title="Refresh"><i class="ti ti-refresh"></i></button>
  <button type="button" class="btn btn-wo-outline btn-sm" id="pboardExpand" title="Expand"><i class="ti ti-arrows-maximize"></i></button>
</div>

<div class="card pboard-shell" id="pboardShell">
  {{-- Summary header --}}
  <div class="pboard-summary d-flex flex-wrap align-items-center gap-3 px-3 py-2 border-bottom">
    <span class="fw-semibold">Kanban View</span>
    <div class="d-flex align-items-center gap-3 ms-auto flex-wrap">
      <span class="pboard-stat">Total Projects : <b>{{ $totalProjects }}</b></span>
      <span class="pboard-stat">Pending : <b>{{ $pendingProjects }}</b></span>
      <span class="pboard-stat">Completed : <b>{{ $completedProjects }}</b></span>
      <form method="GET" action="{{ url('/projects/board') }}" class="d-flex">
        <input type="hidden" name="manager_id" value="{{ $filters['manager_id'] }}">
        <input type="hidden" name="department_id" value="{{ $filters['department_id'] }}">
        <input type="hidden" name="priority" value="{{ $filters['priority'] }}">
        <input type="hidden" name="status" value="{{ $filters['status'] }}">
        <input type="hidden" name="sort" value="{{ $filters['sort'] }}">
        <div class="input-group input-group-sm" style="width: 200px;">
          <input type="text" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Search Project">
          <button class="btn btn-wo-outline" type="submit"><i class="ti ti-search"></i></button>
        </div>
      </form>
    </div>
  </div>

  {{-- Filter toolbar --}}
  <div class="pboard-toolbar d-flex flex-wrap align-items-center gap-2 px-3 py-2 border-bottom">
    <form method="GET" action="{{ url('/projects/board') }}" class="d-flex flex-wrap align-items-center gap-2 w-100" id="pboardFilters">
      <input type="hidden" name="q" value="{{ $filters['q'] }}">
      <select name="priority" class="form-select form-select-sm pboard-select" style="width: auto;">
        <option value="All" @selected($filters['priority'] === 'All')>All Priorities</option>
        @foreach(['Low', 'Medium', 'High', 'Critical'] as $p)
          <option value="{{ $p }}" @selected($filters['priority'] === $p)>{{ $p }}</option>
        @endforeach
      </select>
      <div class="ms-auto d-flex flex-wrap align-items-center gap-2">
        <select name="department_id" class="form-select form-select-sm pboard-select" style="width: auto;">
          <option value="">All Departments</option>
          @foreach($departments as $d)
            <option value="{{ $d->id }}" @selected((string) $filters['department_id'] === (string) $d->id)>{{ $d->name }}</option>
          @endforeach
        </select>
        <select name="manager_id" class="form-select form-select-sm pboard-select" style="width: auto;">
          <option value="">All Managers</option>
          @foreach($managers as $m)
            <option value="{{ $m->id }}" @selected((string) $filters['manager_id'] === (string) $m->id)>{{ $m->name }}</option>
          @endforeach
        </select>
        <select name="status" class="form-select form-select-sm pboard-select" style="width: auto;">
          <option value="All" @selected($filters['status'] === 'All')>All Statuses</option>
          @foreach(\App\Models\Projects\Project::BOARD_COLUMNS as $s)
            <option value="{{ $s }}" @selected($filters['status'] === $s)>{{ $s }}</option>
          @endforeach
        </select>
        <select name="sort" class="form-select form-select-sm pboard-select" style="width: auto;">
          <option value="recent" @selected($filters['sort'] === 'recent')>Recently Added</option>
          <option value="name_asc" @selected($filters['sort'] === 'name_asc')>Ascending</option>
          <option value="name_desc" @selected($filters['sort'] === 'name_desc')>Descending</option>
          <option value="last_month" @selected($filters['sort'] === 'last_month')>Last Month</option>
          <option value="last_7_days" @selected($filters['sort'] === 'last_7_days')>Last 7 Days</option>
        </select>
        <button type="submit" class="btn btn-primary btn-sm">Apply</button>
      </div>
    </form>
    <div class="btn-group btn-group-sm ms-auto">
      <a href="{{ url('/projects/board') }}?{{ $qs }}" class="btn btn-wo-outline active" title="Board view"><i class="ti ti-layout-kanban"></i></a>
      <a href="{{ url('/projects') }}?view=table&{{ $qs }}" class="btn btn-wo-outline" title="List view"><i class="ti ti-list"></i></a>
    </div>
  </div>

  {{-- Kanban board --}}
  <div class="pboard-board" id="projectBoard">
    @foreach($columns as $colName => $projects)
      <div class="pboard-col" data-status="{{ \App\Models\Projects\Project::COLUMN_TARGET_STATUS[$colName] }}">
        <div class="pboard-col-header d-flex align-items-center gap-2">
          <span class="pboard-dot" style="background: {{ $colDot[$colName] }};"></span>
          <span class="fw-semibold small">{{ $colName }}</span>
          <span class="pboard-count">{{ str_pad($projects->count(), 2, '0', STR_PAD_LEFT) }}</span>
          <div class="dropdown ms-auto">
            <button type="button" class="pboard-icon-btn" data-bs-toggle="dropdown" aria-expanded="false"><i class="ti ti-dots-vertical"></i></button>
            <ul class="dropdown-menu dropdown-menu-end">
              <li><button type="button" class="dropdown-item pboard-add-btn" data-status="{{ \App\Models\Projects\Project::COLUMN_TARGET_STATUS[$colName] }}"><i class="ti ti-plus me-2"></i>Add Project</button></li>
            </ul>
          </div>
        </div>
        <div class="pboard-list">
          @forelse($projects as $p)
            @php
              $canUpdate = $user->can('update', $p);
              $overdue = $p->target_date && $p->target_date->isPast() && ! in_array($p->boardStatus(), ['Completed', 'Cancelled']);
              $taskPct = $p->tasks_count > 0 ? round(($p->completed_tasks_count / $p->tasks_count) * 100) : 0;
              $budget = $p->budget !== null ? 'Rs. '.number_format((float) $p->budget) : '—';
            @endphp
            <div class="pboard-card {{ $canUpdate ? 'can-drag' : '' }}" draggable="{{ $canUpdate ? 'true' : 'false' }}" data-project-id="{{ $p->id }}">
              <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="pboard-prio {{ $prioBadge($p->priority) }}">{{ $p->priority ?? '—' }}</span>
                <div class="dropdown">
                  <button type="button" class="pboard-icon-btn" data-bs-toggle="dropdown" aria-expanded="false"><i class="ti ti-dots"></i></button>
                  <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="{{ url('/projects/'.$p->id) }}"><i class="ti ti-eye me-2"></i>View Project</a></li>
                    @if($p->boardStatus() === 'Cancelled')
                      <li><span class="dropdown-item-text text-muted" style="font-size: 12px;">Status: Cancelled</span></li>
                    @endif
                  </ul>
                </div>
              </div>
              <a href="{{ url('/projects/'.$p->id) }}" class="pboard-card-link text-reset text-decoration-none">
                <div class="d-flex align-items-center gap-2 mb-2">
                  <span class="pboard-avatar">
                    @if($p->manager?->profile_image)
                      <img src="{{ asset('storage/'.$p->manager->profile_image) }}" alt="">
                    @else
                      {{ strtoupper(mb_substr($p->manager?->user?->name ?? $p->name, 0, 1)) }}
                    @endif
                  </span>
                  <span class="fw-semibold small text-truncate">{{ $p->name }}</span>
                </div>
                <div class="pboard-info">
                  <div><span class="pboard-info-label">Budget</span><span class="pboard-info-value">{{ $budget }}</span></div>
                  <div><span class="pboard-info-label">Tasks</span><span class="pboard-info-value">{{ $p->completed_tasks_count }}/{{ $p->tasks_count }}</span></div>
                  <div><span class="pboard-info-label">Due on</span>
                    <span class="pboard-info-value {{ $overdue ? 'text-danger fw-semibold' : '' }}">{{ $p->target_date?->format('d M') ?? '—' }}</span>
                    @if($overdue)<span class="wo-badge wo-badge-danger" style="font-size: 9px; padding: 1px 5px;">Overdue</span>@endif
                  </div>
                </div>
                <div class="pboard-progress"><div class="pboard-progress-bar" style="width: {{ $taskPct }}%;"></div></div>
              </a>
              <div class="pboard-footer">
                <div class="wo-avatar-stack">
                  @foreach($p->employees->take(3) as $emp)
                    <span class="wo-avatar wo-avatar-sm" title="{{ $emp->user?->name ?? '' }}">{{ strtoupper(mb_substr($emp->user?->name ?? '?', 0, 1)) }}</span>
                  @endforeach
                  @if($p->employees->count() > 3)<span class="wo-avatar wo-avatar-sm wo-avatar-more">+{{ $p->employees->count() - 3 }}</span>@endif
                </div>
                <span class="pboard-meta"><i class="ti ti-paperclip"></i> {{ $p->files_count }}</span>
              </div>
            </div>
          @empty
            <div class="pboard-empty">No projects</div>
          @endforelse
        </div>
        @can('create', \App\Models\Projects\Project::class)
          <button type="button" class="pboard-add" data-status="{{ \App\Models\Projects\Project::COLUMN_TARGET_STATUS[$colName] }}">
            <i class="ti ti-plus"></i> New Project
          </button>
        @endcan
      </div>
    @endforeach
  </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
  const statusInput = document.getElementById('quickProjectStatus');
  let dragged = null;

  // New Project buttons -> preset status in the shared modal
  document.querySelectorAll('.pboard-add, .pboard-add-btn').forEach((btn) => {
    btn.addEventListener('click', () => {
      if (statusInput) statusInput.value = btn.dataset.status || 'Planning';
    });
  });

  // Expand / fullscreen
  document.getElementById('pboardExpand')?.addEventListener('click', () => {
    const el = document.getElementById('pboardShell');
    if (document.fullscreenElement) document.exitFullscreen();
    else el.requestFullscreen?.();
  });

  // Drag & drop with revert
  document.querySelectorAll('.pboard-card.can-drag').forEach((card) => {
    card.addEventListener('dragstart', () => {
      dragged = { card, col: card.closest('.pboard-col'), next: card.nextElementSibling };
      card.classList.add('dragging');
    });
    card.addEventListener('dragend', () => card.classList.remove('dragging'));
  });

  document.querySelectorAll('.pboard-col').forEach((col) => {
    col.addEventListener('dragover', (e) => { e.preventDefault(); col.classList.add('drag-over'); });
    col.addEventListener('dragleave', () => col.classList.remove('drag-over'));
    col.addEventListener('drop', async (e) => {
      e.preventDefault();
      col.classList.remove('drag-over');
      if (!dragged) return;
      const { card } = dragged;
      if (card.closest('.pboard-col') === col) { dragged = null; return; }

      const list = col.querySelector('.pboard-list');
      list.querySelector('.pboard-empty')?.remove();
      list.appendChild(card);
      updateCounts();
      syncEmptyStates();

      const res = await fetch(`{{ url('/api/projects') }}/${card.dataset.projectId}/status`, {
        method: 'PATCH',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
        body: JSON.stringify({ status: col.dataset.status })
      });

      if (!res.ok) {
        const origList = dragged.col.querySelector('.pboard-list');
        if (dragged.next && dragged.next.parentElement === origList) origList.insertBefore(card, dragged.next);
        else origList.appendChild(card);
        updateCounts();
        syncEmptyStates();
        const data = await res.json().catch(() => ({}));
        (window.woToast || alert)(data.message || 'You are not allowed to change this project\'s status.', 'error');
      }
      dragged = null;
    });
  });

  function updateCounts() {
    document.querySelectorAll('.pboard-col').forEach((c) => {
      const n = c.querySelectorAll('.pboard-card').length;
      const el = c.querySelector('.pboard-count');
      if (el) el.textContent = String(n).padStart(2, '0');
    });
  }

  function syncEmptyStates() {
    document.querySelectorAll('.pboard-col').forEach((c) => {
      const list = c.querySelector('.pboard-list');
      const hasCards = list.querySelectorAll('.pboard-card').length > 0;
      let empty = list.querySelector('.pboard-empty');
      if (!hasCards && !empty) {
        empty = document.createElement('div');
        empty.className = 'pboard-empty';
        empty.textContent = 'No projects';
        list.appendChild(empty);
      } else if (hasCards && empty) {
        empty.remove();
      }
    });
  }
});
</script>
@endpush
