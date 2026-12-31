<div class="modal fade wo-voice-call-modal" id="voiceCallModal" tabindex="-1" aria-labelledby="voiceCallTitle" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="wo-call-screen-header">
        <div class="d-flex align-items-center gap-3 min-w-0">
          <span class="wo-call-screen-header-icon" id="voiceCallHeaderIcon"><i class="ti ti-phone-call" aria-hidden="true"></i></span>
          <div class="min-w-0">
            <div class="d-flex align-items-center gap-2 flex-wrap">
              <h5 class="modal-title fw-semibold mb-0 text-truncate" id="voiceCallTitle">Voice call</h5>
              <span class="wo-call-live-indicator"><span></span><span id="voiceCallStatus" aria-live="polite">Connecting…</span></span>
            </div>
            <div class="small text-muted text-truncate" id="voiceCallConversationName">Conversation</div>
            <div class="small text-muted text-truncate wo-call-header-participants" id="voiceCallHeaderParticipants" aria-live="polite">Waiting for participants</div>
          </div>
        </div>
        <div class="d-flex align-items-center gap-2">
          <button type="button" class="btn btn-icon btn-light" id="voiceCallMinimize" title="Minimize call" aria-label="Minimize call"><i class="ti ti-minus"></i></button>
          <button type="button" class="btn btn-icon btn-light d-none" id="voiceCallEnableAudio" title="Enable call audio" aria-label="Enable call audio"><i class="ti ti-volume-2"></i></button>
        </div>
      </div>

      <div class="modal-body wo-call-screen-body">
        <section class="wo-call-audio-stage" id="voiceAudioStage" aria-label="Voice call">
          <div class="wo-call-audio-avatar-wrap">
            <span class="wo-call-audio-ring wo-call-audio-ring--outer"></span>
            <span class="wo-call-audio-ring wo-call-audio-ring--inner"></span>
            <div class="wo-call-audio-avatar" id="voiceCallMainAvatar"><i class="ti ti-user" aria-hidden="true"></i></div>
          </div>
          <h3 class="wo-call-main-name" id="voiceCallSpeakerName">Waiting for participant</h3>
          <p class="wo-call-participants mb-0" id="voiceCallParticipants" aria-live="polite"></p>
          <div class="wo-call-clock" id="voiceCallClock">00:00</div>
        </section>

        <section class="wo-call-video-stage d-none" id="voiceVideoStage" aria-label="Video call">
          <div class="wo-call-video-grid" id="voiceVideoGrid">
            <div class="wo-call-video-placeholder" id="voiceVideoWaiting">
              <span class="wo-call-audio-avatar"><i class="ti ti-user" aria-hidden="true"></i></span>
              <span>Waiting for video…</span>
            </div>
          </div>
          <div class="wo-call-local-video" id="voiceLocalVideoTile">
            <div class="wo-call-video-placeholder wo-call-video-placeholder--local" id="voiceLocalVideoPlaceholder"><i class="ti ti-user" aria-hidden="true"></i></div>
            <span class="wo-call-video-name">You</span>
          </div>
          <div class="wo-call-video-overlay">
            <div>
              <div class="fw-semibold" id="voiceVideoSpeakerName">Conversation</div>
              <div class="small" id="voiceVideoParticipants"></div>
            </div>
            <span class="wo-call-clock wo-call-clock--video" id="voiceVideoClock">00:00</span>
          </div>
        </section>
      </div>

      <div class="wo-call-screen-footer">
        <div class="wo-call-controls" aria-label="Call controls">
          <button type="button" class="btn wo-call-control" id="voiceCallMute" aria-label="Mute microphone" title="Mute microphone" disabled><i class="ti ti-microphone"></i><span>Mute</span></button>
          <button type="button" class="btn wo-call-control" id="voiceCallCamera" aria-label="Turn camera on" title="Turn camera on" disabled><i class="ti ti-video-off"></i><span>Camera</span></button>
          <button type="button" class="btn wo-call-control" id="voiceCallShareScreen" aria-label="Share screen" title="Share screen" disabled><i class="ti ti-screen-share"></i><span>Share screen</span></button>
          <button type="button" class="btn wo-call-control wo-call-control--hangup" id="voiceCallHangup" aria-label="End call" title="End call"><i class="ti ti-phone-off"></i><span>End call</span></button>
        </div>
        <div class="wo-call-secure-note"><i class="ti ti-lock-check me-1" aria-hidden="true"></i>Private call</div>
      </div>
    </div>
  </div>
</div>

<aside class="wo-call-mini d-none" id="voiceCallMini" aria-label="Ongoing call">
  <span class="wo-call-mini-icon" id="voiceCallMiniIcon"><i class="ti ti-phone-call" aria-hidden="true"></i></span>
  <button type="button" class="wo-call-mini-main" id="voiceCallRestore" aria-label="Return to call">
    <span class="wo-call-mini-title" id="voiceCallMiniTitle">Voice call</span>
    <span class="wo-call-mini-status"><span class="wo-call-mini-dot"></span><span id="voiceCallMiniStatus">Connecting…</span></span>
  </button>
  <span class="wo-call-mini-clock" id="voiceCallMiniClock">00:00</span>
  <button type="button" class="wo-call-mini-action" id="voiceCallMiniRestore" title="Open call" aria-label="Open call"><i class="ti ti-arrows-maximize"></i></button>
  <button type="button" class="wo-call-mini-action wo-call-mini-end" id="voiceCallMiniHangup" title="End call" aria-label="End call"><i class="ti ti-phone-off"></i></button>
</aside>

<div class="modal fade wo-incoming-call-modal" id="incomingVoiceCallModal" tabindex="-1" aria-labelledby="incomingVoiceCallTitle" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-body text-center p-4 p-md-5">
        <div class="wo-incoming-call-avatar mx-auto mb-3"><i class="ti ti-phone-incoming" id="incomingVoiceCallIcon" aria-hidden="true"></i></div>
        <div class="small text-muted mb-1" id="incomingVoiceCallType">Incoming voice call</div>
        <h5 class="fw-semibold mb-1" id="incomingVoiceCallTitle">A teammate is calling</h5>
        <div class="text-muted small mb-4" id="incomingVoiceCallConversation">Conversation</div>
        <div class="d-flex justify-content-center gap-3">
          <button type="button" class="btn btn-light" id="declineVoiceCall"><i class="ti ti-phone-off me-1"></i>Decline</button>
          <button type="button" class="btn btn-success" id="acceptVoiceCall"><i class="ti ti-phone me-1"></i>Accept</button>
        </div>
      </div>
    </div>
  </div>
</div>
