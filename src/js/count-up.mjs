import { REDUCED } from './lib/scroll.mjs';

// Counts 0 → 1000 once when the card enters view. The markup already says 1000 (no JS, reduced motion).
export function init() {
  const root = document.querySelector('[data-module="count-up"]');
  const num = root?.querySelector('[data-count-to]');
  if (!num || REDUCED) return;
  const to = Number(num.dataset.countTo);
  num.textContent = '0';
  const io = new IntersectionObserver(([en]) => {
    if (!en.isIntersecting) return;
    io.disconnect();
    root.classList.add('run');
    const t0 = performance.now(), dur = 1600;
    const step = (now) => {
      const p = Math.min(1, (now - t0) / dur);
      num.textContent = String(Math.round(to * (1 - Math.pow(1 - p, 3))));
      if (p < 1) requestAnimationFrame(step);
    };
    requestAnimationFrame(step);
  }, { threshold: 0.4 });
  io.observe(root);
}
