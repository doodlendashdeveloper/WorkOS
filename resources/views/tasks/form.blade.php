@extends('layouts.app')

@section('content')
<div class="wo-page-header">
  <div>
    <h1 class="wo-page-title">Edit Task</h1>
    <p class="wo-page-subtitle">Update task details, scheduling, and assignees.</p>
  </div>
  <a href="{{ route('tasks.show', $task) }}" class="btn btn-wo-outline"><i class="ti ti-arrow-left me-1"></i>Back to task</a>
</div>

@if($errors->any())<div class="alert alert-danger py-2 small">{{ $errors->first() }}</div>@endif

<form method="POST" action="{{ route('tasks.update', $task) }}" class="wo-card" style="max-width: 900px;">
  @csrf
  @method('PUT')
  <div class="wo-card-header"><span class="wo-card-title">Task Details</span></div>
  <div class="wo-card-body">
    <div class="row g-3">
      <div class="col-md-8">
        <label for="taskTitle" class="form-label">Task title <span class="text-danger">*</span></label>
        <input id="taskTitle" type="text" name="title" class="form-control" value="{{ old('title', $task->title) }}" required maxlength="191">
      </div>
      <div class="col-md-4">
        <label class="form-label">Reference</label>
        <input type="text" class="form-control" value="{{ $task->reference }}" disabled>
      </div>
      <div class="col-12">
        <label for="taskDescription" class="form-label">Description</label>
        <textarea id="taskDescription" name="description" class="form-control" rows="4">{{ old('description', $task->description) }}</textarea>
      </div>
      <div class="col-md-6">
        <label for="taskProject" class="form-label">Project</label>
        <select id="taskProject" name="project_id" class="form-select">
          <option value="">No project</option>
          @foreach($allProjects as $project)
            <option value="{{ $project->id }}" @selected((string) old('project_id', $task->project_id) === (string) $project->id)>{{ $project->code }} — {{ $project->name }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-md-6">
        <label for="taskMilestone" class="form-label">Milestone</label>
        <select id="taskMilestone" name="milestone_id" class="form-select">
          <option value="">No milestone</option>
          @foreach($milestones as $milestone)
            <option value="{{ $milestone->id }}" data-project-id="{{ $milestone->project_id }}" @selected((string) old('milestone_id', $task->milestone_id) === (string) $milestone->id)>{{ $milestone->title }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-md-4">
        <label for="taskStatus" class="form-label">Status</label>
        <select id="taskStatus" name="status" class="form-select" required>
          @foreach($statuses as $status)
            <option value="{{ $status->name }}" @selected(old('status', $task->status?->name) === $status->name)>{{ $status->name }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-md-4">
        <label for="taskPriority" class="form-label">Priority</label>
        <select id="taskPriority" name="priority" class="form-select" required>
          @foreach($priorities as $priority)
            <option value="{{ $priority }}" @selected(old('priority', $task->priority) === $priority)>{{ $priority }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-md-4">
        <label for="taskEstimatedHours" class="form-label">Estimated hours</label>
        <input id="taskEstimatedHours" type="number" name="estimated_hours" class="form-control" value="{{ old('estimated_hours', $task->estimated_hours) }}" min="0" step="0.5">
      </div>
      <div class="col-md-6">
        <label for="taskStartDate" class="form-label">Start date</label>
        <input id="taskStartDate" type="date" name="start_date" class="form-control" value="{{ old('start_date', optional($task->start_date)->format('Y-m-d')) }}">
      </div>
      <div class="col-md-6">
        <label for="taskDueDate" class="form-label">Due date</label>
        <input id="taskDueDate" type="date" name="due_date" class="form-control" value="{{ old('due_date', optional($task->due_date)->format('Y-m-d')) }}">
      </div>
      @can('assign', $task)
        <div class="col-12">
          <label for="taskAssignees" class="form-label">Assignees</label>
          <input type="hidden" name="assignee_ids[]" value="">
          @php($selectedAssignees = collect(old('assignee_ids', $task->assignees->pluck('id')->all()))->map(fn ($id) => (string) $id)->all())
          <select id="taskAssignees" name="assignee_ids[]" class="form-select task-assignee-select" multiple data-placeholder="Select assignees">
            @foreach($allEmployees as $employee)
              <option value="{{ $employee->id }}" @selected(in_array((string) $employee->id, $selectedAssignees, true))>{{ $employee->user?->name ?? $employee->employee_code }}</option>
            @endforeach
          </select>
        </div>
      @else
        <div class="col-12">
          <label class="form-label">Assignees</label>
          <div class="form-control-plaintext">{{ $task->assignees->pluck('user.name')->filter()->implode(', ') ?: 'Unassigned' }}</div>
        </div>
      @endcan
    </div>
  </div>
  <div class="wo-card-body border-top d-flex gap-2" style="border-color: var(--wo-border) !important;">
    <button type="submit" class="btn btn-primary btn-sm"><i class="ti ti-check me-1"></i>Save Task</button>
    <a href="{{ route('tasks.show', $task) }}" class="btn btn-wo-outline btn-sm">Cancel</a>
  </div>
</form>
@endsection
