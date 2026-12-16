@extends('layouts.app')
@section('title', 'Security Settings')
@section('breadcrumb')
  <li class="breadcrumb-item"><a href="{{ url('/') }}">Home</a></li>
  <li class="breadcrumb-item active">Settings</li>
@endsection
@section('content')
@include('settings._tabs')
@php($user = auth()->user())

@if(session('success'))<div class="alert alert-success py-2">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger py-2">{{ $errors->first() }}</div>@endif

<div class="row g-3">
  <div class="col-lg-7">
    <div class="card border-0 shadow-sm mb-3">
      <div class="card-body">
        <h6 class="fw-semibold mb-1">Password</h6>
        <p class="text-muted small mb-3">Last changed: {{ $user->updated_at?->diffForHumans() ?? '—' }}</p>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#passwordModal">Change Password</button>
      </div>
    </div>

    <div class="card border-0 shadow-sm mb-3">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-start">
          <div>
            <h6 class="fw-semibold mb-1">Two-Factor Authentication</h6>
            <p class="text-muted small mb-0">{{ $user->twoFactorEnabled() ? 'Enabled — your account is protected with an authenticator app.' : 'Add an extra layer of security using an authenticator app.' }}</p>
          </div>
          @if($user->twoFactorEnabled())
            <span class="badge bg-success-subtle text-success border">Enabled</span>
          @else
            <span class="badge bg-secondary-subtle text-secondary border">Disabled</span>
          @endif
        </div>
        @if(!$user->twoFactorEnabled() && !$user->two_factor_secret)
          <form method="POST" action="{{ route('settings.2fa.start') }}" class="mt-3">@csrf
            <button class="btn btn-outline-primary btn-sm">Set Up Authenticator App</button>
          </form>
        @elseif(!$user->twoFactorEnabled() && $user->two_factor_secret)
          <div class="mt-3 p-3 rounded" style="background:var(--light,#f6f8fb);">
            <p class="small mb-1 fw-medium">1. Enter this key in your authenticator app:</p>
            <code class="d-block mb-2 p-2 rounded" style="background:#fff;letter-spacing:1px;user-select:all;">{{ session('two_factor_setup_secret') }}</code>
            <p class="small mb-2">Or open: <code class="small">{{ session('two_factor_setup_uri') }}</code></p>
            <form method="POST" action="{{ route('settings.2fa.confirm') }}" class="d-flex gap-2 align-items-center">
              @csrf
              <input type="text" name="code" class="form-control form-control-sm" style="max-width:140px" placeholder="6-digit code" maxlength="6" required>
              <button class="btn btn-primary btn-sm">Verify &amp; Enable</button>
            </form>
          </div>
        @else
          <div class="mt-3 d-flex gap-2">
            <button class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#recoveryModal">Recovery Codes</button>
            <button class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#disable2faModal">Disable</button>
          </div>
        @endif
      </div>
    </div>

    <div class="card border-0 shadow-sm mb-3">
      <div class="card-body">
        <h6 class="fw-semibold mb-3">Verified Contact Information</h6>
        <div class="d-flex justify-content-between align-items-center mb-2">
          <div><div class="fw-medium small">{{ $user->email }}</div><small class="text-muted">Email · {{ $user->email_verified_at ? 'Verified ' . $user->email_verified_at->diffForHumans() : 'Not verified' }}</small></div>
          <a href="{{ route('settings.profile') }}" class="btn btn-sm btn-outline-primary">Change Email</a>
        </div>
        <div class="d-flex justify-content-between align-items-center">
          <div><div class="fw-medium small">{{ $user->employeeProfile?->phone ?? 'No phone number' }}</div><small class="text-muted">Phone · {{ $user->employeeProfile?->phone_verified_at ? 'Verified' : 'Not verified — SMS gateway not configured' }}</small></div>
          <a href="{{ route('settings.profile') }}" class="btn btn-sm btn-outline-primary">Change Number</a>
        </div>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="card border-0 shadow-sm mb-3">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <h6 class="fw-semibold mb-0">Devices &amp; Sessions</h6>
          @if($sessions->count() > 1)
            <button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#revokeAllModal">Sign out others</button>
          @endif
        </div>
        <div class="table-responsive" style="max-height:280px;overflow:auto;">
          <table class="table table-sm align-middle mb-0">
            <tbody>
            @forelse($sessions as $s)
              <tr>
                <td>
                  <div class="fw-medium small">{{ $s['agent'] }}{{ $s['is_current'] ? ' (this device)' : '' }}</div>
                  <small class="text-muted">{{ $s['ip'] }} · {{ $s['last_active'] }}</small>
                </td>
                <td class="text-end">
                  @if(!$s['is_current'])
                    <form method="POST" action="{{ route('settings.sessions.revoke', $s['id']) }}">@csrf
                      <button class="btn btn-sm btn-link text-danger p-0">Revoke</button>
                    </form>
                  @else
                    <span class="badge bg-success-subtle text-success border">Active</span>
                  @endif
                </td>
              </tr>
            @empty
              <tr><td class="text-muted small">No active sessions found.</td></tr>
            @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="card border-0 shadow-sm mb-3">
      <div class="card-body">
        <h6 class="fw-semibold mb-2">Account Activity</h6>
        <div style="max-height:280px;overflow:auto;">
          @forelse($logs as $log)
            <div class="d-flex gap-2 py-2 border-bottom">
              <i class="ti ti-shield-check text-muted mt-1"></i>
              <div class="small">
                <div class="fw-medium">{{ $log->description ?? $log->event }}</div>
                <small class="text-muted">{{ $log->created_at->diffForHumans() }} · {{ $log->ip_address }}</small>
              </div>
            </div>
          @empty
            <p class="text-muted small mb-0">No security events recorded yet.</p>
          @endforelse
        </div>
      </div>
    </div>

    <div class="card border-0 shadow-sm">
      <div class="card-body">
        <h6 class="fw-semibold text-danger mb-1">Deactivate Account</h6>
        <p class="text-muted small mb-2">Disables your access immediately. An administrator can reactivate your account. This is not a permanent deletion.</p>
        <button class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#deactivateModal">Deactivate Account</button>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="passwordModal" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content">
  <form method="POST" action="{{ route('settings.password.update') }}">@csrf
    <div class="modal-header"><h6 class="modal-title">Change Password</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
      <div class="mb-3"><label class="form-label">Current Password</label><input type="password" name="current_password" class="form-control" required></div>
      <div class="mb-3"><label class="form-label">New Password</label><input type="password" name="password" class="form-control" required><small class="text-muted">Min 8 chars, mixed case + number.</small></div>
      <div class="mb-1"><label class="form-label">Confirm New Password</label><input type="password" name="password_confirmation" class="form-control" required></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Update Password</button></div>
  </form>
</div></div></div>

<div class="modal fade" id="recoveryModal" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content">
  <form method="POST" action="{{ route('settings.2fa.recovery') }}">@csrf
    <div class="modal-header"><h6 class="modal-title">Regenerate Recovery Codes</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body"><p class="small text-muted">This invalidates your existing recovery codes. Enter your password to continue.</p>
      <input type="password" name="password" class="form-control" placeholder="Password" required></div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Regenerate</button></div>
  </form>
</div></div></div>

<div class="modal fade" id="disable2faModal" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content">
  <form method="POST" action="{{ route('settings.2fa.disable') }}">@csrf
    <div class="modal-header"><h6 class="modal-title">Disable Two-Factor Authentication</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
      <p class="small text-muted">Enter your password and a current authenticator code to disable 2FA.</p>
      <input type="password" name="password" class="form-control mb-2" placeholder="Password" required>
      <input type="text" name="code" class="form-control" placeholder="6-digit code" maxlength="6" required>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-danger">Disable 2FA</button></div>
  </form>
</div></div></div>

<div class="modal fade" id="revokeAllModal" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content">
  <form method="POST" action="{{ route('settings.sessions.revoke-others') }}">@csrf
    <div class="modal-header"><h6 class="modal-title">Sign out other devices</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body"><p class="small text-muted">Enter your password to sign out all sessions except this one.</p>
      <input type="password" name="password" class="form-control" placeholder="Password" required></div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-danger">Sign out others</button></div>
  </form>
</div></div></div>

<div class="modal fade" id="deactivateModal" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content">
  <form method="POST" action="{{ route('settings.deactivate') }}">@csrf
    <div class="modal-header"><h6 class="modal-title text-danger">Deactivate Account</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
      <div class="alert alert-warning small">You will be signed out immediately and lose access until an administrator reactivates your account.</div>
      <input type="password" name="password" class="form-control mb-2" placeholder="Password" required>
      <div class="form-check"><input class="form-check-input" type="checkbox" name="confirm" value="1" id="deactConfirm" required><label class="form-check-label small" for="deactConfirm">I understand my access will be disabled.</label></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-danger">Deactivate</button></div>
  </form>
</div></div></div>
@endsection
