@extends('layouts.app')

@section('content')
@php
  $filters = [
    'all' => 'All calls',
    'incoming' => 'Incoming',
    'outgoing' => 'Outgoing',
    'missed' => 'Missed',
    'video' => 'Video calls',
  ];
@endphp

<div class="d-flex align-items-center justify-content-between gap-2 mb-4 flex-wrap">
  <div>
    <h4 class="mb-1">Call History <span class="badge badge-soft-primary ms-2">{{ $calls->total() }}</span></h4>
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb mb-0 p-0">
        <li class="breadcrumb-item"><a href="{{ url('/') }}">Home</a></li>
        <li class="breadcrumb-item active" aria-current="page">Call History</li>
      </ol>
    </nav>
  </div>
  <a href="{{ route('calls.history', ['filter' => $filter, 'search' => $search]) }}" class="btn btn-icon btn-outline-light shadow" title="Refresh" aria-label="Refresh call history"><i class="ti ti-refresh"></i></a>
</div>

<div class="card">
  <div class="card-header d-flex justify-content-between align-items-center gap-3 flex-wrap">
    <div>
      <h5 class="mb-1">Recent calls</h5>
      <p class="text-muted mb-0">Review your incoming, outgoing, missed, and video calls.</p>
    </div>
    <form method="GET" action="{{ route('calls.history') }}" class="d-flex gap-2 flex-wrap">
      <select class="form-select" name="filter" aria-label="Filter calls" onchange="this.form.submit()">
        @foreach($filters as $key => $label)
          <option value="{{ $key }}" @selected($filter === $key)>{{ $label }}</option>
        @endforeach
      </select>
      <div class="input-group wo-call-history-search">
        <span class="input-group-text"><i class="ti ti-search"></i></span>
        <input class="form-control" type="search" name="search" value="{{ $search }}" placeholder="Search people or conversations" aria-label="Search call history">
      </div>
      <button class="btn btn-primary" type="submit">Search</button>
    </form>
  </div>

  <div class="table-responsive custom-table table-nowrap">
    <table class="table mb-0 align-middle">
      <thead>
        <tr>
          <th>Person / conversation</th>
          <th>Call type</th>
          <th>Direction</th>
          <th>Duration</th>
          <th>Date &amp; time</th>
          <th class="text-end">Result</th>
        </tr>
      </thead>
      <tbody>
        @forelse($calls as $call)
          @php
            $isOutgoing = $call->caller_employee_id === $employeeId;
            $otherParticipants = $call->participants->where('employee_id', '!=', $employeeId)->values();
            $others = $otherParticipants->pluck('employee.name')->filter()->values();
            $firstOther = $otherParticipants->first();
            $displayName = $others->first() ?: ($call->conversation?->name ?: 'Conversation');
            $durationSeconds = $call->connected_at && $call->ended_at ? max(0, (int) $call->connected_at->diffInSeconds($call->ended_at)) : 0;
            $duration = sprintf('%02d:%02d', intdiv($durationSeconds, 60), $durationSeconds % 60);
            $isMissed = ! $call->connected_at && in_array($call->end_reason, ['caller_left', 'declined', 'no_answer'], true);
          @endphp
          <tr>
            <td>
              <div class="d-flex align-items-center">
                @if($firstOther?->employee?->profile_image)
                  <img class="wo-call-history-avatar me-3" src="{{ asset('storage/'.$firstOther->employee->profile_image) }}" alt="{{ $displayName }}">
                @else
                  <span class="wo-call-history-avatar me-3">{{ strtoupper(mb_substr($displayName, 0, 1)) }}</span>
                @endif
                <div class="min-w-0">
                  <div class="fw-semibold text-dark text-truncate">{{ $displayName }}{{ $others->count() > 1 ? ' +'.($others->count() - 1) : '' }}</div>
                  <div class="small text-muted text-truncate">{{ $call->conversation?->name ?: 'Direct conversation' }}</div>
                </div>
              </div>
            </td>
            <td>{{ $call->call_type === 'video' ? 'Video call' : 'Voice call' }}</td>
            <td>
              <span class="d-inline-flex align-items-center gap-1 {{ $isMissed ? 'text-danger' : 'text-muted' }}">
                <i class="ti {{ $isOutgoing ? 'ti-phone-outgoing' : ($isMissed ? 'ti-phone-x' : 'ti-phone-incoming') }}"></i>
                {{ $isOutgoing ? 'Outgoing' : ($isMissed ? 'Missed' : 'Incoming') }}
              </span>
            </td>
            <td class="font-monospace">{{ $duration }}</td>
            <td>{{ $call->ended_at?->format('j M Y, g:i A') ?? '—' }}</td>
            <td class="text-end"><span class="badge {{ $isMissed ? 'bg-soft-danger text-danger' : 'bg-soft-success text-success' }}">{{ $isMissed ? 'Missed' : 'Completed' }}</span></td>
          </tr>
        @empty
          <tr>
            <td colspan="6" class="text-center py-5">
              <span class="wo-call-history-empty-icon"><i class="ti ti-phone-off"></i></span>
              <h6 class="mt-3 mb-1">No calls found</h6>
              <p class="text-muted mb-0">Your completed calls will appear here.</p>
            </td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>

  @if($calls->hasPages())
    <div class="card-footer bg-transparent border-top">{{ $calls->links() }}</div>
  @endif
</div>
@endsection
