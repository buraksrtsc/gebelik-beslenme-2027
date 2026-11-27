// 40-week journey: ten stages, each a fruit-size comparison paired with a topic.
import { clamp01 } from './progress.mjs';

export const STAGES = [
  { week: 4, fruit: 'hashas' }, { week: 8, fruit: 'ahududu' }, { week: 12, fruit: 'limon' },
  { week: 16, fruit: 'avokado' }, { week: 20, fruit: 'muz' }, { week: 24, fruit: 'misir' },
  { week: 28, fruit: 'patlican' }, { week: 32, fruit: 'ananas' }, { week: 36, fruit: 'kavun' },
  { week: 40, fruit: 'karpuz' },
];

// p = scroll progress through the steps (0..1). Pure: same p, same state.
export function stageAt(p) {
  const c = clamp01(p);
  const week = Math.round(4 + 36 * c);
  return {
    index: Math.min(STAGES.length - 1, Math.floor(c * STAGES.length)),
    week,
    trimester: week <= 13 ? 1 : week <= 27 ? 2 : 3,
  };
}
