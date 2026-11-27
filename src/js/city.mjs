import { onScroll, REDUCED } from './lib/scroll.mjs';
import { sectionProgress } from './lib/progress.mjs';
import { clipRadius, parallaxY } from './lib/city.mjs';

// The Ankara photo opens from a small circle to full frame as it scrolls in.
export function init() {
  const fig = document.querySelector('[data-module="city"]');
  if (!fig) return;
  if (REDUCED) { fig.style.setProperty('--r', '90%'); return; }
  const img = fig.querySelector('img');
  onScroll((y, vh) => {
    const r = fig.getBoundingClientRect();
    if (r.bottom < -vh || r.top > 2 * vh) return;
    fig.style.setProperty('--r', `${clipRadius(sectionProgress(r.top, r.height, vh, 1, 0.55)).toFixed(2)}%`);
    const offset = (r.top + r.height / 2 - vh / 2) / vh;
    img.style.transform = `translateY(${parallaxY(offset).toFixed(2)}%) scale(1.14)`;
  });
}
