import { onScroll, REDUCED } from './lib/scroll.mjs';
import { sectionProgress } from './lib/progress.mjs';

// Footer waves draw themselves as the footer scrolls in.
export function initFooterLines() {
  const svg = document.querySelector('.footer-waves');
  if (!svg) return;
  const paths = [...svg.querySelectorAll('path')];
  const lens = paths.map((p) => p.getTotalLength());
  paths.forEach((p, i) => { p.style.strokeDasharray = lens[i]; p.style.strokeDashoffset = REDUCED ? 0 : lens[i]; });
  if (REDUCED) return;
  onScroll((y, vh) => {
    const r = svg.getBoundingClientRect();
    const p = sectionProgress(r.top, r.height, vh, 1, 0.35);
    paths.forEach((path, i) => {
      const local = Math.min(1, Math.max(0, p * 1.25 - i * 0.08));
      path.style.strokeDashoffset = (lens[i] * (1 - local)).toFixed(1);
    });
  });
}
