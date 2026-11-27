// One requestAnimationFrame queue for every scroll-driven effect.
const fns = new Set();
let queued = false;

export const REDUCED = typeof matchMedia === 'function' && matchMedia('(prefers-reduced-motion: reduce)').matches;

function flush() {
  queued = false;
  const y = window.scrollY;
  const vh = window.innerHeight;
  for (const fn of fns) fn(y, vh);
}

function request() {
  if (!queued) { queued = true; requestAnimationFrame(flush); }
}

export function onScroll(fn) {
  fns.add(fn);
  request();
  return () => fns.delete(fn);
}

if (typeof window !== 'undefined') {
  addEventListener('scroll', request, { passive: true });
  addEventListener('resize', request);
  addEventListener('load', request);
}
