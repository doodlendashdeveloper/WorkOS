<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>{{ $title ?? 'Reset Password' }} — WorkOS</title>
  <link rel="icon" type="image/png" href="{{ asset('assets/theme/img/favicon.png') }}">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Golos+Text:wght@400..900&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap/css/bootstrap.min.css') }}">
  <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap-icons/font/bootstrap-icons.min.css') }}">
  <link rel="stylesheet" href="{{ asset('assets/css/workos.css') }}">
</head>
<body>
<div class="wo-auth-split">
  <div class="wo-auth-brand-panel" style="background-image: url('{{ asset('assets/theme/img/authentication/reset-bg.jpg') }}');">
    <a href="{{ url('/') }}" class="wo-auth-logo text-white">
      <span class="wo-brand-mark" style="width:34px;height:34px;border-radius:10px;">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><path d="M14 17.5h7M17.5 14v7"/></svg>
      </span>
      WorkOS
    </a>
    <div class="wo-auth-brand-inner">
      <h1 class="wo-auth-brand-title">Set a new password</h1>
      <p class="wo-auth-brand-text">Choose a strong password you don't use anywhere else. You'll be signed in automatically once it's updated.</p>
      <div class="wo-auth-brand-features">
        <div class="wo-auth-brand-feature"><i class="bi bi-shield-check"></i> Minimum 8 characters recommended</div>
        <div class="wo-auth-brand-feature"><i class="bi bi-key"></i> Avoid reusing passwords across systems</div>
      </div>
    </div>
    <div style="position:relative;z-index:1;font-size:0.75rem;color:rgba(255,255,255,0.55);">© {{ date('Y') }} WorkOS.</div>
  </div>

  <div class="wo-auth-form-panel">
    <div class="wo-auth-card">
      <div class="text-center mb-4">
        <span class="wo-brand-mark mx-auto mb-3 d-inline-flex" style="width:48px;height:48px;border-radius:14px;">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><path d="M14 17.5h7M17.5 14v7"/></svg>
        </span>
        <h1 class="h5 fw-bold mb-1">Choose a new password</h1>
        <p class="text-muted small mb-0">Enter your new password below.</p>
      </div>

      <form method="POST" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div class="mb-3">
          <label for="email" class="form-label">Email address</label>
          <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email', $email) }}" required autofocus autocomplete="username">
          @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="mb-3">
          <label for="password" class="form-label">New password</label>
          <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password" required autocomplete="new-password">
          @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="mb-4">
          <label for="password_confirmation" class="form-label">Confirm password</label>
          <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" required autocomplete="new-password">
        </div>
        <button type="submit" class="btn btn-primary w-100 py-2">Reset password</button>
      </form>
    </div>
  </div>
</div>
</body>
</html>
