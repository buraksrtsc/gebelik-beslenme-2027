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
      <a class="text-link" href="${ctx.prefix}iletisim.html">${esc(t('pages.iletisim.title'))}${icon('arrow')}</a>
    </aside>
  </div>
</section>
<section class="section inner faq" aria-labelledby="faq-title">
  <div class="wrap">
    <h2 id="faq-title" class="h2 inner-h">${esc(g.faqTitle)}</h2>
    <div class="faq-list" data-rv>${g.faq.map(([q, a]) => `<details><summary>${esc(q)}<span class="faq-plus" aria-hidden="true"></span></summary><p>${esc(a)}</p></details>`).join('')}</div>
  </div>
</section>`;
};
