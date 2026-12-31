import Alpine from 'alpinejs';
import shortener from './components/shortener';
import { startParticles } from './components/particles';
import vanishLink from './components/vanish-link';

declare global {
    interface Window {
        Alpine: typeof Alpine;
    }
}

window.Alpine = Alpine;

Alpine.data('shortener', shortener);
Alpine.data('vanishLink', vanishLink);

Alpine.start();

const particleCanvas = document.getElementById('particles');

if (particleCanvas instanceof HTMLCanvasElement) {
    startParticles(particleCanvas);
}
