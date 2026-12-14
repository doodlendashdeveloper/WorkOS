@extends('layouts.app')

@section('content')
@php
  $isEdit = (bool) $team;
  $selectedDept = old('department_id', $team?->department_id);
  $selectedMembers = old('members', $memberIds ?? []);
  $leadCanAssign = $isEdit ? auth()->user()->can('assignLead', $team) : true;
@endphp

<div class="wo-page-header">
  <div>
    <h1 class="wo-page-title">{{ $isEdit ? 'Edit '.$team->name : 'New Team' }}</h1>
    <p class="wo-page-subtitle">{{ $isEdit ? 'Update team details, lead and members.' : 'Create a team within a department.' }}</p>
  </div>
  <a href="{{ url('/teams') }}" class="btn btn-wo-outline"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>

@if($errors->any())<div class="alert alert-danger py-2 small">{{ $errors->first() }}</div>@endif

<form method="POST" action="{{ $isEdit ? url('/teams/'.$team->id) : url('/teams') }}">
  @csrf
  @if($isEdit) @method('PUT') @endif

  <div class="row g-3">
    <div class="col-lg-7">
      <div class="wo-card mb-3">
        <div class="wo-card-header"><span class="wo-card-title">Team Details</span></div>
        <div class="wo-card-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label small fw-medium">Team name <span class="text-danger">*</span></label>
              <input type="text" name="name" class="form-control" value="{{ old('name', $team?->name) }}" required>
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-medium">Code</label>
              <input type="text" name="code" class="form-control" value="{{ old('code', $team?->code) }}" maxlength="30">
            </div>
            <div class="col-12">
              <label class="form-label small fw-medium">Description</label>
              <textarea name="description" class="form-control" rows="2">{{ old('description', $team?->description) }}</textarea>
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-medium">Department <span class="text-danger">*</span></label>
              <select name="department_id" id="departmentId" class="form-select" required>
                <option value="">Select…</option>
                @foreach($departments as $d)<option value="{{ $d->id }}" @selected($selectedDept == $d->id)>{{ $d->name }}</option>@endforeach
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-medium">Team lead</label>
              <select name="lead_id" id="leadId" class="form-select" {{ $leadCanAssign ? '' : 'disabled' }}>
                <option value="">None</option>
                @foreach($employees as $e)
                  <option value="{{ $e->id }}" data-dept="{{ $e->department_id }}" @selected(old('lead_id', $team?->lead_id) == $e->id)>{{ $e->user?->name ?? $e->employee_code }}</option>
                @endforeach
                @if($isEdit && $team->lead && ! $employees->contains('id', $team->lead_id))
                  <option value="{{ $team->lead_id }}" selected>{{ $team->lead->user?->name ?? $team->lead->employee_code }} (other dept)</option>
                @endif
              </select>
              @unless($leadCanAssign)<input type="hidden" name="lead_id" value="{{ $team->lead_id }}">@endunless
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-medium">Status <span class="text-danger">*</span></label>
              <select name="status" class="form-select">
                @foreach($statuses as $v => $l)<option value="{{ $v }}" @selected(old('status', $team?->status ?? 'active') === $v)>{{ $l }}</option>@endforeach
              </select>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="col-lg-5">
      <div class="wo-card h-100">
        <div class="wo-card-header d-flex justify-content-between align-items-center">
          <span class="wo-card-title">Members</span>
          <span class="text-muted" style="font-size:11px;" id="memberCount">{{ count($selectedMembers) }} selected</span>
        </div>
        <div class="wo-card-body">
          <div class="border rounded p-2" style="max-height: 380px; overflow:auto; border-color: var(--wo-border) !important;">
            @forelse($allEmployees as $e)
              <div class="form-check member-row" data-dept="{{ $e->department_id }}">
                <input class="form-check-input member-check" type="checkbox" name="members[]" value="{{ $e->id }}" id="mem_{{ $e->id }}" @checked(in_array($e->id, array_map('intval', $selectedMembers), true))>
                <label class="form-check-label small" for="mem_{{ $e->id }}">
                  {{ $e->user?->name ?? $e->employee_code }}
                  <span class="text-muted" style="font-size:10px;">· {{ $e->department?->name ?? '—' }}</span>
                </label>
              </div>
            @empty
              <span class="text-muted small">No active employees available.</span>
            @endforelse
          </div>
          <div class="form-text mt-2" style="font-size:11px;">Only active employees are eligible. The team lead is added automatically.</div>
          @if($isEdit)
            <label class="form-label small fw-medium mt-3">Remove members</label>
            <div class="border rounded p-2" style="max-height:160px; overflow:auto; border-color: var(--wo-border) !important;">
              @foreach($team->employees as $m)
                <div class="form-check">
                  <input class="form-check-input" type="checkbox" name="remove_members[]" value="{{ $m->id }}" id="rm_{{ $m->id }}">
                  <label class="form-check-label small" for="rm_{{ $m->id }}">{{ $m->user?->name ?? $m->employee_code }}</label>
                </div>
              @endforeach
            </div>
          @endif
        </div>
        <div class="wo-card-body border-top d-flex gap-2" style="border-color: var(--wo-border) !important;">
          <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-check-lg me-1"></i>{{ $isEdit ? 'Save changes' : 'Create team' }}</button>
          <a href="{{ url('/teams') }}" class="btn btn-wo-outline btn-sm">Cancel</a>
        </div>
      </div>
    </div>
  </div>
</form>
@endsection

@push('scripts')
<script>
(function () {
  var dept = document.getElementById('departmentId');
  var rows = document.querySelectorAll('.member-row');
  var count = document.getElementById('memberCount');

  function applyDeptFilter() {
    var d = dept.value;
    rows.forEach(function (r) {
      var match = !d || r.dataset.dept === d;
      r.style.display = match ? '' : 'none';
      if (!match) {
        var cb = r.querySelector('.member-check');
        if (cb) cb.checked = false;
      }
    });
    updateCount();
  }
  function updateCount() {
    count.textContent = document.querySelectorAll('.member-check:checked').length + ' selected';
  }
  dept.addEventListener('change', applyDeptFilter);
  document.querySelectorAll('.member-check').forEach(function (c) { c.addEventListener('change', updateCount); });
  applyDeptFilter();
})();
</script>
@endpush
