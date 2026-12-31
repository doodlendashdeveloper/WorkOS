import './bootstrap';
import Alpine from 'alpinejs';
import anchor from '@alpinejs/anchor';
import './chat-composer';
import './livekit-calls';
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.Alpine = Alpine;
Alpine.plugin(anchor);
Alpine.start();

const reverbKey = import.meta.env.VITE_REVERB_APP_KEY;
const reverbHost = import.meta.env.VITE_REVERB_HOST;
if (reverbKey && reverbHost) {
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
