@extends('layouts.app')

@section('content')
<div class="wo-page-header">
  <div>
    <h1 class="wo-page-title">KPI Management</h1>
    <p class="wo-page-subtitle">KPI templates, evaluation periods, and calculated employee scores from real task &amp; attendance data.</p>
  </div>
  <div class="d-flex gap-2">
    <a href="{{ url('/reviews') }}" class="btn btn-wo-outline">Performance Reviews</a>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newTemplateModal">
      <i class="ti ti-plus me-1"></i>New Template
    </button>
    <button type="button" class="btn btn-light" data-bs-toggle="modal" data-bs-target="#newPeriodModal">
      <i class="ti ti-calendar-plus me-1"></i>New Period
    </button>
  </div>
</div>

@php
  $statusBadge = ['calculated'=>'wo-badge-info','submitted'=>'wo-badge-warning','approved'=>'wo-badge-success','published'=>'wo-badge-primary'];
@endphp

<div class="row g-3 mb-4">
  <div class="col-md-4"><div class="wo-kpi-card"><div class="wo-kpi-label">Templates</div><div class="wo-kpi-value">{{ $templates->count() }}</div></div></div>
  <div class="col-md-4"><div class="wo-kpi-card"><div class="wo-kpi-label">Open Periods</div><div class="wo-kpi-value">{{ $periods->where('status','open')->count() }}</div></div></div>
  <div class="col-md-4"><div class="wo-kpi-card"><div class="wo-kpi-label">Scores Calculated</div><div class="wo-kpi-value">{{ $scores->count() }}</div></div></div>
</div>

<div class="row g-3">
  <div class="col-lg-7">
    <div class="wo-card">
      <div class="wo-card-header"><h2 class="wo-card-title">KPI Templates</h2></div>
      <div class="wo-table-wrap">
        <table class="wo-table">
          <thead><tr><th>Name</th><th>Category</th><th>Dept</th><th>Indicators</th><th>Freq</th><th>Status</th></tr></thead>
          <tbody>
            @forelse($templates as $t)
              <tr>
                <td>
                  <div class="fw-semibold">{{ $t->name }}</div>
                  @if($t->description)<div class="text-muted small">{{ \Illuminate\Support\Str::limit($t->description, 60) }}</div>@endif
                </td>
                <td>{{ $t->category?->name ?? '—' }}</td>
                <td>{{ $t->department?->name ?? 'All' }}</td>
                <td>{{ $t->indicators->count() }}</td>
                <td class="text-capitalize">{{ $t->reporting_frequency }}</td>
                <td><span class="wo-badge {{ $t->status === 'active' ? 'wo-badge-success' : 'wo-badge-neutral' }}">{{ ucfirst($t->status) }}</span></td>
              </tr>
              @if($t->indicators->isNotEmpty())
                <tr><td colspan="6" class="bg-light">
                  <div class="d-flex flex-wrap gap-2 py-1">
                    @foreach($t->indicators as $ind)
                      <span class="badge bg-white text-dark border">{{ $ind->name }} · {{ $ind->measurement_method }} · w{{ $ind->weight }}</span>
                    @endforeach
                  </div>
                </td></tr>
              @endif
            @empty
              <tr><td colspan="6" class="text-center text-muted py-4">No KPI templates yet — create one to start measuring performance.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>

    <div class="wo-card mt-3">
      <div class="wo-card-header"><h2 class="wo-card-title">Evaluation Periods</h2></div>
      <div class="wo-table-wrap">
        <table class="wo-table">
          <thead><tr><th>Name</th><th>Type</th><th>Start</th><th>End</th><th>Status</th></tr></thead>
          <tbody>
            @forelse($periods as $p)
              <tr>
                <td class="fw-semibold">{{ $p->name }}</td>
                <td class="text-capitalize">{{ $p->type }}</td>
                <td>{{ $p->start_date }}</td><td>{{ $p->end_date }}</td>
                <td><span class="wo-badge {{ $p->status === 'open' ? 'wo-badge-success' : 'wo-badge-neutral' }}">{{ ucfirst($p->status) }}</span></td>
              </tr>
            @empty
              <tr><td colspan="5" class="text-center text-muted py-4">No periods defined.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="wo-card">
      <div class="wo-card-header"><h2 class="wo-card-title">Calculate Score</h2></div>
      <div class="wo-card-body">
        <form method="POST" action="{{ url('/kpis/calculate') }}">
          @csrf
          <div class="mb-2">
            <label class="form-label small">Employee</label>
            <select name="employee_id" class="form-select form-select-sm" required>
              <option value="">Select…</option>
              @foreach($employees as $e)
                <option value="{{ $e->id }}">{{ $e->name }}</option>
              @endforeach
            </select>
          </div>
          <div class="mb-2">
            <label class="form-label small">KPI Template</label>
            <select name="template_id" class="form-select form-select-sm" required>
              <option value="">Select…</option>
              @foreach($templates as $t)
                <option value="{{ $t->id }}">{{ $t->name }}</option>
              @endforeach
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label small">Period</label>
            <select name="period_id" class="form-select form-select-sm" required>
              <option value="">Select…</option>
              @foreach($periods as $p)
                <option value="{{ $p->id }}">{{ $p->name }} ({{ $p->start_date }} → {{ $p->end_date }})</option>
              @endforeach
            </select>
          </div>
          <button class="btn btn-primary btn-sm w-100"><i class="ti ti-calculator me-1"></i>Calculate</button>
          <p class="text-muted small mt-2 mb-0">Auto-calculates from tasks &amp; attendance; manual indicators stay blank until adjusted.</p>
        </form>
      </div>
    </div>

    <div class="wo-card mt-3">
      <div class="wo-card-header"><h2 class="wo-card-title">Recent Scores</h2></div>
      <div class="wo-table-wrap" style="max-height:480px;overflow:auto;">
        <table class="wo-table">
          <thead><tr><th>Employee</th><th>Template</th><th>Period</th><th>Score</th><th>Status</th><th></th></tr></thead>
          <tbody>
            @forelse($scores as $s)
              <tr>
                <td class="fw-medium">{{ $s->employee_name ?? '—' }}</td>
                <td>{{ $s->template_name ?? '—' }}</td>
                <td class="small">{{ $s->period_name ?? '—' }}</td>
                <td class="fw-semibold">{{ $s->score }}<span class="text-muted fw-normal"> / {{ $s->max_score }}</span></td>
                <td><span class="wo-badge {{ $statusBadge[$s->status] ?? 'wo-badge-neutral' }}">{{ ucfirst($s->status) }}</span></td>
                <td class="text-nowrap">
                  <button class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#scoreDetail" data-score="{{ e(json_encode(['id'=>$s->id,'employee'=>$s->employee_name,'template'=>$s->template_name,'period'=>$s->period_name,'score'=>$s->score,'max'=>$s->max_score,'status'=>$s->status,'snapshot'=>json_decode($s->snapshot ?? '[]', true)])) }}">View</button>
                  @if($s->status !== 'approved')
                    <form method="POST" action="{{ url('/kpis/approve') }}" class="d-inline">@csrf
                      <input type="hidden" name="score_id" value="{{ $s->id }}">
                      <button class="btn btn-sm btn-success" title="Approve"><i class="ti ti-check"></i></button>
                    </form>
                  @endif
                </td>
              </tr>
            @empty
              <tr><td colspan="6" class="text-center text-muted py-4">No scores calculated yet.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

{{-- New Template Modal --}}
<div class="modal fade" id="newTemplateModal" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <form method="POST" action="{{ url('/kpis/templates') }}">
        @csrf
        <div class="modal-header"><h5 class="modal-title">New KPI Template</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <div class="row g-2 mb-3">
            <div class="col-md-6"><label class="form-label small">Name *</label><input name="name" class="form-control form-control-sm" required></div>
            <div class="col-md-6"><label class="form-label small">Category *</label>
              <select name="kpi_category_id" class="form-select form-select-sm" required>
                <option value="">Select…</option>
                @foreach($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
              </select>
            </div>
            <div class="col-md-6"><label class="form-label small">Department</label>
              <select name="department_id" class="form-select form-select-sm"><option value="">All departments</option>
                @foreach($departments as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach
              </select>
            </div>
            <div class="col-md-6"><label class="form-label small">Frequency</label>
              <select name="reporting_frequency" class="form-select form-select-sm">
                @foreach(['monthly','quarterly','half_yearly','annual','custom'] as $f)<option value="{{ $f }}" {{ $f==='monthly'?'selected':'' }}>{{ ucfirst(str_replace('_',' ',$f)) }}</option>@endforeach
              </select>
            </div>
            <div class="col-md-6"><label class="form-label small">Effective From</label><input type="date" name="effective_from" class="form-control form-control-sm"></div>
            <div class="col-md-6"><label class="form-label small">Effective To</label><input type="date" name="effective_to" class="form-control form-control-sm"></div>
            <div class="col-12"><label class="form-label small">Description</label><textarea name="description" class="form-control form-control-sm" rows="2"></textarea></div>
          </div>

          <label class="form-label small fw-semibold">Indicators</label>
          <div id="indRows">
            <div class="row g-2 mb-2 indicator-row">
              <div class="col-md-4"><input name="indicators[0][name]" class="form-control form-control-sm" placeholder="Indicator name *" required></div>
              <div class="col-md-3"><select name="indicators[0][measurement_method]" class="form-select form-select-sm" required>
                <option value="">Method…</option>
                <option value="tasks_completed">Tasks Completed (auto)</option>
                <option value="completion_rate">Completion Rate % (auto)</option>
                <option value="on_time_rate">On-Time Rate % (auto)</option>
                <option value="attendance_rate">Attendance Rate % (auto)</option>
                <option value="manual">Manual / Rating</option>
              </select></div>
              <div class="col-md-2"><input name="indicators[0][target_value]" type="number" step="any" class="form-control form-control-sm" placeholder="Target"></div>
              <div class="col-md-2"><input name="indicators[0][unit]" class="form-control form-control-sm" placeholder="Unit"></div>
              <div class="col-md-1"><input name="indicators[0][weight]" type="number" step="any" class="form-control form-control-sm" placeholder="Wt" value="1"></div>
            </div>
          </div>
          <button type="button" class="btn btn-sm btn-light" id="addIndicator"><i class="ti ti-plus"></i> Add indicator</button>
        </div>
        <div class="modal-footer"><button class="btn btn-primary btn-sm">Create Template</button></div>
      </form>
    </div>
  </div>
</div>

{{-- New Period Modal --}}
<div class="modal fade" id="newPeriodModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form method="POST" action="{{ url('/kpis/periods') }}">
        @csrf
        <div class="modal-header"><h5 class="modal-title">New KPI Period</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <div class="mb-2"><label class="form-label small">Name *</label><input name="name" class="form-control form-control-sm" placeholder="e.g. Q1 2026" required></div>
          <div class="mb-2"><label class="form-label small">Type *</label>
            <select name="type" class="form-select form-select-sm" required>
              @foreach(['monthly','quarterly','half_yearly','annual','custom'] as $t)<option value="{{ $t }}">{{ ucfirst(str_replace('_',' ',$t)) }}</option>@endforeach
            </select>
          </div>
          <div class="row g-2">
            <div class="col-6"><label class="form-label small">Start *</label><input type="date" name="start_date" class="form-control form-control-sm" required></div>
            <div class="col-6"><label class="form-label small">End *</label><input type="date" name="end_date" class="form-control form-control-sm" required></div>
          </div>
        </div>
        <div class="modal-footer"><button class="btn btn-primary btn-sm">Create Period</button></div>
      </form>
    </div>
  </div>
</div>

{{-- Score Detail Modal --}}
<div class="modal fade" id="scoreDetail" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title">KPI Score Detail</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body" id="scoreDetailBody"></div>
    </div>
  </div>
</div>

@push('scripts')
<script>
let indIdx = 1;
document.getElementById('addIndicator')?.addEventListener('click', () => {
  const row = document.querySelector('#indRows .indicator-row').cloneNode(true);
  row.querySelectorAll('input,select').forEach(el => {
    el.name = el.name.replace(/\[\d+\]/, '['+indIdx+']');
    if (el.type !== 'hidden') el.value = el.name.includes('weight') ? '1' : '';
  });
  document.getElementById('indRows').appendChild(row);
  indIdx++;
});

document.getElementById('scoreDetail')?.addEventListener('show.bs.modal', function (e) {
  const d = JSON.parse(e.relatedTarget.dataset.score || '{}');
  const rows = (d.snapshot || []).map(r => `
    <tr>
      <td>${r.name}</td><td><code>${r.method}</code>${r.auto?' <span class="badge bg-info text-dark">auto</span>':''}</td>
      <td>${r.target ?? '—'}</td><td>${r.actual ?? '—'}</td>
      <td>${r.achievement_pct !== null && r.achievement_pct !== undefined ? r.achievement_pct+'%' : '—'}</td>
      <td>${r.weight}</td>
    </tr>`).join('');
  document.getElementById('scoreDetailBody').innerHTML = `
    <p class="mb-2"><strong>${d.employee}</strong> · ${d.template} · ${d.period} · Score <strong>${d.score}/${d.max}</strong> · <span class="badge bg-secondary">${d.status}</span></p>
    <table class="table table-sm"><thead><tr><th>Indicator</th><th>Method</th><th>Target</th><th>Actual</th><th>Achieve</th><th>Wt</th></tr></thead><tbody>${rows || '<tr><td colspan="6" class="text-muted">No indicators.</td></tr>'}</tbody></table>`;
});
</script>
@endpush
@endsection
