// Pure scroll maths, shared by every scroll effect. No DOM access here.

export const clamp01 = (x) => (x < 0 ? 0 : x > 1 ? 1 : x);

// 0 when the element's top sits at vh*start, 1 when its bottom reaches vh*end.
export function sectionProgress(top, height, vh, start = 1, end = 0) {
  const distance = vh * (start - end) + height;
  if (distance <= 0) return top < vh * start ? 1 : 0;
  return clamp01((vh * start - top) / distance);
}

export function pageProgress(scrollY, scrollHeight, vh) {
  const max = scrollHeight - vh;
  return max > 0 ? clamp01(scrollY / max) : 0;
}
