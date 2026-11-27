import { esc } from '../i18n.mjs';
import { icon } from '../icons.mjs';
import { pageHero } from '../partials/page-hero.mjs';

export default (t, ctx) => {
  const g = t('inner.genel');
  return `${pageHero({ t, title: t('pages.genel-bilgiler.title'), lead: g.lead })}
<section class="section inner" aria-labelledby="info-title">
  <div class="wrap info-grid">
    <div data-rv>
      <h2 id="info-title" class="h2 inner-h">${esc(g.infoTitle)}</h2>
      <dl class="info-dl">${g.info.map(([k, v]) => `<div><dt>${esc(k)}</dt><dd>${esc(v)}</dd></div>`).join('')}</dl>
    </div>
    <aside class="facts-card city-note" data-rv aria-labelledby="city-h">
      <span class="topic-ic">${icon('pin')}</span>
      <h2 id="city-h">${esc(g.cityTitle)}</h2>
      <p>${esc(g.cityText)}</p>
      <a class="text-link" href="iletisim.html">${esc(t('pages.iletisim.title'))}${icon('arrow')}</a>
    </aside>
  </div>
</section>`;
};
