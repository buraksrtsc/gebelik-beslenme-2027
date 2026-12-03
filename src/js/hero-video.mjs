import { onScroll, REDUCED } from './lib/scroll.mjs';

// Continuous loop (the `loop` attribute): starts 1.4 s after load, pauses when off screen.
export function init() {
  const hero = document.querySelector('.hero');
  if (!hero) return;
  const video = hero.querySelector('[data-hero-video]');
  if (video && !REDUCED) {
    let visible = true, started = false;
    const play = () => { if (visible) video.play().catch(() => {}); };
    setTimeout(() => { started = true; play(); }, 1400);
    new IntersectionObserver(([e]) => {
      visible = e.isIntersecting;
      if (!visible) video.pause(); else if (started) play();
    }).observe(video);
  }
  if (REDUCED) return;
  // Depth: the city sinks behind the fixed wave planes, the disc rises.
  const city = hero.querySelector('.hs-city');
  const visual = hero.querySelector('.hero-visual');
  onScroll((y, vh) => {
    if (y > vh * 1.2) return;
    if (city) city.style.transform = `translateY(${(y * 0.06).toFixed(1)}px) scale(1.06)`;
    visual.style.transform = `translateY(${(y * -0.06).toFixed(1)}px)`;
  });
}
