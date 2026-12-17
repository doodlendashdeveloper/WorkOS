@extends('layouts.app')

@section('content')
<div class="wo-page-header">
  <div>
    <h1 class="wo-page-title">Milestones</h1>
    <p class="wo-page-subtitle">Track major project checkpoints, target dates, and completion status.</p>
  </div>
  @can('create', \App\Models\Projects\Milestone::class)
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newMilestoneModal">
      <i class="ti ti-plus me-1"></i>New Milestone
    </button>
  @endcan
</div>

<div class="wo-card">
  <div class="wo-table-wrap">
    <table class="wo-table wo-sticky-table">
      <thead>
        <tr>
          <th>Milestone</th>
          <th>#</th>
          <th>Project</th>
          <th>Owner</th>
          <th>Due Date</th>
          <th>Progress</th>
          <th>Status</th>
          <th class="text-end">Action</th>
        </tr>
      </thead>
      <tbody>
        @php($milestoneSequences = [])
        @forelse($milestones as $m)
          @php($progress = $m->progressPercent())
          @php($milestoneSequences[$m->project_id] = ($milestoneSequences[$m->project_id] ?? 0) + 1)
          <tr>
            <td class="fw-semibold">{{ $m->title }}</td>
            <td>{{ $milestoneSequences[$m->project_id] }}</td>
            <td><a href="{{ url('/projects/'.$m->project_id) }}" class="text-primary">{{ $m->project ? $m->project->code.' — '.$m->project->name : '—' }}</a></td>
            <td>{{ $m->owner?->user?->name ?? '—' }}</td>
            <td>{{ optional($m->due_date)->format('Y-m-d') ?? '—' }}</td>
            <td style="min-width: 130px;">
              <div class="d-flex align-items-center gap-2">
                <div class="progress flex-grow-1" style="height: 6px;"><div class="progress-bar" style="width: {{ $progress }}%; background: var(--wo-primary);"></div></div>
                <span class="small">{{ $progress }}%</span>
              </div>
            </td>
            <td><span class="wo-badge {{ statusBadgeClass($m->status) }}">{{ $m->status }}</span></td>
            <td class="text-end">
              @can('update', $m)
                <a href="{{ route('milestones.edit', $m) }}" class="btn btn-wo-outline btn-sm" title="Edit milestone" aria-label="Edit milestone {{ $m->title }}"><i class="ti ti-pencil" aria-hidden="true"></i></a>
                <form action="{{ route('milestones.toggle', $m) }}" method="POST" class="d-inline">
                  @csrf
                  <button type="submit" class="btn btn-wo-outline btn-sm">
                    {{ $m->status === 'Completed' ? 'Reopen' : 'Mark Complete' }}
                  </button>
                </form>
              @endcan
              @can('delete', $m)
                <form action="{{ route('milestones.destroy', $m) }}" method="POST" class="d-inline" data-confirm="Delete {{ $m->title }}? This cannot be undone." data-confirm-btn="Yes, delete">
                  @csrf
                  @method('DELETE')
                  <button type="submit" class="btn btn-wo-outline btn-sm text-danger" title="Delete milestone" aria-label="Delete milestone {{ $m->title }}"><i class="ti ti-trash" aria-hidden="true"></i></button>
                </form>
              @endcan
            </td>
          </tr>
        @empty
          <tr><td colspan="8" class="text-center text-muted py-4">No milestones yet.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>

@can('create', \App\Models\Projects\Milestone::class)
<div class="modal fade" id="newMilestoneModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <form class="modal-content" action="{{ url('/milestones') }}" method="POST">
      @csrf
      <div class="modal-header">
        <h5 class="modal-title fw-semibold fs-6">Add Milestone</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label">Milestone Title</label>
          <input type="text" name="title" class="form-control" required placeholder="e.g., Production Cutover Sign-off">
        </div>
        <div class="mb-3">
          <label class="form-label">Project</label>
          <select name="project_id" class="form-select" required>
            @foreach($allProjects as $p)
              <option value="{{ $p->id }}">{{ $p->code }} — {{ $p->name }}</option>
            @endforeach
          </select>
        </div>
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Owner</label>
            <select name="owner_id" class="form-select">
              @foreach($allEmployees as $e)
                <option value="{{ $e->id }}">{{ $e->name }}</option>
              @endforeach
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">Due Date</label>
            <input type="date" name="due_date" class="form-control" value="{{ now()->addDays(17)->toDateString() }}">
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
@endsection
