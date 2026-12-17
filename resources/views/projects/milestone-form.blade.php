@extends('layouts.app')

@section('content')
@php($currentStatus = collect($statuses)->first(fn ($status) => strcasecmp($status, $milestone->status) === 0) ?? 'In Progress')

<div class="wo-page-header">
  <div>
    <h1 class="wo-page-title">Edit Milestone</h1>
    <p class="wo-page-subtitle">{{ $milestone->project?->code }} — {{ $milestone->project?->name }}</p>
  </div>
  <a href="{{ $returnToProject ? route('projects.show', ['project' => $milestone->project, 'tab' => 'milestones']) : url('/milestones') }}" class="btn btn-wo-outline">
    <i class="ti ti-arrow-left me-1"></i>Back
  </a>
</div>

@if($errors->any())<div class="alert alert-danger py-2 small">{{ $errors->first() }}</div>@endif

<form method="POST" action="{{ route('milestones.update', $milestone) }}" class="wo-card" style="max-width: 760px;">
  @csrf
  @method('PUT')
  <input type="hidden" name="return_to_project" value="{{ $returnToProject ? 1 : 0 }}">
  <div class="wo-card-header"><span class="wo-card-title">Milestone Details</span></div>
  <div class="wo-card-body">
    <div class="row g-3">
      <div class="col-12">
        <label for="milestoneTitle" class="form-label">Title <span class="text-danger">*</span></label>
        <input id="milestoneTitle" type="text" name="title" class="form-control" value="{{ old('title', $milestone->title) }}" maxlength="191" required>
      </div>
      <div class="col-md-6">
        <label for="milestoneOwner" class="form-label">Owner</label>
        <select id="milestoneOwner" name="owner_id" class="form-select">
          <option value="">Unassigned</option>
          @foreach($employees as $employee)
            <option value="{{ $employee->id }}" @selected((string) old('owner_id', $milestone->owner_id) === (string) $employee->id)>
              {{ $employee->user?->name ?? $employee->employee_code }}
            </option>
          @endforeach
        </select>
      </div>
      <div class="col-md-6">
        <label for="milestoneStatus" class="form-label">Status</label>
        <select id="milestoneStatus" name="status" class="form-select" required>
          @foreach($statuses as $status)
            <option value="{{ $status }}" @selected(old('status', $currentStatus) === $status)>{{ $status }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-md-6">
        <label for="milestoneStartDate" class="form-label">Start date</label>
        <input id="milestoneStartDate" type="date" name="start_date" class="form-control" value="{{ old('start_date', $milestone->start_date?->format('Y-m-d')) }}">
      </div>
      <div class="col-md-6">
        <label for="milestoneDueDate" class="form-label">Due date</label>
        <input id="milestoneDueDate" type="date" name="due_date" class="form-control" value="{{ old('due_date', $milestone->due_date?->format('Y-m-d')) }}">
      </div>
      <div class="col-12">
        <label for="milestoneDescription" class="form-label">Description</label>
        <textarea id="milestoneDescription" name="description" class="form-control" rows="3">{{ old('description', $milestone->description) }}</textarea>
      </div>
    </div>
  </div>
  <div class="wo-card-body border-top d-flex gap-2" style="border-color: var(--wo-border) !important;">
    <button type="submit" class="btn btn-primary btn-sm"><i class="ti ti-check me-1"></i>Save Milestone</button>
    <a href="{{ $returnToProject ? route('projects.show', ['project' => $milestone->project, 'tab' => 'milestones']) : url('/milestones') }}" class="btn btn-wo-outline btn-sm">Cancel</a>
  </div>
</form>
@endsection
