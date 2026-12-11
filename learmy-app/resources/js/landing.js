// Landing-page-only entry: mounts the Three.js scenes + scroll reveals.
import { mountMusicScene, mountWaveScene } from './lib/musicScene3d.js';

const canvas = document.getElementById('music-3d-canvas');
if (canvas) {
    try {
        mountMusicScene(canvas);
    } catch {
        // WebGL unavailable — CSS vinyl fallback behind the canvas remains.
    }
}

const waveCanvas = document.getElementById('music-wave-canvas');
if (waveCanvas) {
    try {
        mountWaveScene(waveCanvas);
    } catch {
        // CSS equalizer fallback behind the canvas remains.
    }
}

// Scroll-reveal for marked sections.
const revealObserver = new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
        if (entry.isIntersecting) {
            entry.target.classList.add('is-revealed');
            revealObserver.unobserve(entry.target);
        }
    });
}, { threshold: 0.08 });
document.querySelectorAll('[data-reveal]').forEach((el) => revealObserver.observe(el));
