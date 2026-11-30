import { onScroll, REDUCED } from './lib/scroll.mjs';
import { sectionProgress, clamp01 } from './lib/progress.mjs';
import { itemPose } from './lib/morph.mjs';
import { MORPH_ITEMS } from '../data/morph-layout.mjs';
import { easeInOutCubic } from './lib/morph.mjs';

// Signature moment: plate → pregnant silhouette, driven by scroll.
export function init() {
  const pin = document.querySelector('.morph-pin');
  if (!pin) return;
  const card = pin.querySelector('.morph-card');
  const stage = pin.querySelector('.morph-stage');
  const lis = [...pin.querySelectorAll('.morph-items li')];
  const plate = pin.querySelector('.plate');
  const side = [...pin.querySelectorAll('.mom-side')];
  const smile = [...pin.querySelectorAll('.mom-smile')];
  const zoom = pin.querySelector('.morph-zoom');
  const dial = pin.querySelector('.morph-dial-on');
  const desktop = matchMedia('(min-width: 1024px)');
  const n = MORPH_ITEMS.length;
  let lastT = -1, lastW = 0;

  function render(t) {
    const w = stage.clientWidth, h = stage.clientHeight;
    if (Math.abs(t - lastT) < 0.0005 && w === lastW) return;
    lastT = t; lastW = w;
    // Act 1 (t 0–0.62): the foods fly from the plate into the bowl. Act 2 (0.64–0.76): with the bowl full
    // she turns and smiles. Act 3 (0.74–1): the camera closes in. Keeping the acts apart means nothing
    // is in flight while the two paintings blend.
    const tf = clamp01(t / 0.62);
    MORPH_ITEMS.forEach((it, i) => {
      const p = itemPose(it, tf, i, n);
      // In flight a food passes in front of the bowl's front wall and hands; once it lands it drops
      // behind them, so it reads as inside the bowl.
      lis[i].style.zIndex = clamp01((tf - (i / n) * 0.35) / 0.65) < 0.97 ? '2' : '';
      lis[i].style.transform = `translate(${(p.x / 100 * w).toFixed(1)}px, ${(p.y / 100 * h).toFixed(1)}px) translate(-50%, -50%) rotate(${p.r.toFixed(1)}deg) scale(${p.s.toFixed(3)})`;
    });
    // Plate fades and sinks away while the painted mother (side profile) fades and rises in. As the foods
    // fill her bowl she turns to the viewer and smiles (the second painting dissolves in with a slight
    // sideways sweep, like a camera moving round), then the view closes in on the bowl.
    const plateOut = easeInOutCubic(clamp01((t - 0.08) / 0.3));
    plate.style.opacity = (1 - plateOut).toFixed(3);
    plate.style.transform = `translateY(${(plateOut * 14).toFixed(1)}px) scale(${(1 - plateOut * 0.06).toFixed(3)})`;
    const momIn = easeInOutCubic(clamp01((t - 0.15) / 0.3));
    const turn = easeInOutCubic(clamp01((t - 0.64) / 0.12));
    side.forEach((el) => {
      // The side painting's bowl-front copy fades as she turns, or its taller clip would show over her
      // smiling hands; the side base hides once the smile fully covers it.
      const fade = el.classList.contains('mom-front') ? 1 - turn : turn >= 1 ? 0 : 1;
      el.style.opacity = (momIn * fade).toFixed(3);
      el.style.transform = `translate(${(-turn * 0.8).toFixed(2)}%, ${((1 - momIn) * 16).toFixed(1)}px) scaleX(${(1 - turn * 0.015).toFixed(4)})`;
    });
    smile.forEach((el) => {
      el.style.opacity = turn.toFixed(3);
      el.style.transform = `translateX(${((1 - turn) * 0.8).toFixed(2)}%) scaleX(${(1 + (1 - turn) * 0.015).toFixed(4)})`;
    });
    // Closing shot: the camera moves in to a waist-up frame of her face and the full bowl.
    const close = easeInOutCubic(clamp01((t - 0.74) / 0.26));
    zoom.style.transform = `scale(${(1 + close).toFixed(4)})`;
    // With no card edge, the cropped dress fades into the page instead of ending on a hard line.
    card.style.setProperty('--crop-fade', `${(close * 22).toFixed(1)}%`);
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
      t = sectionProgress(r.top, r.height, vh, 0.95, 0.7);
    }
    render(t);
  });
}
