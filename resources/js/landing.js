/**
 * MyCash Landing Page — Alpine.js + Lenis smooth scroll.
 * Deliberately dependency-light: GSAP/ScrollTrigger and the 300-frame canvas
 * sequence were only used to drive Lenis and as a video fallback, so they are
 * replaced by a native rAF loop and the existing poster image.
 */

import Alpine from 'alpinejs';
import Lenis from 'lenis';

window.Alpine = Alpine;
Alpine.start();

document.addEventListener('DOMContentLoaded', () => {
    const lenis = new Lenis({
        duration: 1.2,
        easing: (t) => Math.min(1, 1.001 - Math.pow(2, -10 * t)),
        orientation: 'vertical',
        smoothWheel: true,
        wheelMultiplier: 1.0,
        touchMultiplier: 1.3,
    });

    const raf = (time) => {
        lenis.raf(time);
        requestAnimationFrame(raf);
    };
    requestAnimationFrame(raf);

    const heroVideo = document.getElementById('hero-loop-video');
    if (heroVideo) {
        heroVideo.muted = true;
        heroVideo.defaultMuted = true;
        heroVideo.playsInline = true;

        const showPoster = () => {
            heroVideo.classList.add('hidden');
            const poster = document.getElementById('hero-fallback-img');
            if (poster) {
                poster.classList.remove('hidden');
                poster.classList.add('block');
            }
        };

        heroVideo.addEventListener('error', showPoster);
        const sources = heroVideo.querySelectorAll('source');
        if (sources.length > 0) {
            sources[sources.length - 1].addEventListener('error', showPoster);
        }
    }

    document.querySelectorAll('a[href^="#"]').forEach((anchor) => {
        anchor.addEventListener('click', (e) => {
            const targetId = anchor.getAttribute('href');
            if (targetId === '#' || targetId === '') return;

            if (targetId === '#sequence-track' && window.innerWidth < 1024) {
                e.preventDefault();
                lenis.scrollTo(0, { duration: 1.2 });
                return;
            }

            const targetEl = document.querySelector(targetId);
            if (targetEl) {
                e.preventDefault();
                lenis.scrollTo(targetEl, { duration: 1.2 });
            }
        });
    });
});
