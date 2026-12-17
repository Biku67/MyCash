/**
 * MyCash Landing Page — Lenis Smooth Scroll & Seamless Looping Hero Video
 * Clean Code Architecture (SOLID, No side-effects, Zero console errors)
 */

import Lenis from 'lenis';
import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

gsap.registerPlugin(ScrollTrigger);

function startSequenceFallback(videoEl) {
    if (!videoEl || videoEl.dataset.fallbackActive === '1') return;
    videoEl.dataset.fallbackActive = '1';

    const canvas = document.getElementById('hero-fallback-canvas');
    const fallbackImg = document.getElementById('hero-fallback-img');
    const baseUrl = (videoEl.dataset.sequenceBase || '/assets/sequence').replace(/\/$/, '');

    videoEl.classList.add('hidden');
    if (fallbackImg) {
        fallbackImg.classList.remove('hidden');
        fallbackImg.classList.add('block');
    }

    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    if (!ctx) return;

    const totalFrames = 300;
    const step = 2; // 150 frames @ 25fps = 6s seamless loop
    const frameIndices = [];
    for (let i = 1; i <= totalFrames; i += step) {
        frameIndices.push(i);
    }

    const frames = new Array(frameIndices.length);
    let readyToAnimate = false;

    const loadFrame = (slotIndex, frameNum) => {
        const img = new Image();
        const padded = String(frameNum).padStart(3, '0');
        img.src = `${baseUrl}/ezgif-frame-${padded}.jpg`;
        img.onload = () => {
            frames[slotIndex] = img;
            if (!readyToAnimate && slotIndex === 0) {
                canvas.width = img.naturalWidth || 1920;
                canvas.height = img.naturalHeight || 1080;
                ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
                canvas.classList.remove('hidden');
                canvas.classList.add('block');
                if (fallbackImg) {
                    fallbackImg.classList.add('hidden');
                    fallbackImg.classList.remove('block');
                }
                readyToAnimate = true;
            }
        };
    };

    frameIndices.forEach((frameNum, idx) => loadFrame(idx, frameNum));

    let currentIdx = 0;
    let lastTime = 0;
    const frameInterval = 1000 / 25;

    const tick = (now) => {
        if (readyToAnimate && now - lastTime >= frameInterval) {
            lastTime = now;
            const img = frames[currentIdx];
            if (img) {
                ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
            }
            currentIdx = (currentIdx + 1) % frameIndices.length;
        }
        requestAnimationFrame(tick);
    };

    requestAnimationFrame(tick);
}

function initHeroVideo() {
    const heroVideo = document.getElementById('hero-loop-video');
    if (!heroVideo) return;

    heroVideo.muted = true;
    heroVideo.defaultMuted = true;
    heroVideo.playsInline = true;

    let hasStarted = false;
    const markStarted = () => {
        hasStarted = true;
    };

    heroVideo.addEventListener('playing', markStarted, { once: true });
    heroVideo.addEventListener('loadeddata', () => {
        const playPromise = heroVideo.play();
        if (playPromise !== undefined) {
            playPromise.then(markStarted).catch(() => {
                startSequenceFallback(heroVideo);
            });
        }
    }, { once: true });

    heroVideo.addEventListener('error', () => startSequenceFallback(heroVideo));

    const sources = heroVideo.querySelectorAll('source');
    if (sources.length > 0) {
        sources[sources.length - 1].addEventListener('error', () => {
            startSequenceFallback(heroVideo);
        });
    }

    const playPromise = heroVideo.play();
    if (playPromise !== undefined) {
        playPromise.then(markStarted).catch(() => {
            // Wait for loadeddata or watchdog fallback if autoplay or source fails
        });
    }

    // Watchdog: if video fails to stream or decode when hosted, fall back to sequence frames
    setTimeout(() => {
        if (!hasStarted && heroVideo.readyState < 2) {
            if (heroVideo.error || heroVideo.networkState === HTMLMediaElement.NETWORK_NO_SOURCE) {
                startSequenceFallback(heroVideo);
            }
        }
    }, 3500);

    setTimeout(() => {
        if (!hasStarted && heroVideo.readyState < 2) {
            startSequenceFallback(heroVideo);
        }
    }, 8000);
}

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

    initHeroVideo();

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
