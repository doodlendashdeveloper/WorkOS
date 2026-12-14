<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>404 — Page not found | WorkOS</title>
  <link rel="icon" type="image/png" href="{{ asset('assets/theme/img/favicon.png') }}">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Golos+Text:wght@400..900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap/css/bootstrap.min.css') }}">
  <link rel="stylesheet" href="{{ asset('assets/css/workos.css') }}">
</head>
<body>
<div class="d-flex flex-column align-items-center justify-content-center text-center p-4" style="min-height:100vh;background:var(--wo-bg);">
  <img src="{{ asset('assets/theme/img/authentication/error-404.png') }}" alt="404" style="max-width:280px;margin-bottom:1.5rem;">
  <h1 class="h3 fw-bold mb-2" style="color:var(--wo-text);">Page not found</h1>
  <p class="text-muted mb-4" style="max-width:380px;">The workspace resource you requested does not exist or has been moved.</p>
  <a href="{{ url('/') }}" class="btn btn-primary px-4">Return to Dashboard</a>
</div>
</body>
</html>
