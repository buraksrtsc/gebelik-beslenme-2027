import { onScroll, REDUCED } from './lib/scroll.mjs';

// Loop with a pause: starts 1.4 s after load, waits 15 s after each end, pauses when off screen.
export function init() {
  const hero = document.querySelector('.hero');
  if (!hero) return;
  const video = hero.querySelector('[data-hero-video]');
  if (video && !REDUCED) {
    let visible = true, waiting = null, started = false;
    const play = () => { if (visible && !waiting) video.play().catch(() => {}); };
    setTimeout(() => { started = true; play(); }, 1400);
    video.addEventListener('ended', () => {
      waiting = setTimeout(() => { waiting = null; video.currentTime = 0; play(); }, 15000);
    });
    new IntersectionObserver(([e]) => {
      visible = e.isIntersecting;
      if (!visible) video.pause(); else if (started) play();
    }).observe(video);
  }
  if (REDUCED) return;
  // Depth: waves drift slowest, the disc a little, the food chips slide along the arch with scroll.
  const waves = hero.querySelector('.hero-waves');
  const orbit = hero.querySelector('.hero-orbit');
  const visual = hero.querySelector('.hero-visual');
  onScroll((y, vh) => {
    if (y > vh * 1.2) return;
    waves.style.transform = `translateY(${(y * 0.12).toFixed(1)}px)`;
    visual.style.transform = `translateY(${(y * -0.06).toFixed(1)}px)`;
    orbit.style.setProperty('--roll', `${(y * 0.022).toFixed(2)}%`);
  });
}
