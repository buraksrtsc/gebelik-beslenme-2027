import { TARGET, timeLeft, pad2 } from './lib/countdown.mjs';

export function init() {
  const root = document.querySelector('.countdown');
  if (!root) return;
  const get = (k) => root.querySelector(`[data-cd="${k}"]`);
  const els = { d: get('d'), h: get('h'), m: get('m'), s: get('s'), d2: get('d2') };
  const ticks = [...root.querySelectorAll('.cd-ticks line')];
  const live = root.querySelector('[data-cd-live]');
  const title = root.querySelector('#cd-title');
  let lastSpoken = '';
  let timer;

  function tick() {
    const l = timeLeft(TARGET, Date.now());
    els.d.textContent = l.d; els.d2.textContent = l.d;
    els.h.textContent = pad2(l.h); els.m.textContent = pad2(l.m); els.s.textContent = pad2(l.s);
    ticks.forEach((line, i) => line.classList.toggle('on', i < l.s));
    const msg = l.done ? root.dataset.started : root.dataset.live.replace('{d}', l.d).replace('{h}', l.h);
    if (msg !== lastSpoken) { live.textContent = msg; lastSpoken = msg; }
    if (l.done) { clearInterval(timer); root.classList.add('done'); if (title) title.textContent = root.dataset.started; }
  }
  tick();
  timer = setInterval(tick, 1000);
}
