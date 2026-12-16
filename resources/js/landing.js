/**
 * MyCash Landing Page — Lenis Smooth Scroll & Seamless Looping Hero Video
 * Clean Code Architecture (SOLID, No side-effects, Zero console errors)
 */

import Lenis from 'lenis';
import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

gsap.registerPlugin(ScrollTrigger);

document.addEventListener('DOMContentLoaded', () => {
    // Initialize Lenis Smooth Scroll
    const lenis = new Lenis({
        duration: 1.2,
        easing: (t) => Math.min(1, 1.001 - Math.pow(2, -10 * t)),
        orientation: 'vertical',
        smoothWheel: true,
        wheelMultiplier: 1.0,
        touchMultiplier: 1.3,
    });

    lenis.on('scroll', ScrollTrigger.update);
    gsap.ticker.add((time) => {
        lenis.raf(time * 1000);
    });
    gsap.ticker.lagSmoothing(0);

    // Ensure hero looping video starts cleanly
    const heroVideo = document.getElementById('hero-loop-video');
    if (heroVideo) {
        const playPromise = heroVideo.play();
        if (playPromise !== undefined) {
            playPromise.catch(() => {
                // Autoplay blocked fallback: browser shows first frame cleanly
            });
        }
    }

    // Anchor Smooth Scrolling via Lenis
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
