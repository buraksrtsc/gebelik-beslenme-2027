import { TARGET, timeLeft, pad2 } from './lib/countdown.mjs';

export function init() {
  const root = document.querySelector('.hero-cd');
  if (!root) return;
  const get = (k) => root.querySelector(`[data-cd="${k}"]`);
  const els = { d: get('d'), h: get('h'), m: get('m'), s: get('s') };
  if (Object.values(els).some((el) => !el)) return;
  const live = root.querySelector('[data-cd-live]');
  const title = root.querySelector('#cd-title');
  let lastSpoken = '';
  let timer;

  function tick() {
    const l = timeLeft(TARGET, Date.now());
    els.d.textContent = l.d;
    els.h.textContent = pad2(l.h); els.m.textContent = pad2(l.m); els.s.textContent = pad2(l.s);
    const msg = l.done ? root.dataset.started : root.dataset.live.replace('{d}', l.d).replace('{h}', l.h);
    if (live && msg !== lastSpoken) { live.textContent = msg; lastSpoken = msg; }
    if (l.done) { clearInterval(timer); root.classList.add('done'); if (title) title.textContent = root.dataset.started; }
  }
  tick();
  timer = setInterval(tick, 1000);
}
