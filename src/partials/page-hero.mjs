import { esc } from '../i18n.mjs';

// 40 ticks = 40 weeks; the filled arc marks the share of the journey a page covers (purely decorative).
function ring() {
  const ticks = Array.from({ length: 40 }, (_, i) => {
    const a = (i / 40) * Math.PI * 2 - Math.PI / 2;
    const r1 = 44, r2 = i % 10 === 0 ? 33 : 37;
    const f = (n) => n.toFixed(2);
    return `<line x1="${f(50 + r1 * Math.cos(a))}" y1="${f(50 + r1 * Math.sin(a))}" x2="${f(50 + r2 * Math.cos(a))}" y2="${f(50 + r2 * Math.sin(a))}" style="--i:${i}"/>`;
  }).join('');
  return `<svg class="ph-ring" viewBox="0 0 100 100" aria-hidden="true" focusable="false">${ticks}<circle cx="50" cy="50" r="22"/></svg>`;
}

export function pageHero({ t, title, lead }) {
  return `<section class="page-hero" aria-labelledby="page-title">
  <div class="wrap ph-in">
    <div class="ph-text">
      <p class="ph-eyebrow">${esc(t('inner.eyebrow'))}</p>
      <h1 id="page-title" class="ph-title">${esc(title)}</h1>
      ${lead ? `<p class="ph-lead">${esc(lead)}</p>` : ''}
    </div>
    ${ring()}
  </div>
</section>`;
}
