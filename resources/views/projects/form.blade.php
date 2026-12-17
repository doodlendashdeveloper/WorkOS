@extends('layouts.app')

@section('content')
@php($canManageMembers = auth()->user()->can('manageMembers', $project))
@php($projectStatus = in_array($project->status, $statuses, true) ? $project->status : $project->boardStatus())

<div class="wo-page-header">
  <div>
    <h1 class="wo-page-title">Edit Project</h1>
    <p class="wo-page-subtitle">Update project details and team assignments.</p>
  </div>
  <a href="{{ route('projects.show', $project) }}" class="btn btn-wo-outline"><i class="ti ti-arrow-left me-1"></i>Back to project</a>
</div>

@if($errors->any())<div class="alert alert-danger py-2 small">{{ $errors->first() }}</div>@endif

<form method="POST" action="{{ route('projects.update', $project) }}" class="wo-card" style="max-width: 900px;">
  @csrf
  @method('PUT')
  <div class="wo-card-header"><span class="wo-card-title">Project Details</span></div>
  <div class="wo-card-body">
    <div class="row g-3">
      <div class="col-md-8">
        <label for="projectName" class="form-label">Project name <span class="text-danger">*</span></label>
        <input id="projectName" type="text" name="name" class="form-control" value="{{ old('name', $project->name) }}" required maxlength="191">
      </div>
      <div class="col-md-4">
        <label for="projectCode" class="form-label">Project code <span class="text-danger">*</span></label>
        <input id="projectCode" type="text" name="code" class="form-control" value="{{ old('code', $project->code) }}" required maxlength="50">
      </div>
      <div class="col-md-6">
        <label for="projectDepartment" class="form-label">Department</label>
        <select id="projectDepartment" name="department_id" class="form-select">
          <option value="">No department</option>
          @foreach($departments as $department)
            <option value="{{ $department->id }}" @selected((string) old('department_id', $project->department_id) === (string) $department->id)>{{ $department->name }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-md-3">
        <label for="projectPriority" class="form-label">Priority</label>
        <select id="projectPriority" name="priority" class="form-select" required>
          @foreach($priorities as $priority)
            <option value="{{ $priority }}" @selected(old('priority', $project->priority) === $priority)>{{ $priority }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-md-3">
        <label for="projectStatus" class="form-label">Status</label>
        <select id="projectStatus" name="status" class="form-select" required>
          @foreach($statuses as $status)
            <option value="{{ $status }}" @selected(old('status', $projectStatus) === $status)>{{ $status }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-12">
        <label for="projectDescription" class="form-label">Description</label>
        <textarea id="projectDescription" name="description" class="form-control" rows="3">{{ old('description', $project->description) }}</textarea>
      </div>
      @if($canManageMembers)
        <div class="col-md-6">
          <label for="projectManager" class="form-label">Project manager</label>
          <select id="projectManager" name="manager_id" class="form-select">
            <option value="">No project manager</option>
            @foreach($employees as $employee)
              <option value="{{ $employee->id }}" @selected((string) old('manager_id', $project->manager_id) === (string) $employee->id)>{{ $employee->user?->name ?? $employee->employee_code }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-6">
          <label for="projectMembers" class="form-label">Team members</label>
          <input type="hidden" name="member_ids[]" value="">
          @php($selectedMembers = collect(old('member_ids', $project->employees->pluck('id')->all()))->map(fn ($id) => (string) $id)->all())
          <select id="projectMembers" name="member_ids[]" class="form-select" multiple size="5" aria-describedby="projectMembersHelp">
            @foreach($employees as $employee)
              <option value="{{ $employee->id }}" @selected(in_array((string) $employee->id, $selectedMembers, true))>{{ $employee->user?->name ?? $employee->employee_code }}</option>
            @endforeach
          </select>
          <div id="projectMembersHelp" class="form-text">The project manager is always included in the team.</div>
        </div>
      @else
        <div class="col-12">
          <label class="form-label">Project manager</label>
          <div class="form-control-plaintext">{{ $project->manager?->user?->name ?? 'Not assigned' }}</div>
        </div>
      @endif
      <div class="col-md-3">
        <label for="projectStartDate" class="form-label">Start date</label>
        <input id="projectStartDate" type="date" name="start_date" class="form-control" value="{{ old('start_date', $project->start_date?->format('Y-m-d')) }}">
      </div>
      <div class="col-md-3">
        <label for="projectTargetDate" class="form-label">Target date</label>
        <input id="projectTargetDate" type="date" name="target_date" class="form-control" value="{{ old('target_date', $project->target_date?->format('Y-m-d')) }}">
      </div>
      <div class="col-md-3">
        <label for="projectBudget" class="form-label">Budget</label>
        <input id="projectBudget" type="number" name="budget" class="form-control" min="0" step="0.01" value="{{ old('budget', $project->budget) }}">
      </div>
      <div class="col-md-3">
        <label for="projectProgress" class="form-label">Progress (%)</label>
        <input id="projectProgress" type="number" name="progress" class="form-control" min="0" max="100" step="0.01" value="{{ old('progress', $project->progress) }}">
      </div>
    </div>
  </div>
  <div class="wo-card-body border-top d-flex gap-2" style="border-color: var(--wo-border) !important;">
    <button type="submit" class="btn btn-primary btn-sm"><i class="ti ti-check me-1"></i>Save Project</button>
    <a href="{{ route('projects.show', $project) }}" class="btn btn-wo-outline btn-sm">Cancel</a>
  </div>
</form>
@endsection

@push('scripts')
<script>
$(function () {
  $('#projectMembers').select2({
    closeOnSelect: false,
    placeholder: 'Select team members',
    width: '100%'
  });
});
</script>
@endpush
