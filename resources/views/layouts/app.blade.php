<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <meta name="app-url" content="{{ url('/') }}">
  <meta name="employee-id" content="{{ auth()->user()?->employeeProfile?->id ?? '' }}">
  <title>{{ $title ?? 'Dashboard' }} — WorkOS</title>
  <meta name="description" content="WorkOS — Enterprise Company Workforce & Project Management Platform">
  <link rel="icon" type="image/png" href="{{ asset('assets/theme/img/favicon.png') }}">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Golos+Text:wght@400..900&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap/css/bootstrap.min.css') }}">
  <link rel="stylesheet" href="{{ asset('assets/theme/plugins/tabler-icons/tabler-icons.min.css') }}?v={{ filemtime(public_path('assets/theme/plugins/tabler-icons/tabler-icons.min.css')) }}">
  <link rel="stylesheet" href="{{ asset('assets/theme/plugins/simplebar/simplebar.min.css') }}">
  <link rel="stylesheet" href="{{ asset('assets/theme/plugins/sweetalert2/sweetalert2.min.css') }}">
  <link rel="stylesheet" href="{{ asset('assets/theme/plugins/select2/css/select2.min.css') }}">
  @stack('styles')
  <link rel="stylesheet" href="{{ asset('assets/theme/css/style.css') }}?v={{ filemtime(public_path('assets/theme/css/style.css')) }}">
  <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap-icons/font/bootstrap-icons.min.css') }}">
  <link rel="stylesheet" href="{{ asset('assets/css/workos.css') }}?v={{ filemtime(public_path('assets/css/workos.css')) }}">
</head>
<body class="{{ session()->has('impersonation_original_id') ? 'is-impersonating' : '' }}">
<div class="main-wrapper">
  @if(session()->has('impersonation_original_id'))
    <div class="impersonation-banner" role="alert" aria-live="polite">
      <div class="impersonation-banner__content">
        <i class="ti ti-user-exclamation impersonation-banner__icon" aria-hidden="true"></i>
        <div class="impersonation-banner__text">
          <strong>Impersonation active</strong>
          <span>You are logged in as {{ $authUser?->name ?? 'this user' }}</span>
        </div>
      </div>
      <form method="POST" action="{{ route('impersonate.leave') }}" class="impersonation-banner__action">
        @csrf
        <button type="submit" class="btn btn-sm">
          <i class="ti ti-logout" aria-hidden="true"></i>
          <span>Exit impersonation</span>
        </button>
      </form>
    </div>
  @endif
  @include('partials.sidebar')
  @include('partials.topbar')
  <div class="page-wrapper">
    <div class="content">
      @yield('content')
    </div>
    <footer class="footer">
      <div class="footer-links">
        <span>© {{ date('Y') }} WorkOS — Workforce &amp; Project Management</span>
      </div>
    </footer>
  </div>
</div>

@include('partials.modals')
@include('partials.voice-calls')

<script src="{{ asset('assets/theme/js/jquery-3.7.1.min.js') }}"></script>
<script src="{{ asset('assets/vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('assets/theme/plugins/simplebar/simplebar.min.js') }}"></script>
<script src="{{ asset('assets/theme/js/script.js') }}"></script>
<script src="{{ asset('assets/theme/plugins/select2/js/select2.min.js') }}"></script>
<script src="{{ asset('assets/theme/plugins/sweetalert2/sweetalert2.min.js') }}"></script>
@php
  $woFlash = [
    'success' => session('success'),
    'error' => session('error') ?: ((isset($errors) && $errors->any()) ? $errors->first() : null),
    'warning' => session('warning'),
    'info' => session('info'),
  ];
@endphp
<script>window.WORKOS_FLASH = {!! json_encode($woFlash) !!};</script>
<script src="{{ asset('assets/vendor/chartjs/chart.umd.min.js') }}"></script>
<script src="{{ asset('assets/js/workos.js') }}?v={{ filemtime(public_path('assets/js/workos.js')) }}"></script>
@vite('resources/js/app.js')
@stack('scripts')
@include('partials.preloader')
</body>
</html>
