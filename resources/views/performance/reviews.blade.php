@extends('layouts.app')

@section('content')
@php
  $statusBadge = [
    'draft'=>'wo-badge-neutral','pending_self_assessment'=>'wo-badge-info','pending_manager'=>'wo-badge-warning',
    'submitted'=>'wo-badge-primary','under_review'=>'wo-badge-primary','changes_requested'=>'wo-badge-danger',
    'completed'=>'wo-badge-success','approved'=>'wo-badge-success',
  ];
@endphp
<div class="wo-page-header">
  <div>
    <h1 class="wo-page-title">Performance Reviews</h1>
    <p class="wo-page-subtitle">Review cycles, self-assessments, manager evaluations, and finalized reviews.</p>
  </div>
  <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newCycleModal">
    <i class="ti ti-plus me-1"></i>New Cycle
  </button>
</div>

{{-- Cycle summary cards --}}
<div class="row g-3 mb-4">
  @foreach($cycles->take(4) as $c)
    <div class="col-md-3">
      <div class="wo-kpi-card">
        <div class="wo-kpi-label">{{ $c->name }} <span class="wo-badge {{ $c->status==='open'?'wo-badge-success':'wo-badge-neutral' }} ms-1">{{ ucfirst($c->status) }}</span></div>
        <div class="wo-kpi-value" style="font-size:1.4rem;">{{ $c->reviews_count }}</div>
        <div class="text-muted small">{{ ucfirst($c->type) }} · {{ $c->start_date->format('M j') }} – {{ $c->end_date->format('M j, Y') }}</div>
        @if($c->status !== 'closed')
          <form method="POST" action="{{ url('/reviews/cycles/'.$c->id.'/status') }}" class="mt-2">
            @csrf
            <input type="hidden" name="status" value="{{ $c->status === 'open' ? 'closed' : 'open' }}">
            <button class="btn btn-sm {{ $c->status === 'open' ? 'btn-light' : 'btn-success' }}">{{ $c->status === 'open' ? 'Close cycle' : 'Open cycle' }}</button>
          </form>
        @endif
      </div>
    </div>
  @endforeach
  @if($cycles->isEmpty())
    <div class="col-12"><div class="wo-card p-4 text-center text-muted">No review cycles yet — create one to launch performance reviews.</div></div>
  @endif
</div>

<div class="row g-3">
  <div class="col-lg-7">
    <div class="wo-card">
      <div class="wo-card-header d-flex justify-content-between align-items-center">
        <h2 class="wo-card-title">Reviews</h2>
        <form method="GET" class="d-flex gap-2">
          <select name="cycle" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="">All cycles</option>
            @foreach($cycles as $c)<option value="{{ $c->id }}" {{ ($filters['cycle'] ?? '') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>@endforeach
          </select>
          <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="">All statuses</option>
            @foreach(['pending_self_assessment','pending_manager','submitted','completed'] as $s)
              <option value="{{ $s }}" {{ ($filters['status'] ?? '') === $s ? 'selected' : '' }}>{{ ucfirst(str_replace('_',' ',$s)) }}</option>
            @endforeach
          </select>
        </form>
      </div>
      <div class="wo-table-wrap">
        <table class="wo-table">
          <thead><tr><th>Employee</th><th>Cycle</th><th>Reviewer</th><th>Rating</th><th>Status</th><th></th></tr></thead>
          <tbody>
            @forelse($reviews as $r)
              <tr>
                <td class="fw-semibold">{{ $r->employee?->name ?? '—' }}</td>
                <td>{{ $r->cycle?->name ?? '—' }}</td>
                <td>{{ $r->reviewer?->name ?? '—' }}</td>
                <td>@if($r->rating)<span class="fw-bold">{{ $r->rating }}</span>/5 @else — @endif</td>
                <td><span class="wo-badge {{ $statusBadge[$r->status] ?? 'wo-badge-neutral' }}">{{ ucfirst(str_replace('_',' ',$r->status)) }}</span></td>
                <td><button class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#reviewDetail" data-review="{{ e(json_encode(['id'=>$r->id,'employee'=>$r->employee?->name,'cycle'=>$r->cycle?->name,'rating'=>$r->rating,'status'=>$r->status,'strengths'=>$r->strengths,'areas'=>$r->areas_for_improvement,'feedback'=>$r->manager_feedback,'recs'=>$r->recommendations,'criteria'=>$r->criteria_scores,'self'=>$r->self_assessment])) }}">View</button></td>
              </tr>
            @empty
              <tr><td colspan="6" class="text-center text-muted py-4">No reviews yet.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
      @if($reviews->hasPages())<div class="p-3">{{ $reviews->links() }}</div>@endif
    </div>
  </div>

  <div class="col-lg-5">
    <div class="wo-card">
      <div class="wo-card-header"><h2 class="wo-card-title">My Reviews</h2></div>
      <div class="list-group list-group-flush">
        @forelse($myReviews as $r)
          @php $isEmployee = $myProfile && $r->employee_id === $myProfile->id; @endphp
          <div class="list-group-item">
            <div class="d-flex justify-content-between align-items-start">
              <div>
                <div class="fw-semibold small">{{ $isEmployee ? 'As employee' : 'To review' }} · {{ $r->cycle?->name ?? '—' }}</div>
                <div class="text-muted small">{{ $isEmployee ? ($r->employee?->name ?? '') : ($r->employee?->name ?? '—') }}{{ $r->rating ? ' · '.$r->rating.'/5' : '' }}</div>
              </div>
              <span class="wo-badge {{ $statusBadge[$r->status] ?? 'wo-badge-neutral' }}">{{ ucfirst(str_replace('_',' ',$r->status)) }}</span>
            </div>
            <div class="d-flex gap-2 mt-2">
              @if($isEmployee && in_array($r->status, ['pending_self_assessment','pending_manager','changes_requested'], true))
                <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#selfAssess" data-id="{{ $r->id }}">Self-assess</button>
              @endif
              @if(!$isEmployee && $myProfile && in_array($r->status, ['pending_manager','pending_self_assessment','changes_requested','submitted'], true))
                <button class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#managerReview" data-id="{{ $r->id }}" data-criteria="{{ e(json_encode($r->cycle?->criteria ?? [])) }}">Evaluate</button>
              @endif
              @if($r->status === 'submitted' && ($myProfile && ($r->employee?->reporting_manager_id === $myProfile->id)) )
                <form method="POST" action="{{ url('/reviews/'.$r->id.'/finalize') }}">@csrf<button class="btn btn-sm btn-dark">Finalize</button></form>
              @endif
            </div>
          </div>
        @empty
          <div class="list-group-item text-muted text-center py-4">No reviews assigned to you.</div>
        @endforelse
      </div>
    </div>
  </div>
</div>

{{-- New Cycle Modal --}}
<div class="modal fade" id="newCycleModal" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <form method="POST" action="{{ url('/reviews/cycles') }}">
        @csrf
        <div class="modal-header"><h5 class="modal-title">New Review Cycle</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <div class="row g-2">
            <div class="col-md-6"><label class="form-label small">Name *</label><input name="name" class="form-control form-control-sm" placeholder="e.g. Q1 2026 Review" required></div>
            <div class="col-md-6"><label class="form-label small">Type *</label>
              <select name="type" class="form-select form-select-sm" required>
                @foreach(['monthly','quarterly','half_yearly','annual','probation','custom'] as $t)<option value="{{ $t }}">{{ ucfirst(str_replace('_',' ',$t)) }}</option>@endforeach
              </select>
            </div>
            <div class="col-md-4"><label class="form-label small">Start *</label><input type="date" name="start_date" class="form-control form-control-sm" required></div>
            <div class="col-md-4"><label class="form-label small">End *</label><input type="date" name="end_date" class="form-control form-control-sm" required></div>
            <div class="col-md-4"><label class="form-label small">Submission deadline</label><input type="date" name="submission_deadline" class="form-control form-control-sm"></div>
            <div class="col-md-6"><label class="form-label small">Linked KPI period</label>
              <select name="kpi_period_id" class="form-select form-select-sm"><option value="">None</option>
                @foreach($periods as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach
              </select>
            </div>
            <div class="col-md-6 d-flex align-items-end">
              <div class="form-check"><input class="form-check-input" type="checkbox" name="self_assessment_enabled" value="1" checked><label class="form-check-label small">Self-assessment enabled</label></div>
              <div class="form-check ms-3"><input class="form-check-input" type="checkbox" name="launch" value="1"><label class="form-check-label small">Launch reviews for all employees now</label></div>
            </div>
            <div class="col-12">
              <label class="form-label small">Criteria (optional — name + weight)</label>
              <div id="critRows">
                <div class="row g-2 mb-1 criterion-row">
                  <div class="col-md-8"><input name="criteria[0][name]" class="form-control form-control-sm" placeholder="e.g. Productivity"></div>
                  <div class="col-md-4"><input name="criteria[0][weight]" type="number" step="any" class="form-control form-control-sm" placeholder="Weight" value="1"></div>
                </div>
              </div>
              <button type="button" class="btn btn-sm btn-light" id="addCrit"><i class="ti ti-plus"></i> Add criterion</button>
            </div>
          </div>
        </div>
        <div class="modal-footer"><button class="btn btn-primary btn-sm">Create Cycle</button></div>
      </form>
    </div>
  </div>
</div>

{{-- Self-Assessment Modal --}}
<div class="modal fade" id="selfAssess" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form method="POST" id="selfForm">
        @csrf
        <div class="modal-header"><h5 class="modal-title">Self-Assessment</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <div class="mb-2"><label class="form-label small">Overall self-rating (1–5)</label>
            <select name="self_ratings[overall]" class="form-select form-select-sm">@for($i=1;$i<=5;$i++)<option value="{{ $i }}">{{ $i }}</option>@endfor</select>
          </div>
          <div class="mb-2"><label class="form-label small">Comments</label><textarea name="self_comments" class="form-control form-control-sm" rows="4" placeholder="Key achievements, challenges, goals…"></textarea></div>
        </div>
        <div class="modal-footer"><button class="btn btn-primary btn-sm">Submit</button></div>
      </form>
    </div>
  </div>
</div>

{{-- Manager Review Modal --}}
<div class="modal fade" id="managerReview" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <form method="POST" id="mgrForm">
        @csrf
        <div class="modal-header"><h5 class="modal-title">Manager Evaluation</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <div class="row g-2">
            <div class="col-md-6"><label class="form-label small">Overall rating (0–5) *</label><input type="number" name="rating" step="0.1" min="0" max="5" class="form-control form-control-sm" required></div>
            <div class="col-md-6"><label class="form-label small">KPI score reference</label><input class="form-control form-control-sm" disabled placeholder="Auto-linked from KPI period"></div>
          </div>
          <div id="critScoreRows" class="mt-3"></div>
          <div class="mt-3"><label class="form-label small">Strengths</label><textarea name="strengths" class="form-control form-control-sm" rows="2"></textarea></div>
          <div class="mt-2"><label class="form-label small">Areas for improvement</label><textarea name="areas_for_improvement" class="form-control form-control-sm" rows="2"></textarea></div>
          <div class="mt-2"><label class="form-label small">Manager feedback</label><textarea name="manager_feedback" class="form-control form-control-sm" rows="2"></textarea></div>
          <div class="mt-2"><label class="form-label small">Recommendations / goals</label><textarea name="recommendations" class="form-control form-control-sm" rows="2"></textarea></div>
        </div>
        <div class="modal-footer"><button class="btn btn-success btn-sm">Submit Evaluation</button></div>
      </form>
    </div>
  </div>
</div>

{{-- Review Detail Modal --}}
<div class="modal fade" id="reviewDetail" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title">Review Detail</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body" id="reviewDetailBody"></div>
    </div>
  </div>
</div>

@push('scripts')
@php
  $cyclesJson = $cycles->mapWithKeys(fn($c)=>[$c->id=>$c->criteria ?? []])->toJson();
@endphp
<script>
const cycleCriteria = {!! $cyclesJson !!};
let critIdx = 1;
document.getElementById('addCrit')?.addEventListener('click', () => {
  const row = document.querySelector('#critRows .criterion-row').cloneNode(true);
  row.querySelectorAll('input').forEach(el => { el.name = el.name.replace(/\[\d+\]/, '['+critIdx+']'); el.value=''; });
  document.getElementById('critRows').appendChild(row); critIdx++;
});

// Point modals' forms at the right review
['selfAssess','managerReview'].forEach(id => {
  document.getElementById(id)?.addEventListener('show.bs.modal', e => {
    document.getElementById(id==='selfAssess'?'selfForm':'mgrForm').action = '{{ url('/') }}/reviews/' + e.relatedTarget.dataset.id + '/' + (id==='selfAssess'?'self-assess':'manager-review');
    if (id==='managerReview') {
      const crit = JSON.parse(e.relatedTarget.dataset.criteria || '[]');
      const box = document.getElementById('critScoreRows');
      box.innerHTML = crit.length ? '<label class="form-label small fw-semibold">Criteria scores</label>' + crit.map((c,i)=>`
        <div class="row g-2 mb-2 align-items-center">
          <div class="col-md-4 small fw-medium">${c.name||'Criterion '+(i+1)}</div>
          <div class="col-md-2"><select name="criteria_scores[${i}][rating]" class="form-select form-select-sm"><option value="">—</option>@for($j=1;$j<=5;$j++)<option value="{{$j}}">{{$j}}</option>@endfor</select></div>
          <div class="col-md-6"><input name="criteria_scores[${i}][comment]" class="form-control form-control-sm" placeholder="Comment"></div>
        </div>`).join('') : '';
    }
  });
});

document.getElementById('reviewDetail')?.addEventListener('show.bs.modal', function (e) {
  const d = JSON.parse(e.relatedTarget.dataset.review || '{}');
  const crit = (d.criteria||[]).map(c=>`<tr><td>${c.criterion}</td><td>${c.rating ?? '—'}</td><td>${c.weight}</td><td class="small">${c.comment ?? ''}</td></tr>`).join('');
  document.getElementById('reviewDetailBody').innerHTML = `
    <p><strong>${d.employee}</strong> · ${d.cycle} · <span class="badge bg-secondary">${d.status}</span>${d.rating?' · Rating '+d.rating+'/5':''}</p>
    ${d.self?`<h6>Self-assessment</h6><pre class="small bg-light p-2 rounded">${JSON.stringify(d.self,null,2)}</pre>`:''}
    ${crit?`<h6>Criteria</h6><table class="table table-sm"><thead><tr><th>Criterion</th><th>Rating</th><th>Wt</th><th>Comment</th></tr></thead><tbody>${crit}</tbody></table>`:''}
    ${d.strengths?`<p><strong>Strengths:</strong> ${d.strengths}</p>`:''}
    ${d.areas?`<p><strong>Areas:</strong> ${d.areas}</p>`:''}
    ${d.feedback?`<p><strong>Feedback:</strong> ${d.feedback}</p>`:''}
    ${d.recs?`<p><strong>Recommendations:</strong> ${d.recs}</p>`:''}`;
});
</script>
@endpush
@endsection
