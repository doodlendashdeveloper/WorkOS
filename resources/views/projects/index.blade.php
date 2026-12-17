@extends('layouts.app')

@section('content')
<div class="wo-page-header">
  <div>
    <h1 class="wo-page-title">Projects</h1>
    <p class="wo-page-subtitle">Manage strategic initiatives, delivery timelines, and cross-functional teams.</p>
  </div>
  <div class="d-flex gap-2">
    <div class="btn-group" role="group">
      <a href="{{ url('/projects') }}?view=grid&q={{ urlencode($filters['q']) }}&status={{ $filters['status'] }}&priority={{ $filters['priority'] }}" class="btn btn-wo-outline {{ $filters['view'] === 'grid' ? 'active' : '' }}" title="Grid view"><i class="ti ti-layout-grid"></i></a>
      <a href="{{ url('/projects') }}?view=table&q={{ urlencode($filters['q']) }}&status={{ $filters['status'] }}&priority={{ $filters['priority'] }}" class="btn btn-wo-outline {{ $filters['view'] === 'table' ? 'active' : '' }}" title="Table view"><i class="ti ti-list"></i></a>
    </div>
    @can('create', \App\Models\Projects\Project::class)
      <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#quickProjectModal">
        <i class="ti ti-plus me-1"></i>New Project
      </button>
    @endcan
  </div>
</div>

<!-- Filters -->
<form method="GET" action="{{ url('/projects') }}" class="wo-card p-3 mb-4">
  <input type="hidden" name="view" value="{{ $filters['view'] }}">
  <div class="row g-2 align-items-center">
    <div class="col-md-5">
      <input type="text" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Search by project name, code, or department...">
    </div>
    <div class="col-6 col-md-3">
      <select name="status" class="form-select">
        @foreach(['All', 'Active', 'Planning', 'At Risk', 'Completed'] as $s)
          <option value="{{ $s }}" {{ $filters['status'] === $s ? 'selected' : '' }}>Status: {{ $s }}</option>
        @endforeach
      </select>
    </div>
    <div class="col-6 col-md-2">
      <select name="priority" class="form-select">
        @foreach(['All', 'Critical', 'High', 'Medium', 'Low'] as $pr)
          <option value="{{ $pr }}" {{ $filters['priority'] === $pr ? 'selected' : '' }}>Priority: {{ $pr }}</option>
        @endforeach
      </select>
    </div>
    <div class="col-md-2 d-flex gap-2">
      <button type="submit" class="btn btn-primary flex-grow-1">Filter</button>
      <a href="{{ url('/projects') }}" class="btn btn-wo-outline">Reset</a>
    </div>
  </div>
</form>

@if($projects->isEmpty())
  <div class="wo-card">
    <div class="wo-empty-state">
      <img src="{{ asset('assets/theme/img/priority/project-01.svg') }}" alt="">
      <div class="wo-empty-title">No projects found</div>
      <div class="wo-empty-text mb-3">Adjust your filters or create a new project workspace.</div>
      @can('create', \App\Models\Projects\Project::class)
        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#quickProjectModal">Create Project</button>
      @endcan
    </div>
  </div>
@elseif($filters['view'] === 'grid')
  <div class="row g-3">
    @foreach($projects as $p)
      <div class="col-md-6 col-xl-4">
        <div class="wo-card h-100 d-flex flex-column">
          <div class="wo-card-body flex-grow-1">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
              <span class="text-muted fw-semibold" style="font-size: 11px;">{{ $p->code }} · {{ $p->department?->name ?? '—' }}</span>
              <span class="wo-badge {{ statusBadgeClass($p->status) }}">{{ $p->status }}</span>
            </div>
            <h3 class="h6 fw-semibold mb-2">
              <a href="{{ url('/projects/'.$p->id) }}" class="text-reset">{{ $p->name }}</a>
            </h3>
            <p class="text-muted small mb-3">{{ \Illuminate\Support\Str::limit($p->description, 110) }}</p>

            <div class="mb-3">
              <div class="d-flex justify-content-between small mb-1">
                <span class="text-muted">Progress</span>
                <span class="fw-semibold">{{ (float) $p->progress }}%</span>
              </div>
              <div class="progress" style="height: 6px;">
                <div class="progress-bar" style="width: {{ (float) $p->progress }}%; background-color: var(--wo-primary);"></div>
              </div>
            </div>

            <div class="d-flex align-items-center justify-content-between pt-2 border-top" style="border-color: var(--wo-border) !important;">
              <div class="d-flex align-items-center gap-2">
                @if($p->manager?->user)
                  <span class="wo-avatar wo-avatar-sm">{{ strtoupper(mb_substr($p->manager->user->name, 0, 1)) }}</span>
                  <span class="small">{{ $p->manager->user->name }}</span>
                @endif
              </div>
              <span class="wo-badge {{ statusBadgeClass($p->priority) }}">{{ $p->priority }}</span>
            </div>
          </div>
          <div class="px-3 py-2 border-top d-flex justify-content-between align-items-center" style="border-color: var(--wo-border) !important; font-size: 12px;">
            <span class="text-muted"><i class="ti ti-calendar me-1"></i>{{ optional($p->start_date)->format('Y-m-d') ?? '—' }} → {{ optional($p->target_date)->format('Y-m-d') ?? '—' }}</span>
            <div class="d-flex gap-3">
              <a href="{{ url('/projects/'.$p->id) }}" class="fw-semibold text-primary">Workspace →</a>
              @can('update', $p)
                <a href="{{ route('projects.edit', $p) }}" class="btn btn-wo-outline btn-sm" title="Edit project" aria-label="Edit project {{ $p->name }}"><i class="ti ti-pencil" aria-hidden="true"></i></a>
              @endcan
              @can('delete', $p)
                <form method="POST" action="{{ route('projects.destroy', $p) }}" data-confirm="Delete {{ $p->name }}? This cannot be undone." data-confirm-btn="Yes, delete">
                  @csrf
                  @method('DELETE')
                  <button type="submit" class="btn btn-wo-outline btn-sm text-danger" title="Delete project" aria-label="Delete project {{ $p->name }}"><i class="ti ti-trash" aria-hidden="true"></i></button>
                </form>
              @endcan
            </div>
          </div>
        </div>
      </div>
    @endforeach
  </div>
@else
  <div class="wo-card">
    <div class="wo-table-wrap">
      <table class="wo-table wo-sticky-table">
        <thead>
          <tr>
            <th>Project</th>
            <th>Manager</th>
            <th>Team</th>
            <th>Start Date</th>
            <th>Due Date</th>
            <th>Progress</th>
            <th>Priority</th>
            <th>Status</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @foreach($projects as $p)
            <tr>
              <td>
                <a href="{{ url('/projects/'.$p->id) }}" class="fw-semibold text-reset">{{ $p->name }}</a>
                <div class="text-muted" style="font-size: 11px;">{{ $p->code }} · {{ $p->department?->name ?? '—' }}</div>
              </td>
              <td>{{ $p->manager?->user?->name ?? '—' }}</td>
              <td>
                <div class="d-flex">
                  @foreach($p->employees->take(4) as $m)
                    <span class="wo-avatar wo-avatar-sm border border-white" title="{{ $m->user?->name }}" style="margin-right: -6px;">{{ strtoupper(mb_substr($m->user?->name ?? '?', 0, 1)) }}</span>
                  @endforeach
                </div>
              </td>
              <td>{{ optional($p->start_date)->format('Y-m-d') ?? '—' }}</td>
              <td>{{ optional($p->target_date)->format('Y-m-d') ?? '—' }}</td>
              <td style="min-width: 120px;">
                <div class="d-flex align-items-center gap-2">
                  <div class="progress flex-grow-1" style="height: 6px;"><div class="progress-bar" style="width: {{ (float) $p->progress }}%; background: var(--wo-primary);"></div></div>
                  <span class="small">{{ (float) $p->progress }}%</span>
                </div>
              </td>
              <td><span class="wo-badge {{ statusBadgeClass($p->priority) }}">{{ $p->priority }}</span></td>
              <td><span class="wo-badge {{ statusBadgeClass($p->status) }}">{{ $p->status }}</span></td>
              <td class="text-end">
                <a href="{{ route('projects.show', $p) }}" class="btn btn-wo-outline btn-sm">Open</a>
                @can('update', $p)
                  <a href="{{ route('projects.edit', $p) }}" class="btn btn-wo-outline btn-sm" title="Edit project" aria-label="Edit project {{ $p->name }}"><i class="ti ti-pencil" aria-hidden="true"></i></a>
                @endcan
                @can('delete', $p)
                  <form method="POST" action="{{ route('projects.destroy', $p) }}" class="d-inline" data-confirm="Delete {{ $p->name }}? This cannot be undone." data-confirm-btn="Yes, delete">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-wo-outline btn-sm text-danger" title="Delete project" aria-label="Delete project {{ $p->name }}"><i class="ti ti-trash" aria-hidden="true"></i></button>
                  </form>
                @endcan
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>
@endif

@if($projects->hasPages())
  <div class="mt-3">{{ $projects->links() }}</div>
@endif
@endsection
