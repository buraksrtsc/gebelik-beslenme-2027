import { esc } from '../i18n.mjs';
import { icon } from '../icons.mjs';
import { MORPH_ITEMS, MOM_FRONT, MOM_FRONT_SMILE } from '../data/morph-layout.mjs';

const clip = (poly) => `clip-path:polygon(${poly.map(([x, y]) => `${x}% ${y}%`).join(',')})`;
const momImg = (m, cls, style = '') =>
  `<img class="${cls}" src="${m.src}" srcset="${m.srcset}" sizes="(min-width: 1024px) 460px, 92vw" width="${m.w}" height="${m.h}" alt="" loading="lazy" decoding="async"${style ? ` style="${style}"` : ''}>`;

export function about(t, ctx) {
  const items = MORPH_ITEMS.map((it, i) => {
    const m = ctx.media(it.key);
    const p = it.plate;
    return `<li style="--x:${p.x};--y:${p.y};--r:${p.r}deg;--s:${p.s}" data-i="${i}"><img src="${m.src}" alt="" width="120" height="120" loading="lazy" decoding="async"></li>`;
  }).join('');
  // media() prefixes src only; srcset needs the same prefix or /en/ pages look under en/media/.
  const withSet = (m) => ({ ...m, srcset: m.srcset.split(', ').map((x) => ctx.prefix + x).join(', ') });
  const mom = withSet(ctx.media('momBowl'));
  const smile = withSet(ctx.media('momSmile'));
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
          <a class="text-link" href="davet.html">${esc(t('about.link'))}${icon('arrow')}</a>
        </div>
        <div class="morph-card" role="img" aria-label="${esc(t('about.figure'))}">
          <div class="morph-stage">
            <div class="morph-zoom">
              <svg class="morph-svg" viewBox="0 0 400 500" aria-hidden="true">
                <defs>
                  <radialGradient id="mg-plate" cx="50%" cy="42%" r="60%"><stop offset="0" stop-color="#ffffff"/><stop offset=".78" stop-color="#f6f9fa"/><stop offset="1" stop-color="#dfe8ea"/></radialGradient>
                  <radialGradient id="mg-well" cx="50%" cy="38%" r="62%"><stop offset="0" stop-color="#ffffff"/><stop offset=".85" stop-color="#f3f7f8"/><stop offset="1" stop-color="#e4ecee"/></radialGradient>
                  <filter id="mf-soft" x="-20%" y="-50%" width="140%" height="200%"><feGaussianBlur stdDeviation="6"/></filter>
                </defs>
                <g class="plate">
                  <ellipse cx="200" cy="262" rx="168" ry="164" fill="rgba(6,30,107,.14)" filter="url(#mf-soft)"/>
                  <circle cx="200" cy="250" r="172" fill="url(#mg-plate)"/>
                  <circle cx="200" cy="250" r="140" fill="url(#mg-well)" stroke="#d3e0e3" stroke-width="1.5"/>
                  <path d="M88 170a140 140 0 0 1 96-60" fill="none" stroke="#fff" stroke-width="6" stroke-linecap="round" opacity=".9"/>
                </g>
              </svg>
              ${momImg(mom, 'mom-img mom-side')}
              ${momImg(smile, 'mom-img mom-smile')}
              <ul class="morph-items" aria-hidden="true">${items}</ul>
              ${momImg(mom, 'mom-img mom-front mom-side', clip(MOM_FRONT))}
              ${momImg(smile, 'mom-img mom-front mom-smile', clip(MOM_FRONT_SMILE))}
            </div>
          </div>
          <svg class="morph-dial" viewBox="0 0 40 40" aria-hidden="true"><circle cx="20" cy="20" r="16"/><circle class="morph-dial-on" cx="20" cy="20" r="16" pathLength="1"/></svg>
        </div>
      </div>
    </div>
  </div>
</section>`;
}
