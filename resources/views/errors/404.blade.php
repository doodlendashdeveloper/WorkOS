@extends('layouts.app')

@section('content')
<div class="wo-card p-5 text-center my-4">
  <i class="bi bi-compass fs-1 text-muted d-block mb-3"></i>
  <h1 class="h4 fw-semibold mb-2">Page not found</h1>
  <p class="text-muted mb-4">The workspace resource you requested does not exist or has been moved.</p>
  <a href="{{ url('/') }}" class="btn btn-primary">Return to Dashboard</a>
</div>
@endsection
