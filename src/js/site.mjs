// Entry point. Scroll effects register on the one rAF queue via onScroll.
import { initHeader } from './header.mjs';
import { initMenu } from './menu.mjs';
import { initReveal } from './reveal.mjs';
import { initFooterLines } from './footer-lines.mjs';

export { onScroll, REDUCED } from './lib/scroll.mjs';

const page = document.body.dataset.page;
document.documentElement.classList.add('js');

initHeader();
initMenu();
initReveal();
initFooterLines();

// Page sections load their own modules when present (added task by task).
const modules = [...document.querySelectorAll('[data-module]')].map((el) => el.dataset.module);
for (const name of new Set(modules)) import(`./${name}.mjs`).then((m) => m.init?.(page)).catch((e) => console.error(name, e));

// Dev helper: ?ayar opens a panel to tune the countdown card's position and size.
if (new URLSearchParams(location.search).has('ayar')) import('./cd-tuner.mjs');

// Registration is not open yet: [data-soon] links show a short notice instead of jumping to "#".
const toast = document.querySelector('.toast');
let toastTimer;
document.addEventListener('click', (e) => {
  const a = e.target.closest('a[data-soon]');
  if (!a || a.getAttribute('href') !== '#' || !toast) return;
  e.preventDefault();
  toast.textContent = toast.dataset.soonMsg;
  toast.classList.add('show');
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => toast.classList.remove('show'), 3200);
});
