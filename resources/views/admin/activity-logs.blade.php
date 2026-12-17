@extends('layouts.app')

@section('content')
<div class="wo-page-header">
  <div>
    <h1 class="wo-page-title">Activity Logs</h1>
    <p class="wo-page-subtitle">Immutable audit trail across workspace modules and administration actions.</p>
  </div>
</div>

<div class="wo-card mb-3">
  <div class="p-3">
    <form method="GET" action="{{ url('/admin/activity-logs') }}" class="row g-2 align-items-end">
      <div class="col-md-3">
        <label class="form-label small text-muted mb-1">Search</label>
        <input type="text" name="q" class="form-control form-control-sm" placeholder="Description or event…" value="{{ $filters['q'] ?? '' }}">
      </div>
      <div class="col-md-2">
        <label class="form-label small text-muted mb-1">Module</label>
        <select name="module" class="form-select form-select-sm">
          @foreach($modules as $m)
            <option value="{{ $m }}" {{ ($filters['module'] ?? 'All') === $m ? 'selected' : '' }}>{{ $m }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label small text-muted mb-1">User</label>
        <select name="actor" class="form-select form-select-sm">
          <option value="">All users</option>
          @foreach($actors as $a)
            <option value="{{ $a->id }}" {{ (string)($filters['actor'] ?? '') === (string)$a->id ? 'selected' : '' }}>{{ $a->name }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label small text-muted mb-1">From</label>
        <input type="date" name="from" class="form-control form-control-sm" value="{{ $filters['from'] ?? '' }}">
      </div>
      <div class="col-md-2">
        <label class="form-label small text-muted mb-1">To</label>
        <input type="date" name="to" class="form-control form-control-sm" value="{{ $filters['to'] ?? '' }}">
      </div>
      <div class="col-md-1 d-flex gap-1">
        <button class="btn btn-primary btn-sm flex-fill" type="submit"><i class="ti ti-search"></i></button>
        <a href="{{ url('/admin/activity-logs') }}" class="btn btn-light btn-sm"><i class="ti ti-x"></i></a>
      </div>
    </form>
  </div>
</div>

<div class="wo-card">
  <div class="wo-table-wrap">
    <table class="wo-table wo-sticky-table">
      <thead><tr><th>Date &amp; Time</th><th>User</th><th>Action</th><th>Module</th><th>Description</th><th>IP</th><th></th></tr></thead>
      <tbody>
        @forelse($logs as $l)
          <tr>
            <td class="text-nowrap text-muted">{{ $l->created_at->format('M j, Y H:i') }}</td>
            <td class="fw-medium">{{ $l->actor?->name ?? 'System' }}</td>
            <td><code class="small">{{ $l->event_type }}</code></td>
            <td><span class="wo-badge wo-badge-neutral">{{ $l->module }}</span></td>
            <td class="small">{{ $l->description ?? '—' }}</td>
            <td class="font-monospace text-muted small">{{ $l->ip_address ?? '—' }}</td>
            <td>
              @if($l->metadata)
                <button type="button" class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#logDetail" data-log="{{ e(json_encode($l->only(['id','event_type','description','metadata','ip_address','created_at']))) }}">Details</button>
              @endif
            </td>
          </tr>
        @empty
          <tr><td colspan="7" class="text-center text-muted py-4">No activity recorded for these filters.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  @if($logs->hasPages())
    <div class="p-3">{{ $logs->links() }}</div>
  @endif
</div>

<div class="modal fade" id="logDetail" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title">Activity Detail</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body"><pre class="small bg-light p-3 rounded" id="logDetailBody" style="white-space:pre-wrap;"></pre></div>
    </div>
  </div>
</div>

@push('scripts')
<script>
document.getElementById('logDetail')?.addEventListener('show.bs.modal', function (e) {
  const data = JSON.parse(e.relatedTarget.dataset.log || '{}');
  document.getElementById('logDetailBody').textContent = JSON.stringify(data, null, 2);
});
</script>
@endpush
@endsection
