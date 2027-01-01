@php
  $callMode = ($m['callType'] ?? 'audio') === 'video' ? 'video' : 'voice';
  $callDirection = ($m['direction'] ?? 'incoming') === 'outgoing' ? 'Outgoing' : 'Incoming';
  $callTitle = !empty($m['missed']) ? 'Missed '.$callMode.' call' : ucfirst($callMode).' call';
  $callPeople = implode(', ', $m['participants'] ?? []);
@endphp
<div class="wo-chat-call-log {{ !empty($m['missed']) ? 'is-missed' : '' }}" id="chat-{{ $m['id'] }}" data-sort-at="{{ $m['sortAt'] ?? 0 }}" data-date-key="{{ $m['dateKey'] ?? '' }}" role="group" aria-label="{{ $callTitle }}">
  <span class="wo-chat-call-log-icon"><i class="ti {{ ($m['callType'] ?? 'audio') === 'video' ? 'ti-video' : (!empty($m['missed']) ? 'ti-phone-x' : (($m['direction'] ?? 'incoming') === 'outgoing' ? 'ti-phone-outgoing' : 'ti-phone-incoming')) }}" aria-hidden="true"></i></span>
  <span class="wo-chat-call-log-copy">
    <strong>{{ $callTitle }}</strong>
    <small>{{ $callDirection }}{{ !empty($m['missed']) ? ' · No answer' : ' · '.$m['duration'] }}{{ $callPeople !== '' ? ' · '.$callPeople : '' }}</small>
  </span>
  <time datetime="{{ $m['datetime'] }}">{{ $m['timestamp'] }}</time>
</div>
