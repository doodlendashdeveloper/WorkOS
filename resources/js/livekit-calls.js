const callButton = document.getElementById('voiceCallButton');
const videoCallButton = document.getElementById('videoCallButton');
const callModalElement = document.getElementById('voiceCallModal');
const callMini = document.getElementById('voiceCallMini');
const callMiniTitle = document.getElementById('voiceCallMiniTitle');
const callMiniStatus = document.getElementById('voiceCallMiniStatus');
const callMiniClock = document.getElementById('voiceCallMiniClock');
const incomingModalElement = document.getElementById('incomingVoiceCallModal');
const callStatus = document.getElementById('voiceCallStatus');
const callParticipants = document.getElementById('voiceCallParticipants');
const callClock = document.getElementById('voiceCallClock');
const callMuteButton = document.getElementById('voiceCallMute');
const callCameraButton = document.getElementById('voiceCallCamera');
const callShareScreenButton = document.getElementById('voiceCallShareScreen');
const callHangupButton = document.getElementById('voiceCallHangup');
const callMinimizeButton = document.getElementById('voiceCallMinimize');
const callAudioStage = document.getElementById('voiceAudioStage');
const callVideoStage = document.getElementById('voiceVideoStage');
const callVideoGrid = document.getElementById('voiceVideoGrid');
const callMainAvatar = document.getElementById('voiceCallMainAvatar');
const callSpeakerName = document.getElementById('voiceCallSpeakerName');
const callVideoSpeakerName = document.getElementById('voiceVideoSpeakerName');
const callVideoParticipants = document.getElementById('voiceVideoParticipants');
const callHeaderIcon = document.getElementById('voiceCallHeaderIcon');
const callMiniIcon = document.getElementById('voiceCallMiniIcon');
const callHeaderParticipants = document.getElementById('voiceCallHeaderParticipants');
const callLiveIndicator = document.querySelector('.wo-call-live-indicator');
const incomingTitle = document.getElementById('incomingVoiceCallTitle');
const incomingConversation = document.getElementById('incomingVoiceCallConversation');
const incomingTypeLabel = document.getElementById('incomingVoiceCallType');
const incomingTypeIcon = document.getElementById('incomingVoiceCallIcon');

const callModal = callModalElement && window.bootstrap?.Modal
    ? window.bootstrap.Modal.getOrCreateInstance(callModalElement)
    : null;
const incomingModal = incomingModalElement && window.bootstrap?.Modal
    ? window.bootstrap.Modal.getOrCreateInstance(incomingModalElement)
    : null;
const appUrl = document.querySelector('meta[name="app-url"]')?.content?.replace(/\/$/, '') || '';
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

let pendingInvite = null;
let activeCallId = null;
let activeCallIsCaller = false;
let liveKitRoom = null;
let localMicrophone = null;
let localCamera = null;
let localVideoElement = null;
let localScreenShareTrack = null;
let screenShareActive = false;
let microphoneMuted = false;
let cameraEnabled = false;
let activeCallType = 'audio';
let activeConversationName = '';
let callStateTimer = null;
let inviteTimer = null;
let callClockTimer = null;
let callJoinedAt = null;
let endingCall = false;
let acceptingCall = false;
let startingCall = false;
let callAudioContext = null;
let callSoundTimer = null;
let callSoundType = null;
let callHasConnected = false;

function unlockCallAudio() {
    const AudioContextClass = window.AudioContext || window.webkitAudioContext;
    if (!AudioContextClass) return;
    try {
        callAudioContext ||= new AudioContextClass();
        if (callAudioContext.state === 'suspended') callAudioContext.resume().catch(() => {});
    } catch { /* Call audio cues remain optional on unsupported browsers. */ }
}

document.addEventListener('pointerdown', unlockCallAudio, { once: true });
document.addEventListener('keydown', unlockCallAudio, { once: true });

function playCallTone(frequencies, duration = 0.42) {
    const AudioContextClass = window.AudioContext || window.webkitAudioContext;
    if (!AudioContextClass) return;
    try {
        callAudioContext ||= new AudioContextClass();
        if (callAudioContext.state === 'suspended') callAudioContext.resume().catch(() => {});
        const now = callAudioContext.currentTime;
        const gain = callAudioContext.createGain();
        gain.gain.setValueAtTime(0.0001, now);
        gain.gain.exponentialRampToValueAtTime(0.075, now + 0.035);
        gain.gain.setValueAtTime(0.075, now + Math.max(0.05, duration - 0.08));
        gain.gain.exponentialRampToValueAtTime(0.0001, now + duration);
        gain.connect(callAudioContext.destination);
        frequencies.forEach((frequency) => {
            const oscillator = callAudioContext.createOscillator();
            oscillator.type = 'sine';
            oscillator.frequency.value = frequency;
            oscillator.connect(gain);
            oscillator.start(now);
            oscillator.stop(now + duration);
        });
        window.setTimeout(() => gain.disconnect(), Math.ceil(duration * 1000) + 100);
    } catch { /* Sound is optional when the browser blocks audio playback. */ }
}

function stopCallSound() {
    window.clearInterval(callSoundTimer);
    callSoundTimer = null;
    callSoundType = null;
}

function startCallSound(type) {
    stopCallSound();
    callSoundType = type;
    const ring = () => {
        if (type === 'incoming') {
            playCallTone([660, 880], 0.22);
            window.setTimeout(() => {
                if (callSoundType === type) playCallTone([660, 880], 0.22);
            }, 330);
        } else {
            playCallTone([440, 480], 1.05);
        }
    };
    ring();
    callSoundTimer = window.setInterval(ring, type === 'incoming' ? 2200 : 3400);
}

function playConnectedTone() {
    playCallTone([660], 0.16);
    window.setTimeout(() => playCallTone([880], 0.2), 190);
}

async function callRequest(path, options = {}) {
    const response = await fetch(`${appUrl}${path}`, {
        credentials: 'same-origin',
        ...options,
        headers: {
            Accept: 'application/json',
            'X-CSRF-TOKEN': csrfToken,
            ...(options.body ? { 'Content-Type': 'application/json' } : {}),
            ...(options.headers || {}),
        },
    });
    const data = await response.json().catch(() => ({}));
    if (!response.ok) throw new Error(data.message || `Voice call request failed (${response.status}).`);
    return data;
}

async function requestCallMedia(callType = 'audio') {
    if (!navigator.mediaDevices?.getUserMedia) {
        throw new Error('This browser cannot access a microphone. Open WorkOS over HTTPS and try again.');
    }

    const stream = await navigator.mediaDevices.getUserMedia({
        audio: { echoCancellation: true, noiseSuppression: true, autoGainControl: true },
        video: callType === 'video' ? { width: { ideal: 1280 }, height: { ideal: 720 }, facingMode: 'user' } : false,
    });
    const microphoneTrack = stream.getAudioTracks()[0];
    const cameraTrack = stream.getVideoTracks()[0] || null;
    if (!microphoneTrack || (callType === 'video' && !cameraTrack)) {
        stream.getTracks().forEach((mediaTrack) => mediaTrack.stop());
        throw new Error(callType === 'video' ? 'A microphone and camera are required for a video call.' : 'No microphone was found. Connect a microphone and try again.');
    }

    return { microphoneTrack, cameraTrack };
}

function showCallStatus(message) {
    if (callStatus) callStatus.textContent = message;
    if (callMiniStatus) callMiniStatus.textContent = message;
}

function formatCallDuration(totalSeconds) {
    const minutes = Math.floor(totalSeconds / 60).toString().padStart(2, '0');
    const seconds = (totalSeconds % 60).toString().padStart(2, '0');
    return `${minutes}:${seconds}`;
}

function startCallClock() {
    if (callJoinedAt) return;
    callJoinedAt = Date.now();
    if (callClock) callClock.textContent = '00:00';
    const videoClock = document.getElementById('voiceVideoClock');
    if (videoClock) videoClock.textContent = '00:00';
    callClockTimer = window.setInterval(() => {
        const duration = formatCallDuration(Math.floor((Date.now() - callJoinedAt) / 1000));
        if (callClock) callClock.textContent = duration;
        if (videoClock) videoClock.textContent = duration;
        if (callMiniClock) callMiniClock.textContent = duration;
    }, 1000);
}

function setCallAvatar(participant) {
    if (!callMainAvatar) return;
    callMainAvatar.replaceChildren();
    if (participant?.avatar) {
        const image = document.createElement('img');
        image.src = participant.avatar;
        image.alt = participant.name;
        callMainAvatar.append(image);
        return;
    }
    const initials = document.createElement('span');
    initials.textContent = (participant?.name || '?').split(/\s+/).slice(0, 2).map((part) => part[0] || '').join('').toUpperCase();
    callMainAvatar.append(initials);
}

function renderCallState(call) {
    if (!call || call.id !== activeCallId) return;

    const otherAccepted = call.participants.filter((participant) => !participant.self && participant.state === 'accepted');
    const others = call.participants.filter((participant) => !participant.self);
    const primaryParticipant = otherAccepted[0] || others[0];
    const modeLabel = activeCallType === 'video' ? 'Video call' : 'Voice call';
    const modeIcon = activeCallType === 'video' ? 'ti-video' : 'ti-phone-call';
    const callTitle = document.getElementById('voiceCallTitle');
    if (callTitle) callTitle.textContent = modeLabel;
    if (callHeaderIcon) callHeaderIcon.innerHTML = `<i class="ti ${modeIcon}" aria-hidden="true"></i>`;
    if (callMiniIcon) callMiniIcon.innerHTML = `<i class="ti ${modeIcon}" aria-hidden="true"></i>`;
    if (callMiniTitle) callMiniTitle.textContent = `${modeLabel}${activeConversationName ? ` · ${activeConversationName}` : ''}`;
    if (callHeaderParticipants) {
        callHeaderParticipants.textContent = others.length
            ? others.map((participant) => `${participant.name} · ${participant.state === 'accepted' ? 'in call' : participant.state}`).join(', ')
            : 'Waiting for participants';
    }
    if (callSpeakerName) callSpeakerName.textContent = primaryParticipant?.name || 'Waiting for participant';
    if (callVideoSpeakerName) callVideoSpeakerName.textContent = call.conversationName || activeConversationName || primaryParticipant?.name || 'Video call';
    if (callVideoParticipants) callVideoParticipants.textContent = others.map((participant) => `${participant.name} · ${participant.state}`).join('  •  ');
    setCallAvatar(primaryParticipant);
    updateVideoStageVisibility();
    callCameraButton?.toggleAttribute('disabled', activeCallType !== 'video');
    if (callParticipants) {
        callParticipants.textContent = others.length
            ? others.map((participant) => `${participant.name} · ${participant.state === 'accepted' ? 'in call' : participant.state}`).join('  •  ')
            : 'Waiting for another participant';
    }

    if (otherAccepted.length) {
        stopCallSound();
        if (!callHasConnected) playConnectedTone();
        callHasConnected = true;
        showCallStatus('In call');
        callLiveIndicator?.classList.add('is-connected');
        callMini?.classList.add('is-connected');
        document.querySelector('.wo-call-audio-avatar-wrap')?.classList.add('is-connected');
        startCallClock();
    } else if (call.status === 'ringing') {
        showCallStatus(activeCallIsCaller ? 'Calling…' : 'Connecting…');
    } else if (call.status === 'active') {
        showCallStatus('Waiting for another participant…');
    }
}

function videoTileId(participant, source) {
    const identity = participant.identity.replace(/[^a-zA-Z0-9_-]/g, '-');
    return `wo-call-video-${identity}-${source === 'screen_share' ? 'screen' : 'camera'}`;
}

function updateVideoStageVisibility() {
    const remoteScreenShareVisible = Boolean(callVideoGrid?.querySelector('.wo-call-video-tile.is-screen-share video'));
    const showVideo = activeCallType === 'video' || screenShareActive || remoteScreenShareVisible;
    callAudioStage?.classList.toggle('d-none', showVideo);
    callVideoStage?.classList.toggle('d-none', !showVideo);
}

function updateVideoWaitingState() {
    const hasVideo = Boolean(callVideoGrid?.querySelector('.wo-call-video-tile video'));
    document.getElementById('voiceVideoWaiting')?.classList.toggle('d-none', hasVideo);
}

function addVideoTrack(track, publication, participant, isLocal = false) {
    if (!callVideoGrid) return;
    const isScreenShare = publication.source === 'screen_share';
    const identityKey = videoTileId(participant, publication.source);
    let tile = document.getElementById(identityKey);
    if (!tile) {
        tile = document.createElement('div');
        tile.className = `wo-call-video-tile${isScreenShare ? ' is-screen-share' : ''}`;
        tile.id = identityKey;
        const label = document.createElement('span');
        label.className = 'wo-call-video-name';
        label.textContent = `${isLocal ? 'You' : participant.name || participant.identity}${isScreenShare ? ' · Screen' : ''}`;
        tile.append(label);
        callVideoGrid.append(tile);
    }
    const waiting = document.getElementById('voiceVideoWaiting');
    waiting?.classList.add('d-none');
    const video = track.attach();
    video.autoplay = true;
    video.playsInline = true;
    tile.querySelector('video')?.remove();
    tile.prepend(video);
    updateVideoStageVisibility();
}

async function stopScreenSharing(stopTrack = true) {
    const track = localScreenShareTrack;
    localScreenShareTrack = null;
    screenShareActive = false;
    if (stopTrack && liveKitRoom) {
        try {
            await liveKitRoom.localParticipant.setScreenShareEnabled(false);
        } catch { /* Local share still clears if the room has already disconnected. */ }
    }
    track?.detach().forEach((element) => element.remove());
    if (track && stopTrack) track.stop();
    document.getElementById('wo-call-video-local-screen')?.remove();
    updateVideoWaitingState();
    if (callShareScreenButton) {
        callShareScreenButton.classList.remove('is-active');
        callShareScreenButton.innerHTML = '<i class="ti ti-screen-share"></i><span>Share screen</span>';
        callShareScreenButton.setAttribute('aria-label', 'Share screen');
        callShareScreenButton.title = 'Share screen';
    }
    updateVideoStageVisibility();
}

async function toggleScreenSharing() {
    if (!liveKitRoom || !activeCallId || !callShareScreenButton) return;
    if (screenShareActive) {
        callShareScreenButton.disabled = true;
        try {
            await stopScreenSharing(true);
        } finally {
            callShareScreenButton.disabled = false;
        }
        return;
    }

    callShareScreenButton.disabled = true;
    try {
        const publication = await liveKitRoom.localParticipant.setScreenShareEnabled(true, {
            audio: false,
            selfBrowserSurface: 'exclude',
            surfaceSwitching: 'include',
        });
        const track = publication?.track;
        if (!track) return;

        localScreenShareTrack = track;
        screenShareActive = true;
        updateVideoStageVisibility();
        const tile = document.createElement('div');
        tile.className = 'wo-call-video-tile is-screen-share';
        tile.id = 'wo-call-video-local-screen';
        const label = document.createElement('span');
        label.className = 'wo-call-video-name';
        label.textContent = 'You · Screen';
        tile.append(label);
        const video = track.attach();
        video.autoplay = true;
        video.playsInline = true;
        video.muted = true;
        tile.prepend(video);
        callVideoGrid?.append(tile);
        document.getElementById('voiceVideoWaiting')?.classList.add('d-none');
        callShareScreenButton.classList.add('is-active');
        callShareScreenButton.innerHTML = '<i class="ti ti-screen-share-off"></i><span>Stop sharing</span>';
        callShareScreenButton.setAttribute('aria-label', 'Stop screen sharing');
        callShareScreenButton.title = 'Stop screen sharing';
        track.mediaStreamTrack.addEventListener('ended', () => {
            if (localScreenShareTrack === track) stopScreenSharing(true);
        }, { once: true });
    } catch (error) {
        if (error?.name !== 'NotAllowedError' && error?.name !== 'AbortError') displayCallError(error);
    } finally {
        if (activeCallId) callShareScreenButton.disabled = false;
    }
}

async function connectToCall(credentials, media) {
    const { Room, RoomEvent, Track } = await import('livekit-client');
    const room = new Room({ adaptiveStream: true, dynacast: true });
    liveKitRoom = room;
    localMicrophone = media.microphoneTrack;
    localCamera = media.cameraTrack;

    room.on(RoomEvent.TrackSubscribed, (track, publication, participant) => {
        if (track.kind === Track.Kind.Video) {
            addVideoTrack(track, publication, participant);
            return;
        }
        const audioElement = track.attach();
        audioElement.autoplay = true;
        audioElement.setAttribute('playsinline', '');
        audioElement.classList.add('wo-call-remote-audio');
        document.body.append(audioElement);
    });
    room.on(RoomEvent.TrackUnsubscribed, (track, publication, participant) => {
        track.detach().forEach((element) => element.remove());
        if (track.kind === Track.Kind.Video) {
            document.getElementById(videoTileId(participant, publication.source))?.remove();
            updateVideoWaitingState();
            updateVideoStageVisibility();
        }
    });
    room.on(RoomEvent.ParticipantDisconnected, (participant) => {
        document.getElementById(videoTileId(participant, Track.Source.Camera))?.remove();
        document.getElementById(videoTileId(participant, Track.Source.ScreenShare))?.remove();
        updateVideoWaitingState();
        updateVideoStageVisibility();
    });
    room.on(RoomEvent.AudioPlaybackStatusChanged, () => {
        document.getElementById('voiceCallEnableAudio')?.classList.toggle('d-none', room.canPlaybackAudio);
    });
    room.on(RoomEvent.Disconnected, () => {
        if (activeCallId && !endingCall) finishCall('Call disconnected.', true);
    });

    await room.connect(credentials.serverUrl, credentials.participantToken);
    await room.localParticipant.publishTrack(media.microphoneTrack, {
        name: 'workos-microphone',
        source: Track.Source.Microphone,
    });
    if (media.cameraTrack) {
        const publication = await room.localParticipant.publishTrack(media.cameraTrack, {
            name: 'workos-camera',
            source: Track.Source.Camera,
        });
        const localVideo = publication.track.attach();
        localVideo.autoplay = true;
        localVideo.playsInline = true;
        localVideo.muted = true;
        localVideo.classList.add('wo-call-local-video-feed');
        localVideoElement = localVideo;
        document.getElementById('voiceLocalVideoTile')?.prepend(localVideo);
        document.getElementById('voiceLocalVideoPlaceholder')?.classList.add('d-none');
        cameraEnabled = true;
        callCameraButton?.classList.add('is-active');
        callCameraButton?.setAttribute('aria-label', 'Turn camera off');
        callCameraButton.title = 'Turn camera off';
        callCameraButton.innerHTML = '<i class="ti ti-video"></i><span>Camera on</span>';
    }
    callMuteButton?.removeAttribute('disabled');
    callCameraButton?.toggleAttribute('disabled', activeCallType !== 'video');
    callShareScreenButton?.removeAttribute('disabled');
    document.getElementById('voiceCallEnableAudio')?.classList.toggle('d-none', room.canPlaybackAudio);
    startCallStatePolling();
}

function startCallStatePolling() {
    window.clearInterval(callStateTimer);
    callStateTimer = window.setInterval(pollCallState, 1800);
    pollCallState();
}

async function pollCallState() {
    if (!activeCallId || endingCall) return;
    try {
        const data = await callRequest(`/api/voice-calls/${encodeURIComponent(activeCallId)}`);
        const call = data.call;
        if (call.status === 'ended') {
            const endMessages = {
                declined: 'The call was declined.',
                no_answer: 'No answer.',
                timeout: 'The call expired.',
                remote_left: 'The other participants left the call.',
            };
            await finishCall(endMessages[call.endReason] || 'Call ended.', false);
            return;
        }
        renderCallState(call);
    } catch (error) {
        await finishCall(error.message || 'The call connection was lost.', true);
    }
}

async function finishCall(message = '', notifyServer = true) {
    if (endingCall) return;
    endingCall = true;
    stopCallSound();
    const callId = activeCallId;
    window.clearInterval(callStateTimer);
    window.clearInterval(callClockTimer);
    callStateTimer = null;
    callClockTimer = null;

    if (notifyServer && callId) {
        try {
            await callRequest(`/api/voice-calls/${encodeURIComponent(callId)}/leave`, { method: 'POST' });
        } catch { /* the call still closes locally if the server is unreachable */ }
    }

    if (liveKitRoom) {
        const room = liveKitRoom;
        liveKitRoom = null;
        room.disconnect();
    }
    localScreenShareTrack?.detach().forEach((element) => element.remove());
    localScreenShareTrack = null;
    screenShareActive = false;
    localMicrophone?.stop();
    localMicrophone = null;
    localCamera?.stop();
    localCamera = null;
    document.querySelectorAll('.wo-call-remote-audio').forEach((element) => element.remove());
    document.querySelectorAll('.wo-call-video-tile').forEach((element) => element.remove());
    document.getElementById('wo-call-video-local-screen')?.remove();
    document.querySelector('#voiceLocalVideoTile video')?.remove();
    localVideoElement = null;
    document.getElementById('voiceLocalVideoPlaceholder')?.classList.remove('d-none');
    document.getElementById('voiceVideoWaiting')?.classList.remove('d-none');
    activeCallId = null;
    activeCallIsCaller = false;
    pendingInvite = null;
    callJoinedAt = null;
    callHasConnected = false;
    microphoneMuted = false;
    cameraEnabled = false;
    activeCallType = 'audio';
    activeConversationName = '';
    if (callHeaderIcon) callHeaderIcon.innerHTML = '<i class="ti ti-phone-call" aria-hidden="true"></i>';
    if (callMiniIcon) callMiniIcon.innerHTML = '<i class="ti ti-phone-call" aria-hidden="true"></i>';
    callMini?.classList.add('d-none');
    callLiveIndicator?.classList.remove('is-connected');
    callMini?.classList.remove('is-connected');
    document.querySelector('.wo-call-audio-avatar-wrap')?.classList.remove('is-connected');
    if (callClock) callClock.textContent = '00:00';
    if (callMuteButton) {
        callMuteButton.classList.remove('btn-primary');
        callMuteButton.classList.add('btn-light');
        callMuteButton.innerHTML = '<i class="ti ti-microphone" aria-hidden="true"></i>';
        callMuteButton.setAttribute('aria-label', 'Mute microphone');
        callMuteButton.title = 'Mute microphone';
        callMuteButton.disabled = true;
    }
    if (callCameraButton) {
        callCameraButton.classList.remove('is-active');
        callCameraButton.innerHTML = '<i class="ti ti-video-off"></i><span>Camera</span>';
        callCameraButton.setAttribute('aria-label', 'Turn camera on');
        callCameraButton.title = 'Turn camera on';
        callCameraButton.disabled = true;
    }
    if (callShareScreenButton) {
        callShareScreenButton.classList.remove('is-active');
        callShareScreenButton.innerHTML = '<i class="ti ti-screen-share"></i><span>Share screen</span>';
        callShareScreenButton.setAttribute('aria-label', 'Share screen');
        callShareScreenButton.title = 'Share screen';
        callShareScreenButton.disabled = true;
    }

    if (message) {
        showCallStatus(message);
        window.setTimeout(() => callModal?.hide(), 1300);
    } else {
        callModal?.hide();
    }
    endingCall = false;
}

function displayCallError(error) {
    if (typeof window.woToast === 'function') window.woToast(error.message || 'Could not start the voice call.', 'error');
    else window.alert(error.message || 'Could not start the voice call.');
}

async function startCall(callType, sourceButton) {
    if (!sourceButton || activeCallId || startingCall || acceptingCall || pendingInvite || endingCall) return;
    startingCall = true;
    sourceButton.disabled = true;
    activeCallType = callType;
    showCallStatus(callType === 'video' ? 'Requesting camera and microphone…' : 'Requesting microphone…');
    callModal?.show();
    if (callHangupButton) callHangupButton.disabled = true;
    if (callMinimizeButton) callMinimizeButton.disabled = true;
    let media = null;

    try {
        media = await requestCallMedia(callType);
        showCallStatus('Calling…');
        const data = await callRequest(`/api/conversations/${encodeURIComponent(sourceButton.dataset.conversationId)}/voice-calls`, {
            method: 'POST',
            body: JSON.stringify({ call_type: callType }),
        });
        activeCallId = data.call.id;
        callHasConnected = false;
        startCallSound('outgoing');
        if (callHangupButton) callHangupButton.disabled = false;
        if (callMinimizeButton) callMinimizeButton.disabled = false;
        activeCallIsCaller = true;
        activeCallType = data.call.callType || callType;
        activeConversationName = document.querySelector('#chatMain .card-header h6')?.textContent?.trim() || 'Conversation';
        if (document.getElementById('voiceCallConversationName')) {
            document.getElementById('voiceCallConversationName').textContent = activeConversationName;
        }
        data.call.conversationName = activeConversationName;
        renderCallState(data.call);
        await connectToCall(data, media);
    } catch (error) {
        media?.microphoneTrack?.stop();
        media?.cameraTrack?.stop();
        localMicrophone?.stop();
        localCamera?.stop();
        localMicrophone = null;
        localCamera = null;
        if (!activeCallId) callModal?.hide();
        else await finishCall('', true);
        displayCallError(error);
    } finally {
        sourceButton.disabled = false;
        if (!activeCallId && callHangupButton) callHangupButton.disabled = false;
        if (!activeCallId && callMinimizeButton) callMinimizeButton.disabled = false;
        startingCall = false;
    }
}

async function pollIncomingCall() {
    if (!incomingModal || activeCallId || acceptingCall || endingCall) return;
    if (pendingInvite) {
        try {
            const current = (await callRequest(`/api/voice-calls/${encodeURIComponent(pendingInvite.id)}`)).call;
            if (current.status === 'ended') {
                pendingInvite = null;
                stopCallSound();
                incomingModal.hide();
            }
        } catch {
            pendingInvite = null;
            stopCallSound();
            incomingModal.hide();
        }
        return;
    }
    try {
        const data = await callRequest('/api/voice-calls/incoming');
        if (!data.call) return;
        pendingInvite = data.call;
        startCallSound('incoming');
        if (incomingTitle) incomingTitle.textContent = `${data.call.callerName} is calling`;
        if (incomingConversation) incomingConversation.textContent = data.call.conversationName;
        if (incomingTypeLabel) incomingTypeLabel.textContent = `Incoming ${data.call.callType === 'video' ? 'video' : 'voice'} call`;
        if (incomingTypeIcon) incomingTypeIcon.className = data.call.callType === 'video' ? 'ti ti-video' : 'ti ti-phone-incoming';
        incomingModal?.show();
    } catch { /* incoming-call polling retries on the next interval */ }
}

async function acceptIncomingCall() {
    if (!pendingInvite || acceptingCall) return;
    acceptingCall = true;
    stopCallSound();
    let media = null;
    if (callHangupButton) callHangupButton.disabled = true;
    if (callMinimizeButton) callMinimizeButton.disabled = true;

    try {
        media = await requestCallMedia(pendingInvite.callType || 'audio');
        const invite = pendingInvite;
        incomingModal?.hide();
        callModal?.show();
        showCallStatus('Joining call…');
        const data = await callRequest(`/api/voice-calls/${encodeURIComponent(invite.id)}/accept`, {
            method: 'POST',
            body: JSON.stringify({}),
        });
        pendingInvite = null;
        activeCallId = data.call.id;
        callHasConnected = false;
        if (callHangupButton) callHangupButton.disabled = false;
        if (callMinimizeButton) callMinimizeButton.disabled = false;
        activeCallIsCaller = false;
        activeCallType = data.call.callType || invite.callType || 'audio';
        const conversationLabel = document.getElementById('voiceCallConversationName');
        if (conversationLabel) conversationLabel.textContent = invite.conversationName;
        activeConversationName = invite.conversationName;
        data.call.conversationName = invite.conversationName;
        renderCallState(data.call);
        await connectToCall(data, media);
    } catch (error) {
        media?.microphoneTrack?.stop();
        media?.cameraTrack?.stop();
        localMicrophone?.stop();
        localCamera?.stop();
        localMicrophone = null;
        callModal?.hide();
        if (pendingInvite) {
            incomingModal?.show();
            startCallSound('incoming');
            displayCallError(error);
        } else if (activeCallId) {
            await finishCall('', true);
        }
    } finally {
        if (!activeCallId && callHangupButton) callHangupButton.disabled = false;
        if (!activeCallId && callMinimizeButton) callMinimizeButton.disabled = false;
        acceptingCall = false;
    }
}

async function declineIncomingCall() {
    if (!pendingInvite) return;
    const invite = pendingInvite;
    pendingInvite = null;
    stopCallSound();
    incomingModal?.hide();
    try {
        await callRequest(`/api/voice-calls/${encodeURIComponent(invite.id)}/decline`, {
            method: 'POST',
            body: JSON.stringify({}),
        });
    } catch { /* the incoming prompt is dismissed locally */ }
}

callButton?.addEventListener('click', () => startCall('audio', callButton));
videoCallButton?.addEventListener('click', () => startCall('video', videoCallButton));
document.getElementById('acceptVoiceCall')?.addEventListener('click', acceptIncomingCall);
document.getElementById('declineVoiceCall')?.addEventListener('click', declineIncomingCall);
callHangupButton?.addEventListener('click', () => finishCall('', true));
callMuteButton?.addEventListener('click', () => {
    if (!localMicrophone) return;
    microphoneMuted = !microphoneMuted;
    localMicrophone.enabled = !microphoneMuted;
    callMuteButton.classList.toggle('btn-primary', microphoneMuted);
    callMuteButton.classList.toggle('btn-light', !microphoneMuted);
    callMuteButton.innerHTML = microphoneMuted
        ? '<i class="ti ti-microphone-off" aria-hidden="true"></i>'
        : '<i class="ti ti-microphone" aria-hidden="true"></i>';
    callMuteButton.setAttribute('aria-label', microphoneMuted ? 'Unmute microphone' : 'Mute microphone');
    callMuteButton.title = microphoneMuted ? 'Unmute microphone' : 'Mute microphone';
});
document.getElementById('voiceCallEnableAudio')?.addEventListener('click', async () => {
    try { await liveKitRoom?.startAudio(); } catch { /* the UI remains available for another tap */ }
});
function restoreCallWindow() {
    if (!activeCallId) return;
    callMini?.classList.add('d-none');
    callModal?.show();
}

document.getElementById('voiceCallMinimize')?.addEventListener('click', () => callModal?.hide());
document.getElementById('voiceCallRestore')?.addEventListener('click', restoreCallWindow);
document.getElementById('voiceCallMiniRestore')?.addEventListener('click', restoreCallWindow);
document.getElementById('voiceCallMiniHangup')?.addEventListener('click', () => finishCall('', true));
callModalElement?.addEventListener('hidden.bs.modal', () => {
    if (activeCallId && !endingCall) callMini?.classList.remove('d-none');
});
callModalElement?.addEventListener('shown.bs.modal', () => callMini?.classList.add('d-none'));
callCameraButton?.addEventListener('click', () => {
    if (!localCamera || activeCallType !== 'video') return;
    cameraEnabled = !cameraEnabled;
    localCamera.enabled = cameraEnabled;
    if (localVideoElement) localVideoElement.hidden = !cameraEnabled;
    document.getElementById('voiceLocalVideoPlaceholder')?.classList.toggle('d-none', cameraEnabled);
    callCameraButton.classList.toggle('is-active', cameraEnabled);
    callCameraButton.setAttribute('aria-label', cameraEnabled ? 'Turn camera off' : 'Turn camera on');
    callCameraButton.title = cameraEnabled ? 'Turn camera off' : 'Turn camera on';
    callCameraButton.innerHTML = cameraEnabled
        ? '<i class="ti ti-video"></i><span>Camera on</span>'
        : '<i class="ti ti-video-off"></i><span>Camera off</span>';
});
callShareScreenButton?.addEventListener('click', toggleScreenSharing);

window.addEventListener('pagehide', () => {
    if (!activeCallId) return;
    fetch(`${appUrl}/api/voice-calls/${encodeURIComponent(activeCallId)}/leave`, {
        method: 'POST',
        credentials: 'same-origin',
        keepalive: true,
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
        },
        body: JSON.stringify({}),
    }).catch(() => {});
});

if (incomingModal) {
    pollIncomingCall();
    inviteTimer = window.setInterval(pollIncomingCall, 2500);
}
