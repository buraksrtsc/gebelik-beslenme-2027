import { onScroll, REDUCED } from './lib/scroll.mjs';
import { sectionProgress, clamp01 } from './lib/progress.mjs';
import { stageAt } from './lib/journey.mjs';

// Week 4..40 split into the three trimesters, as [from, to] weeks.
const TRI = [[4, 13], [13, 27], [27, 40]];

// State is recomputed from scroll position every frame, never accumulated.
export function init() {
  const root = document.querySelector('[data-module="journey"]');
  if (!root || REDUCED) return; // reduced motion: CSS shows the plain list with fruit thumbnails
  const list = root.querySelector('.jr-steps');
  const steps = [...root.querySelectorAll('.jr-step')];
  const fruits = [...root.querySelectorAll('.jr-fruit')];
  const bars = [...root.querySelectorAll('.jr-seg')];
  const weekEl = root.querySelector('[data-week]');
  const fruitEl = root.querySelector('[data-fruit]');
  const topicEl = root.querySelector('[data-topic]');
  root.classList.add('jr-live');
  let last = '';

  onScroll((y, vh) => {
    const r = list.getBoundingClientRect();
    const s = stageAt(sectionProgress(r.top, r.height, vh, 0.55, 0.55));
    const key = `${s.index}|${s.week}`;
    if (key === last) return;
    last = key;
    weekEl.textContent = s.week;
    fruits.forEach((f, i) => {
      f.classList.toggle('on', i === s.index);
      f.classList.toggle('past', i < s.index);
    });
    steps.forEach((st, i) => st.classList.toggle('on', i === s.index));
    fruitEl.textContent = fruits[s.index].dataset.name;
    topicEl.textContent = steps[s.index].querySelector('h3').textContent;
    bars.forEach((b, i) => {
      const [a, z] = TRI[i];
      b.style.setProperty('--fill', clamp01((s.week - a) / (z - a)).toFixed(3));
      b.classList.toggle('on', s.trimester === i + 1);
    });
  });
}
