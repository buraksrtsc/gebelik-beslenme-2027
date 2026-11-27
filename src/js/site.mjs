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
