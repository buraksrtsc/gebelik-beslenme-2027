import { onScroll, REDUCED } from './lib/scroll.mjs';
import { sectionProgress, clamp01 } from './lib/progress.mjs';
import { itemPose } from './lib/morph.mjs';
import { MORPH_ITEMS } from '../data/morph-layout.mjs';

// Signature moment: plate → pregnant silhouette, driven by scroll.
export function init() {
  const pin = document.querySelector('.morph-pin');
  if (!pin) return;
  const card = pin.querySelector('.morph-card');
  const stage = pin.querySelector('.morph-stage');
  const lis = [...pin.querySelectorAll('.morph-items li')];
  const line = pin.querySelector('.sil-line');
  const fill = pin.querySelector('.sil-fill');
  const plate = pin.querySelectorAll('.plate-rim, .plate-in');
  const dial = pin.querySelector('.morph-dial-on');
  const lineLen = line.getTotalLength();
  line.style.strokeDasharray = lineLen;
  const desktop = matchMedia('(min-width: 1024px)');
  const n = MORPH_ITEMS.length;
  let lastT = -1, lastW = 0;

  function render(t) {
    const w = stage.clientWidth, h = stage.clientHeight;
    if (Math.abs(t - lastT) < 0.0005 && w === lastW) return;
    lastT = t; lastW = w;
    MORPH_ITEMS.forEach((it, i) => {
      const p = itemPose(it, t, i, n);
      lis[i].style.transform = `translate(${(p.x / 100 * w).toFixed(1)}px, ${(p.y / 100 * h).toFixed(1)}px) translate(-50%, -50%) rotate(${p.r.toFixed(1)}deg) scale(${p.s.toFixed(3)})`;
    });
    const drawn = clamp01((t - 0.6) / 0.4);
    line.style.strokeDashoffset = (lineLen * (1 - drawn)).toFixed(1);
    fill.style.opacity = (drawn * 0.16).toFixed(3);
    const plateOut = 1 - clamp01(t / 0.55);
    plate.forEach((c) => { c.style.opacity = plateOut.toFixed(3); });
    dial.style.strokeDashoffset = (1 - t).toFixed(4);
    card.classList.toggle('formed', t > 0.98);
  }

  if (REDUCED) { render(1); addEventListener('resize', () => { lastW = 0; render(1); }); return; }
  onScroll((y, vh) => {
    let t;
    if (desktop.matches) {
      const r = pin.getBoundingClientRect();
      t = sectionProgress(r.top, r.height, vh, 0, 1);
    } else {
      const r = card.getBoundingClientRect();
      t = sectionProgress(r.top, r.height, vh, 0.85, 0.15);
    }
    render(t);
  });
}
