@extends('layouts.app')

@section('content')
<div class="wo-page-header">
  <div>
    <h1 class="wo-page-title">Performance Reviews</h1>
    <p class="wo-page-subtitle">Quarterly calibration scores, manager evaluations, and review cycle tracking.</p>
  </div>
  <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newReviewModal">
    <i class="bi bi-plus-lg me-1"></i>Submit Review
  </button>
</div>

<div class="wo-card">
  <div class="wo-table-wrap">
    <table class="wo-table wo-sticky-table">
      <thead><tr><th>Employee</th><th>Reviewer</th><th>Cycle</th><th>Score</th><th>Rating</th><th>Status</th><th>Summary</th></tr></thead>
      <tbody>
        @foreach($reviews as $r)
          @php($emp = getEmployeeById($r['employeeId'] ?? null))
          @php($rev = getEmployeeById($r['reviewerId'] ?? null))
          <tr>
            <td class="fw-semibold">{{ $emp ? $emp['name'] : '-' }}</td>
            <td>{{ $rev ? $rev['name'] : '-' }}</td>
            <td>{{ $r['cycle'] }}</td>
            <td><span class="fw-bold">{{ $r['score'] }}</span> / 5.0</td>
            <td>{{ $r['rating'] }}</td>
            <td><span class="wo-badge {{ statusBadgeClass($r['status'] ?? null) }}">{{ $r['status'] }}</span></td>
            <td class="text-muted" style="max-width: 280px;">{{ $r['summary'] }}</td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</div>

<div class="modal fade" id="newReviewModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <form class="modal-content" action="{{ url('/reviews') }}" method="POST">
      @csrf
      <div class="modal-header"><h5 class="modal-title fw-semibold fs-6">Submit Performance Review</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <div class="mb-3"><label class="form-label">Employee</label><select name="employeeId" class="form-select">@foreach($allEmployees as $e)<option value="{{ $e['id'] }}">{{ $e['name'] }}</option>@endforeach</select></div>
        <div class="row g-3 mb-3">
          <div class="col-6"><label class="form-label">Score (1.0 - 5.0)</label><input type="number" step="0.1" min="1" max="5" name="score" class="form-control" value="4.5"></div>
          <div class="col-6"><label class="form-label">Rating</label><select name="rating" class="form-select"><option>Exceeds Expectations</option><option selected>Meets Expectations</option><option>Needs Improvement</option></select></div>
        </div>
        <div><label class="form-label">Review Summary</label><textarea name="summary" class="form-control" rows="3" required></textarea></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-wo-outline" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary">Save Review</button>
      </div>
    </form>
  </div>
</div>
@endsection
