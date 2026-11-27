import { REDUCED } from './lib/scroll.mjs';

// [data-rv] fades up once when it enters; [data-stagger] delays each child by 80 ms.
export function initReveal() {
  const els = document.querySelectorAll('[data-rv]');
  for (const el of document.querySelectorAll('[data-stagger]')) {
    [...el.children].forEach((c, i) => c.style.setProperty('--rv-delay', `${i * 80}ms`));
  }
  if (REDUCED || !('IntersectionObserver' in window)) {
    els.forEach((el) => el.classList.add('in'));
    return;
  }
  const io = new IntersectionObserver((entries) => {
    for (const e of entries) if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); }
  }, { rootMargin: '0px 0px -8% 0px', threshold: 0.12 });
  els.forEach((el) => io.observe(el));
}
