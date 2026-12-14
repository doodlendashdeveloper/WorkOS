<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>{{ $title ?? 'Dashboard' }} — WorkOS</title>
  <meta name="description" content="WorkOS — Enterprise Company Workforce & Project Management Platform">
  <meta property="og:title" content="WorkOS — Workforce & Project Management">
  <meta property="og:description" content="Unified enterprise workforce, projects, tasks, KPIs, and collaboration platform.">
  <link rel="icon" type="image/png" href="{{ asset('assets/theme/img/favicon.png') }}">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Golos+Text:wght@400..900&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap/css/bootstrap.min.css') }}">
  <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap-icons/font/bootstrap-icons.min.css') }}">
  <link rel="stylesheet" href="{{ asset('assets/css/workos.css') }}">
</head>
<body>
<div class="wo-sidebar-backdrop" onclick="closeMobileSidebar()"></div>
<div class="wo-shell">
  @include('partials.sidebar')
  <div class="wo-main-wrap">
    @include('partials.topbar')
    <main class="wo-content">
      @yield('content')
    </main>
  </div>
</div>

@include('partials.modals')

<script src="{{ asset('assets/vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('assets/vendor/chartjs/chart.umd.min.js') }}"></script>
<script src="{{ asset('assets/js/workos.js') }}"></script>
@stack('scripts')
</body>
</html>
