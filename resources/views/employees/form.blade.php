@extends('layouts.app')

@section('content')
@php
  $isEdit = (bool) $employee;
  $old = fn ($k, $d = null) => old($k, $d);
  $emp = $employee;
  $emergency = $emp?->emergency_contact ?? [];
  $imageUrl = $isEdit ? app(\App\Services\EmployeeService::class)->imageUrl($emp) : '';
@endphp

<div class="wo-page-header">
  <div>
    <h1 class="wo-page-title">{{ $isEdit ? 'Edit '.$employee->employee_code : 'New Employee' }}</h1>
    <p class="wo-page-subtitle">{{ $isEdit ? 'Update profile, employment and account details.' : 'Creates a user account (Employee role) and employee profile.' }}</p>
  </div>
  <a href="{{ url('/employees') }}" class="btn btn-wo-outline"><i class="ti ti-arrow-left me-1"></i>Back</a>
</div>

@if($errors->any())
  <div class="alert alert-danger py-2 small">{{ $errors->first() }}</div>
@endif

<form method="POST" action="{{ $isEdit ? url('/employees/'.$employee->id) : url('/employees') }}" enctype="multipart/form-data">
  @csrf
  @if($isEdit) @method('PUT') @endif

  <div class="row g-3">
    {{-- Personal --}}
    <div class="col-lg-7">
      <div class="wo-card mb-3">
        <div class="wo-card-header"><span class="wo-card-title">Personal Information</span></div>
        <div class="wo-card-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label small fw-medium">Full name <span class="text-danger">*</span></label>
              <input type="text" name="name" class="form-control" value="{{ $old('name', $emp?->user?->name) }}" required>
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-medium">Work email <span class="text-danger">*</span></label>
              <input type="email" name="email" class="form-control" value="{{ $old('email', $emp?->user?->email) }}" required>
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-medium">Phone</label>
              <input type="text" name="phone" class="form-control" value="{{ $old('phone', $emp?->phone) }}" placeholder="+1 555 000 0000">
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-medium">Profile photo</label>
              <input type="file" name="profile_image" id="profileImage" class="form-control" accept="image/jpeg,image/png,image/webp">
              <div class="form-text" style="font-size:11px;">JPG/PNG/WebP, max 2MB.</div>
              <div id="imagePreview" class="mt-2">
                @if($imageUrl)<img src="{{ $imageUrl }}" class="rounded-circle" width="56" height="56" style="object-fit:cover;" alt="">@endif
              </div>
              @if($isEdit && $imageUrl)
                <div class="form-check mt-1">
                  <input class="form-check-input" type="checkbox" name="remove_image" value="1" id="removeImage">
                  <label class="form-check-label small" for="removeImage">Remove photo</label>
                </div>
              @endif
            </div>
            @unless($isEdit)
              <div class="col-12">
                <div class="border rounded p-3" style="border-color: var(--wo-border) !important;">
                  <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="set_password" value="1" id="setPassword">
                    <label class="form-check-label small fw-medium" for="setPassword">Set a password now</label>
                  </div>
                  <div class="text-muted mt-1" style="font-size:11px;">Leave unchecked to email the employee a password-reset link instead.</div>
                  <div class="row g-2 mt-1" id="passwordFields" style="display:none;">
                    <div class="col-md-6">
                      <input type="password" name="password" class="form-control form-control-sm" placeholder="Password (min 8)">
                    </div>
                    <div class="col-md-6">
                      <input type="password" name="password_confirmation" class="form-control form-control-sm" placeholder="Confirm password">
                    </div>
                  </div>
                </div>
              </div>
            @endunless
          </div>
        </div>
      </div>

      <div class="wo-card mb-3">
        <div class="wo-card-header"><span class="wo-card-title">Employment</span></div>
        <div class="wo-card-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label small fw-medium">Department <span class="text-danger">*</span></label>
              <select name="department_id" id="departmentId" class="form-select" required>
                <option value="">Select…</option>
                @foreach($departments as $d)<option value="{{ $d->id }}" @selected(old('department_id', $emp?->department_id) == $d->id)>{{ $d->name }}</option>@endforeach
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-medium" for="designationId">Designation</label>
              <select name="designation_id" id="designationId" class="form-select">
                <option value="">Select…</option>
                @foreach($designations as $d)<option value="{{ $d->id }}" @selected(old('designation_id', $emp?->designation_id) == $d->id)>{{ $d->name }}</option>@endforeach
              </select>
              @if(auth()->user()->can('employees.create') || auth()->user()->can('departments.update'))
                <details class="mt-2">
                  <summary class="small text-primary" style="cursor:pointer;">Add a designation</summary>
                  <div class="d-flex gap-2 mt-2">
                    <input type="text" id="newDesignationName" class="form-control form-control-sm" maxlength="191" placeholder="New designation name">
                    <button type="button" id="addDesignation" class="btn btn-wo-outline btn-sm text-nowrap">Add</button>
                  </div>
                  <div id="designationFeedback" class="form-text" role="status" aria-live="polite"></div>
                </details>
              @endif
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-medium">Team</label>
              <select name="team_id" id="teamId" class="form-select">
                <option value="">Select…</option>
                @foreach($teams as $t)<option value="{{ $t->id }}" data-dept="{{ $t->department_id }}" @selected(old('team_id', $emp?->team_id) == $t->id)>{{ $t->name }}</option>@endforeach
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-medium">Reporting manager</label>
              <select name="reporting_manager_id" class="form-select">
                <option value="">None</option>
                @foreach($managers as $m)
                  <option value="{{ $m->id }}" @selected(old('reporting_manager_id', $emp?->reporting_manager_id) == $m->id)>{{ $m->user?->name ?? $m->employee_code }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-medium">Work schedule</label>
              <select name="work_schedule_id" class="form-select">
                <option value="">Default</option>
                @foreach($schedules as $s)<option value="{{ $s->id }}" @selected(old('work_schedule_id', $emp?->work_schedule_id) == $s->id)>{{ $s->name }}</option>@endforeach
              </select>
            </div>
            <div class="col-md-3">
              <label class="form-label small fw-medium">Joining date</label>
              <input type="date" name="joining_date" class="form-control" value="{{ $old('joining_date', $emp?->joining_date?->format('Y-m-d')) }}">
            </div>
            <div class="col-md-3">
              <label class="form-label small fw-medium">Status <span class="text-danger">*</span></label>
              <select name="employment_status" class="form-select" required>
                @foreach($statuses as $v => $l)<option value="{{ $v }}" @selected($old('employment_status', $emp?->employment_status ?? 'active') === $v)>{{ $l }}</option>@endforeach
              </select>
            </div>
          </div>
        </div>
      </div>

      <div class="wo-card mb-3">
        <div class="wo-card-header"><span class="wo-card-title">Professional</span></div>
        <div class="wo-card-body">
          <label class="form-label small fw-medium">Skills</label>
          <input type="text" name="skills" class="form-control" value="{{ $old('skills', is_array($emp?->skills) ? implode(', ', $emp->skills) : '') }}" placeholder="Comma separated, e.g. PHP, Laravel, MySQL">
        </div>
      </div>
    </div>

    {{-- Emergency contact --}}
    <div class="col-lg-5">
      <div class="wo-card mb-3">
        <div class="wo-card-header"><span class="wo-card-title">Emergency Contact</span></div>
        <div class="wo-card-body">
          <div class="mb-3">
            <label class="form-label small fw-medium">Contact name</label>
            <input type="text" name="emergency_name" class="form-control" value="{{ $old('emergency_name', $emergency['name'] ?? '') }}">
          </div>
          <div class="mb-3">
            <label class="form-label small fw-medium">Phone</label>
            <input type="text" name="emergency_phone" class="form-control" value="{{ $old('emergency_phone', $emergency['phone'] ?? '') }}">
          </div>
          <div>
            <label class="form-label small fw-medium">Relationship</label>
            <input type="text" name="emergency_relationship" class="form-control" value="{{ $old('emergency_relationship', $emergency['relationship'] ?? '') }}" placeholder="e.g. Spouse">
          </div>
        </div>
      </div>

      <div class="wo-card">
        <div class="wo-card-body text-muted" style="font-size:12px;">
          <i class="ti ti-info-circle me-1"></i>
          A linked user account is required (employee ID <code>{{ $isEdit ? $employee->employee_code : 'auto-generated' }}</code>). The account always receives the <strong>Employee</strong> role — privileged roles are managed under <a href="{{ url('/admin/users') }}">User Management</a>.
          @if(!$isEdit) Inactive/terminated status blocks sign-in automatically.
          @endif
        </div>
        <div class="wo-card-body border-top d-flex gap-2" style="border-color: var(--wo-border) !important;">
          <button type="submit" class="btn btn-primary btn-sm"><i class="ti ti-check me-1"></i>{{ $isEdit ? 'Save changes' : 'Create employee' }}</button>
          <a href="{{ url('/employees') }}" class="btn btn-wo-outline btn-sm">Cancel</a>
        </div>
      </div>
    </div>
  </div>
</form>
@endsection

@push('scripts')
<script>
(function () {
  // Dependent dropdown: filter teams by selected department
  var dept = document.getElementById('departmentId');
  var team = document.getElementById('teamId');
  function filterTeams() {
    var d = dept.value;
    Array.prototype.forEach.call(team.options, function (o) {
      if (!o.value) { o.hidden = false; return; }
      o.hidden = d !== '' && o.dataset.dept !== d;
    });
    if (team.selectedOptions.length && team.selectedOptions[0].hidden) team.value = '';
  }
  dept.addEventListener('change', filterTeams);
  filterTeams();

  // Create a department-scoped designation and select it without leaving the employee form.
  var designationButton = document.getElementById('addDesignation');
  if (designationButton) designationButton.addEventListener('click', function () {
    var designationName = document.getElementById('newDesignationName');
    var feedback = document.getElementById('designationFeedback');
    var name = designationName.value.trim();

    if (!dept.value) {
      feedback.textContent = 'Select a department first.';
      return;
    }
    if (!name) {
      feedback.textContent = 'Enter a designation name.';
      designationName.focus();
      return;
    }

    designationButton.disabled = true;
    feedback.textContent = 'Adding designation…';
    fetch('/departments/' + encodeURIComponent(dept.value) + '/designations', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('input[name="_token"]').value
      },
      body: JSON.stringify({ name: name })
    }).then(function (response) {
      return response.json().then(function (payload) {
        if (!response.ok) {
          feedback.textContent = (payload.errors && payload.errors.name && payload.errors.name[0])
            || payload.message || 'Could not add designation.';
          return;
        }

        var option = document.createElement('option');
        option.value = payload.designation.id;
        option.textContent = payload.designation.name;
        document.querySelector('select[name="designation_id"]').appendChild(option);
        document.querySelector('select[name="designation_id"]').value = option.value;
        designationName.value = '';
        feedback.textContent = 'Designation added and selected.';
      });
    }).catch(function () {
      feedback.textContent = 'Could not reach the server. Please try again.';
    }).finally(function () {
      designationButton.disabled = false;
    });
  });

  // Password fields toggle (create only)
  var cb = document.getElementById('setPassword');
  if (cb) cb.addEventListener('change', function () {
    document.getElementById('passwordFields').style.display = this.checked ? '' : 'none';
  });

  // Image preview
  var fi = document.getElementById('profileImage');
  if (fi) fi.addEventListener('change', function () {
    var f = this.files && this.files[0];
    if (!f) return;
    var img = document.createElement('img');
    img.className = 'rounded-circle mt-2'; img.width = 56; img.height = 56; img.style.objectFit = 'cover';
    img.src = URL.createObjectURL(f);
    var prev = document.getElementById('imagePreview');
    prev.innerHTML = ''; prev.appendChild(img);
  });
})();
</script>
@endpush
