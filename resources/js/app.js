import './bootstrap';
import Alpine from 'alpinejs';
import anchor from '@alpinejs/anchor';
import './chat-composer';

window.Alpine = Alpine;
Alpine.plugin(anchor);
Alpine.start();
