import { onScroll } from './lib/scroll.mjs';
import { pageProgress } from './lib/progress.mjs';

export function initHeader() {
  const header = document.getElementById('header');
  const bar = document.getElementById('progress');
  if (!header) return;
  let last = null;
  onScroll((y, vh) => {
    const scrolled = y > 8;
    if (scrolled !== last) { header.classList.toggle('scrolled', scrolled); last = scrolled; }
    if (bar) bar.style.transform = `scaleX(${pageProgress(y, document.documentElement.scrollHeight, vh).toFixed(4)})`;
  });
}
