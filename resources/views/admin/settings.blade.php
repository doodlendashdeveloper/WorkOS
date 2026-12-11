@extends('layouts.app')

@section('content')
<div class="wo-page-header">
  <div>
    <h1 class="wo-page-title">Organization Settings</h1>
    <p class="wo-page-subtitle">Global workspace configuration, attendance policy, and security enforcement.</p>
  </div>
</div>

@if($saved)
  <div class="alert alert-success py-2 small mb-3">Organization settings updated successfully.</div>
@endif

<form action="{{ url('/admin/settings') }}" method="POST" class="wo-card p-4" style="max-width: 760px;">
  @csrf
  <div class="row g-3 mb-3">
    <div class="col-md-6">
      <label class="form-label">Company Name</label>
      <input type="text" name="companyName" class="form-control" value="{{ $settings['companyName'] ?? '' }}">
    </div>
    <div class="col-md-6">
      <label class="form-label">Primary Domain</label>
      <input type="text" name="domain" class="form-control" value="{{ $settings['domain'] ?? '' }}">
    </div>
  </div>
  <div class="row g-3 mb-3">
    <div class="col-md-4">
      <label class="form-label">Timezone</label>
      <input type="text" name="timezone" class="form-control" value="{{ $settings['timezone'] ?? '' }}">
    </div>
    <div class="col-md-3">
      <label class="form-label">Work Start</label>
      <input type="time" name="workStart" class="form-control" value="{{ $settings['workStart'] ?? '' }}">
    </div>
    <div class="col-md-3">
      <label class="form-label">Work End</label>
      <input type="time" name="workEnd" class="form-control" value="{{ $settings['workEnd'] ?? '' }}">
    </div>
    <div class="col-md-2">
      <label class="form-label">Grace (m)</label>
      <input type="number" name="lateGraceMinutes" class="form-control" value="{{ $settings['lateGraceMinutes'] ?? '' }}">
    </div>
  </div>
  <div class="form-check form-switch mb-2">
    <input class="form-check-input" type="checkbox" name="twoFactorRequired" id="tfaSwitch" {{ ($settings['twoFactorRequired'] ?? false) ? 'checked' : '' }}>
    <label class="form-check-label small" for="tfaSwitch">Require Two-Factor Authentication for all Admin &amp; Manager accounts</label>
  </div>
  <div class="form-check form-switch mb-4">
    <input class="form-check-input" type="checkbox" name="allowRemoteCheckIn" id="remoteSwitch" {{ ($settings['allowRemoteCheckIn'] ?? false) ? 'checked' : '' }}>
    <label class="form-check-label small" for="remoteSwitch">Allow remote check-in from distributed employee locations</label>
  </div>
  <button type="submit" class="btn btn-primary" {{ !$isAdmin ? 'disabled' : '' }}>Save Settings</button>
</form>
@endsection
