import './bootstrap';
import Alpine from 'alpinejs';
import anchor from '@alpinejs/anchor';
import './chat-composer';
import './livekit-calls';

window.Alpine = Alpine;
Alpine.plugin(anchor);
Alpine.start();
