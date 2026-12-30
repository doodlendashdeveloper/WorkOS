<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>{{ $title ?? 'Sign In' }} — WorkOS</title>
  <link rel="icon" type="image/png" href="{{ asset('assets/theme/img/favicon.png') }}">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Golos+Text:wght@400..900&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap/css/bootstrap.min.css') }}">
  <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap-icons/font/bootstrap-icons.min.css') }}">
  <link rel="stylesheet" href="{{ asset('assets/theme/css/style.css') }}?v={{ filemtime(public_path('assets/theme/css/style.css')) }}">
  <link rel="stylesheet" href="{{ asset('assets/css/workos.css') }}?v={{ filemtime(public_path('assets/css/workos.css')) }}">
</head>
<body class="account-page">
<div class="container-fluid p-3">
  <div class="row">
    <div class="col-xl-6 d-none d-xl-block">
      <div class="account-bg-01 position-relative d-flex flex-column justify-content-between p-4 text-white overflow-hidden">
        <div class="position-absolute top-0 start-0 w-100 h-100" style="background: linear-gradient(160deg, rgba(12,15,20,.8) 0%, rgba(60,10,5,.72) 55%, rgba(12,15,20,.88) 100%);"></div>
        <a href="{{ url('/') }}" class="position-relative d-inline-flex align-items-center gap-2 text-white text-decoration-none">
          <span class="wo-brand-mark" style="width:34px;height:34px;border-radius:9px;">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><path d="M14 17.5h7M17.5 14v7"/></svg>
          </span>
          <span class="fw-bold fs-5" style="letter-spacing:-0.02em;">WorkOS</span>
        </a>
        <div class="position-relative" style="max-width: 480px;">
          <h1 class="fw-bold mb-3" style="font-size: 3rem; letter-spacing: -0.03em; line-height: 1.15;color:white;">Workforce &amp; project management, unified.</h1>
          <p class="mb-4" style="color: rgba(255,255,255,.78); line-height: 1.6;">One platform for attendance, tasks, projects, performance and team collaboration — built for modern companies.</p>
          <div class="d-flex flex-column gap-2">
            <div class="d-flex align-items-center gap-2" style="font-size: .85rem; color: rgba(255,255,255,.85);"><i class="ti ti-circle-check"></i> Real-time attendance &amp; time tracking</div>
            <div class="d-flex align-items-center gap-2" style="font-size: .85rem; color: rgba(255,255,255,.85);"><i class="ti ti-circle-check"></i> Projects, tasks, kanban &amp; milestones</div>
            <div class="d-flex align-items-center gap-2" style="font-size: .85rem; color: rgba(255,255,255,.85);"><i class="ti ti-circle-check"></i> KPIs, reviews &amp; reporting</div>
            <div class="d-flex align-items-center gap-2" style="font-size: .85rem; color: rgba(255,255,255,.85);"><i class="ti ti-circle-check"></i> Notes, calendar &amp; team messaging</div>
          </div>
        </div>
        <div class="position-relative" style="font-size: .75rem; color: rgba(255,255,255,.55);">© {{ date('Y') }} WorkOS. Internal system — authorized personnel only.</div>
      </div>
    </div>

    <div class="col-xl-6 d-flex align-items-center justify-content-center" style="min-height: calc(100vh - 24px);">
      <div class="card border-0 shadow-sm" style="width: 100%; max-width: 420px;">
        <div class="card-body p-4 p-md-5">
          <div class="text-center mb-4">
            <span class="wo-brand-mark mx-auto mb-3 d-inline-flex" style="width:48px;height:48px;border-radius:14px;">
              <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><path d="M14 17.5h7M17.5 14v7"/></svg>
            </span>
            <h1 class="h5 fw-bold mb-1">Welcome back</h1>
            <p class="text-muted small mb-0">Sign in to your WorkOS account</p>
          </div>

          @if(session('status'))
            <div class="alert alert-success py-2 small">{{ session('status') }}</div>
          @endif

          <form method="POST" action="{{ route('login') }}">
            @csrf
            <div class="mb-3">
              <label for="email" class="form-label">Email address</label>
              <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
              @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="mb-3">
              <div class="d-flex justify-content-between align-items-center">
                <label for="password" class="form-label mb-0">Password</label>
                <a href="{{ route('password.request') }}" class="small text-decoration-none">Forgot password?</a>
              </div>
              <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password" required autocomplete="current-password">
              @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="form-check mb-4">
              <input class="form-check-input" type="checkbox" id="remember" name="remember">
              <label class="form-check-label small" for="remember">Remember me</label>
            </div>
            <button type="submit" class="btn btn-primary w-100 py-2">Sign in</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
@include('partials.preloader')
</body>
</html>
