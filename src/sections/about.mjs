import { esc } from '../i18n.mjs';
import { icon } from '../icons.mjs';
import { MORPH_ITEMS, SILHOUETTE_PATH } from '../data/morph-layout.mjs';

export function about(t, ctx) {
  const items = MORPH_ITEMS.map((it, i) => {
    const m = ctx.media(it.key);
    const p = it.plate;
    return `<li style="--x:${p.x};--y:${p.y};--r:${p.r}deg;--s:${p.s}" data-i="${i}"><img src="${m.src}" alt="" width="120" height="120" loading="lazy" decoding="async"></li>`;
  }).join('');
  const tags = t('about.tags').map((x) => `<li>${esc(x)}</li>`).join('');
  return `<section id="kongre" class="about" aria-labelledby="about-title">
  <div class="morph-pin" data-module="plate-morph">
    <div class="morph-sticky">
      <div class="wrap about-grid">
        <div class="about-copy" data-rv>
          <h2 id="about-title" class="h2 about-title">${esc(t('about.title'))}</h2>
          <p class="about-lead">${esc(t('about.lead'))}</p>
          <h3 class="about-focus">${esc(t('about.focus'))}</h3>
          <ul class="tags">${tags}</ul>
          <a class="text-link" href="${ctx.prefix}davet.html">${esc(t('about.link'))}${icon('arrow')}</a>
        </div>
        <div class="morph-card" role="img" aria-label="${esc(t('about.figure'))}">
          <div class="morph-stage">
            <svg class="morph-svg" viewBox="0 0 400 500" aria-hidden="true">
              <circle class="plate-rim" cx="200" cy="250" r="172"/>
              <circle class="plate-in" cx="200" cy="250" r="140"/>
              <path class="sil-fill" d="${SILHOUETTE_PATH}"/>
              <path class="sil-line" d="${SILHOUETTE_PATH}"/>
            </svg>
            <ul class="morph-items" aria-hidden="true">${items}</ul>
          </div>
          <svg class="morph-dial" viewBox="0 0 40 40" aria-hidden="true"><circle cx="20" cy="20" r="16"/><circle class="morph-dial-on" cx="20" cy="20" r="16" pathLength="1"/></svg>
        </div>
      </div>
    </div>
  </div>
</section>`;
}
