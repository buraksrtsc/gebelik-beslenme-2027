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
  // Depth: the city sinks behind the fixed wave planes, the disc rises, the food chips slide along the arch.
  const city = hero.querySelector('.hs-city');
  const orbit = hero.querySelector('.hero-orbit');
  const visual = hero.querySelector('.hero-visual');
  onScroll((y, vh) => {
    if (y > vh * 1.2) return;
    if (city) city.style.transform = `translateY(${(y * 0.06).toFixed(1)}px) scale(1.06)`;
    visual.style.transform = `translateY(${(y * -0.06).toFixed(1)}px)`;
    orbit.style.setProperty('--roll', `${(y * 0.022).toFixed(2)}%`);
  });
}
