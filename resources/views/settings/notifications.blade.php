@extends('layouts.app')
@section('title', 'Notification Settings')
@section('breadcrumb')
  <li class="breadcrumb-item"><a href="{{ url('/') }}">Home</a></li>
  <li class="breadcrumb-item active">Settings</li>
@endsection
@section('content')
@include('settings._tabs')

@if(session('success'))<div class="alert alert-success py-2">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger py-2">{{ $errors->first() }}</div>@endif

<form method="POST" action="{{ route('settings.notifications.update') }}">
  @csrf
  <div class="row g-3">
    <div class="col-lg-5">
      <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-transparent border-bottom py-3">
          <h6 class="mb-0 fw-semibold">General Notifications</h6>
          <small class="text-muted">Select notifications.</small>
        </div>
        <div class="card-body">
          @php($labels = ['in_app' => 'In-App Notifications', 'email' => 'Email Notifications', 'desktop' => 'Desktop Notifications', 'push' => 'Mobile Push Notifications', 'sms' => 'SMS Notifications'])
          @foreach($labels as $ch => $label)
            @php($unavailable = ($ch === 'sms' && !$smsAvailable) || ($ch === 'push' && !$pushAvailable))
            <div class="d-flex justify-content-between align-items-center py-2 {{ !$loop->last ? 'border-bottom' : '' }}">
              <div>
                <div class="fw-medium small">{{ $label }}</div>
                @if($unavailable)<small class="text-muted">Not configured on this server</small>@endif
              </div>
              <label class="wo-switch">
                <input type="hidden" name="prefs[global_{{ $ch }}]" value="0">
                <input type="checkbox" name="prefs[global_{{ $ch }}]" value="1" {{ $channels[$ch] ? 'checked' : '' }} {{ $unavailable ? 'disabled' : '' }}>
                <span class="wo-switch-slider"></span>
              </label>
            </div>
          @endforeach
        </div>
      </div>
    </div>

    <div class="col-lg-7">
      <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent border-bottom py-3">
          <h6 class="mb-0 fw-semibold">Custom Notifications</h6>
          <small class="text-muted">Select when you will be notified about the following events.</small>
        </div>
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
              <thead>
                <tr class="text-muted" style="font-size:.75rem;">
                  <th class="ps-3">Event</th>
                  <th class="text-center">In-App</th>
                  <th class="text-center">Email</th>
                  <th class="text-center">Desktop</th>
                  <th class="text-center">Push</th>
                  <th class="text-center pe-3">SMS</th>
                </tr>
              </thead>
              <tbody>
                @foreach($events as $eventKey => $row)
                  <tr>
                    <td class="ps-3 small fw-medium">{{ $events->keys()->search($eventKey) !== false ? \Illuminate\Support\Str::headline(str_replace('.', ' ', $eventKey)) : $eventKey }}</td>
                    @foreach(['in_app','email','desktop','push','sms'] as $ch)
                      <td class="text-center">
                        @php($unavailable = ($ch === 'sms' && !$smsAvailable) || ($ch === 'push' && !$pushAvailable))
                        <label class="wo-switch wo-switch-sm">
                          <input type="hidden" name="prefs[{{ $eventKey }}.{{ $ch }}]" value="0">
                          <input type="checkbox" name="prefs[{{ $eventKey }}.{{ $ch }}]" value="1" {{ $row[$ch] ? 'checked' : '' }} {{ $unavailable ? 'disabled' : '' }}>
                          <span class="wo-switch-slider"></span>
                        </label>
                      </td>
                    @endforeach
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="d-flex gap-2 mt-3">
    <button type="submit" class="btn btn-primary px-4">Save Changes</button>
    <button type="button" class="btn btn-light" onclick="if(confirm('Reset all notification preferences to defaults?')){document.querySelectorAll('input[type=checkbox]').forEach(c=>c.checked=c.defaultChecked)}">Reset to Default</button>
  </div>
</form>
@endsection
