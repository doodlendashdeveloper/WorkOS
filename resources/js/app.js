import './bootstrap';
import Alpine from 'alpinejs';
import anchor from '@alpinejs/anchor';
import './chat-composer';
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.Alpine = Alpine;
Alpine.plugin(anchor);
Alpine.start();

const reverbKey = import.meta.env.VITE_REVERB_APP_KEY;
const reverbHost = import.meta.env.VITE_REVERB_HOST;
if (reverbKey && reverbHost && !window.Echo) {
    const reverbPort = Number(import.meta.env.VITE_REVERB_PORT || 8080);
    const reverbScheme = import.meta.env.VITE_REVERB_SCHEME || 'http';
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const appUrl = document.querySelector('meta[name="app-url"]')?.content?.replace(/\/$/, '') || '';

    window.Pusher = Pusher;
    window.Echo = new Echo({
        broadcaster: 'reverb',
        key: reverbKey,
        wsHost: reverbHost,
        wsPort: reverbPort,
        wssPort: reverbPort,
        forceTLS: reverbScheme === 'https',
        enabledTransports: ['ws', 'wss'],
        disableStats: true,
        authEndpoint: `${appUrl}/broadcasting/auth`,
        auth: { headers: { 'X-CSRF-TOKEN': csrfToken } },
    });

}

import('./chat-realtime');

let liveKitCallsPromise;
const loadLiveKitCalls = () => {
    liveKitCallsPromise ||= import('./livekit-calls');
    return liveKitCallsPromise;
};

document.addEventListener('click', async (event) => {
    const button = event.target.closest('#voiceCallButton, #videoCallButton');
    if (!button) return;
    event.preventDefault();
    try {
        const calls = await loadLiveKitCalls();
        calls.startCall(button.id === 'videoCallButton' ? 'video' : 'audio', button);
    } catch (error) {
        window.woToast?.(error.message || 'Could not load calling.', 'error');
    }
});

const employeeId = document.querySelector('meta[name="employee-id"]')?.content;
if (employeeId && window.Echo) {
    window.Echo.private(`user.${employeeId}`).listen('.chat.updated', (event) => {
        if (event.change === 'call.started') loadLiveKitCalls();
    });
}
