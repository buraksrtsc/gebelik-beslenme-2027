// Opening: 3 December 2027, 09:00 Turkey time (UTC+3).
export const TARGET = Date.UTC(2027, 11, 3, 6, 0, 0);

export function timeLeft(target, now) {
  const ms = target - now;
  if (ms <= 0) return { d: 0, h: 0, m: 0, s: 0, done: true };
  const t = Math.floor(ms / 1000);
  return { d: Math.floor(t / 86400), h: Math.floor(t / 3600) % 24, m: Math.floor(t / 60) % 60, s: t % 60, done: false };
}

export const pad2 = (n) => String(n).padStart(2, '0');
