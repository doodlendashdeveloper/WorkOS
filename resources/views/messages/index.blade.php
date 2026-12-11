@extends('layouts.app')

@section('content')
<div class="wo-page-header">
  <div>
    <h1 class="wo-page-title">Internal Messaging</h1>
    <p class="wo-page-subtitle">Direct messages, group chats, department channels, and project rooms.</p>
  </div>
</div>

<div class="wo-split-shell">
  <!-- Channel List -->
  <div class="wo-split-aside p-2">
    <div class="px-2 py-1 text-muted fw-semibold" style="font-size: 11px; text-transform: uppercase;">Channels &amp; Groups</div>
    @foreach(array_filter($channels, fn ($c) => ($c['type'] ?? null) !== 'Direct') as $ch)
      <a href="{{ url('/messages') }}?channel={{ $ch['id'] }}" class="d-flex align-items-center justify-content-between px-2.5 py-2 rounded mb-1 text-reset {{ ($activeChannel['id'] ?? null) === $ch['id'] ? 'fw-semibold' : '' }}" style="{{ ($activeChannel['id'] ?? null) === $ch['id'] ? 'background: var(--wo-primary-soft); color: var(--wo-primary) !important;' : '' }}">
        <span class="small text-truncate"><i class="bi bi-hash me-1"></i>{{ $ch['name'] }}</span>
        @if(($ch['unread'] ?? 0) > 0)<span class="wo-badge wo-badge-primary">{{ $ch['unread'] }}</span>@endif
      </a>
    @endforeach

    <div class="px-2 pt-3 pb-1 text-muted fw-semibold" style="font-size: 11px; text-transform: uppercase;">Direct Messages</div>
    @foreach(array_filter($channels, fn ($c) => ($c['type'] ?? null) === 'Direct') as $ch)
      @php($emp = getEmployeeById($ch['employeeId'] ?? null))
      <a href="{{ url('/messages') }}?channel={{ $ch['id'] }}" class="d-flex align-items-center justify-content-between px-2.5 py-2 rounded mb-1 text-reset {{ ($activeChannel['id'] ?? null) === $ch['id'] ? 'fw-semibold' : '' }}" style="{{ ($activeChannel['id'] ?? null) === $ch['id'] ? 'background: var(--wo-primary-soft); color: var(--wo-primary) !important;' : '' }}">
        <span class="d-flex align-items-center gap-2 small text-truncate">
          @if($emp)<span class="wo-avatar wo-avatar-sm" style="background-color: {{ $emp['color'] }}">{{ $emp['initials'] }}</span>@endif
          {{ $ch['name'] }}
        </span>
        @if(($ch['unread'] ?? 0) > 0)<span class="wo-badge wo-badge-primary">{{ $ch['unread'] }}</span>@endif
      </a>
    @endforeach
  </div>

  <!-- Conversation Pane -->
  <div class="wo-split-main">
    <div class="px-4 py-3 border-bottom d-flex justify-content-between align-items-center" style="border-color: var(--wo-border) !important;">
      <div>
        <div class="fw-semibold">{{ ($activeChannel['type'] ?? null) === 'Direct' ? $activeChannel['name'] : '#'.($activeChannel['name'] ?? '') }}</div>
        <div class="text-muted" style="font-size: 12px;">{{ $activeChannel['type'] ?? '' }} · {{ $activeChannel['description'] ?? '' }}</div>
      </div>
      <span class="wo-badge wo-badge-success">Live</span>
    </div>

    <div class="flex-grow-1 p-4 overflow-y-auto" style="max-height: 440px;">
      @if(count($messages) === 0)
        <div class="text-center text-muted py-5 small">No messages in this conversation yet. Start the discussion below.</div>
      @else
        @foreach($messages as $m)
          @php($sender = getEmployeeById($m['senderId'] ?? null))
          <div class="d-flex gap-3 mb-4">
            <span class="wo-avatar" style="background-color: {{ $sender ? $sender['color'] : '#6366F1' }}">{{ $sender ? $sender['initials'] : 'U' }}</span>
            <div class="flex-grow-1">
              <div class="d-flex align-items-center gap-2 mb-1">
                <span class="fw-semibold small">{{ $sender ? $sender['name'] : 'User' }}</span>
                <span class="text-muted" style="font-size: 11px;">{{ $m['timestamp'] }}</span>
                <span class="text-muted" style="font-size: 11px;" title="Read by {{ count($m['readBy'] ?? []) }} members"><i class="bi bi-check2-all text-primary"></i></span>
              </div>
              <div class="small mb-2">{{ $m['text'] }}</div>

              @if(count($m['attachments'] ?? []) > 0)
                <div class="mb-2">
                  @foreach($m['attachments'] as $att)
                    <span class="wo-badge wo-badge-neutral"><i class="bi bi-paperclip"></i>{{ $att['name'] }} ({{ $att['size'] }})</span>
                  @endforeach
                </div>
              @endif

              <!-- Reactions & Reply count -->
              <div class="d-flex flex-wrap align-items-center gap-2">
                @foreach($m['reactions'] ?? [] as $r)
                  <button type="button" class="btn btn-wo-outline btn-sm py-0 px-2" style="font-size: 11px;" onclick="reactMsg('{{ $m['id'] }}', @js($r['emoji'] ?? ''))">{{ $r['emoji'] }} {{ $r['count'] }}</button>
                @endforeach
                <button type="button" class="btn btn-link btn-sm p-0 text-muted text-decoration-none" style="font-size: 11px;" onclick="reactMsg('{{ $m['id'] }}', '👍')"><i class="bi bi-emoji-smile"></i> React</button>
                <button type="button" class="btn btn-link btn-sm p-0 text-muted text-decoration-none" style="font-size: 11px;" data-bs-toggle="collapse" data-bs-target="#thread-{{ $m['id'] }}">
                  <i class="bi bi-reply"></i> {{ count($m['replies'] ?? []) }} replies
                </button>
              </div>

              <!-- Thread -->
              <div class="collapse mt-2 {{ count($m['replies'] ?? []) ? 'show' : '' }}" id="thread-{{ $m['id'] }}">
                <div class="ps-3 border-start" style="border-color: var(--wo-border) !important;">
                  @foreach($m['replies'] ?? [] as $rep)
                    @php($rSender = getEmployeeById($rep['senderId'] ?? null))
                    <div class="mb-1.5" style="font-size: 12px;">
                      <span class="fw-semibold">{{ $rSender ? $rSender['name'] : 'User' }}:</span>
                      <span>{{ $rep['text'] }}</span>
                      <span class="text-muted ms-1" style="font-size: 10px;">{{ $rep['timestamp'] }}</span>
                    </div>
                  @endforeach
                  <form action="{{ url('/api/messages/'.$m['id'].'/reply') }}" method="POST" class="d-flex gap-2 mt-2">
                    @csrf
                    <input type="text" name="text" class="form-control form-control-sm" placeholder="Reply in thread..." required>
                    <button type="submit" class="btn btn-wo-outline btn-sm">Reply</button>
                  </form>
                </div>
              </div>
            </div>
          </div>
        @endforeach
      @endif
    </div>

    <form action="{{ url('/api/messages') }}" method="POST" class="p-3 border-top d-flex gap-2" style="border-color: var(--wo-border) !important;">
      @csrf
      <input type="hidden" name="channelId" value="{{ $activeChannel['id'] ?? '' }}">
      <input type="text" name="text" class="form-control" placeholder="Message {{ ($activeChannel['type'] ?? null) === 'Direct' ? $activeChannel['name'] : '#'.($activeChannel['name'] ?? '') }}..." required>
      <button type="submit" class="btn btn-primary"><i class="bi bi-send me-1"></i>Send</button>
    </form>
  </div>
</div>
@endsection

@push('scripts')
<script>
async function reactMsg(id, emoji) {
  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
  await fetch(`/api/messages/${id}/react`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
    body: JSON.stringify({ emoji })
  });
  window.location.reload();
}
</script>
@endpush
