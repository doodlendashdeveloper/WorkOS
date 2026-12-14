@extends('layouts.app')

@section('content')
@php $isEdit = (bool) $department; @endphp

<div class="wo-page-header">
  <div>
    <h1 class="wo-page-title">{{ $isEdit ? 'Edit '.$department->name : 'New Department' }}</h1>
    <p class="wo-page-subtitle">{{ $isEdit ? 'Update department details and head.' : 'Create a new organizational department.' }}</p>
  </div>
  <a href="{{ url('/departments') }}" class="btn btn-wo-outline"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>

@if($errors->any())<div class="alert alert-danger py-2 small">{{ $errors->first() }}</div>@endif

<form method="POST" action="{{ $isEdit ? url('/departments/'.$department->id) : url('/departments') }}" style="max-width: 720px;">
  @csrf
  @if($isEdit) @method('PUT') @endif

  <div class="wo-card mb-3">
    <div class="wo-card-header"><span class="wo-card-title">Details</span></div>
    <div class="wo-card-body">
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label small fw-medium">Department name <span class="text-danger">*</span></label>
          <input type="text" name="name" class="form-control" value="{{ old('name', $department?->name) }}" required>
        </div>
        <div class="col-md-6">
          <label class="form-label small fw-medium">Code</label>
          <input type="text" name="code" class="form-control" value="{{ old('code', $department?->code) }}" placeholder="e.g. ENG" maxlength="20">
        </div>
        <div class="col-12">
          <label class="form-label small fw-medium">Description</label>
          <textarea name="description" class="form-control" rows="3">{{ old('description', $department?->description) }}</textarea>
        </div>
        <div class="col-md-6">
          <label class="form-label small fw-medium">Department head</label>
          <select name="head_id" class="form-select">
            <option value="">None</option>
            @foreach($heads as $h)
              <option value="{{ $h->id }}" @selected(old('head_id', $department?->head_id) == $h->id)>{{ $h->user?->name ?? $h->employee_code }}</option>
            @endforeach
          </select>
          <div class="form-text" style="font-size:11px;">Active employees only.</div>
        </div>
        <div class="col-md-6">
          <label class="form-label small fw-medium">Status <span class="text-danger">*</span></label>
          <select name="status" class="form-select">
            @foreach($statuses as $v => $l)<option value="{{ $v }}" @selected(old('status', $department?->status ?? 'active') === $v)>{{ $l }}</option>@endforeach
          </select>
        </div>
      </div>
    </div>
    <div class="wo-card-body border-top d-flex gap-2" style="border-color: var(--wo-border) !important;">
      <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-check-lg me-1"></i>{{ $isEdit ? 'Save changes' : 'Create department' }}</button>
      <a href="{{ url('/departments') }}" class="btn btn-wo-outline btn-sm">Cancel</a>
    </div>
  </div>
</form>
@endsection
