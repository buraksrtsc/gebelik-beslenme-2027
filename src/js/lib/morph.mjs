import { clamp01 } from './progress.mjs';

export const easeInOutCubic = (t) => (t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2);

const SPREAD = 0.35;
const lerp = (a, b, e) => a + (b - a) * e;

// Each item starts later by index/count*0.35 of the timeline, then eases plate → body.
export function itemPose(item, t, index, count) {
  const delay = (index / count) * SPREAD;
  const e = easeInOutCubic(clamp01((t - delay) / (1 - SPREAD)));
  const { plate: p, body: b } = item;
  return { x: lerp(p.x, b.x, e), y: lerp(p.y, b.y, e), r: lerp(p.r, b.r, e), s: lerp(p.s, b.s, e) };
}
