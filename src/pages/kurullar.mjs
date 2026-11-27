import { esc } from '../i18n.mjs';
import { pageHero } from '../partials/page-hero.mjs';

// Section ids match the homepage committee links (kurullar.html#baskan etc.).
export default (t) => `${pageHero({ t, title: t('pages.kurullar.title'), lead: t('inner.kurullar.lead') })}
<section class="section inner">
  <div class="wrap cmt-list">
    ${t('committees.items').map((c) => `<section class="cmt-row" id="${esc(c.id)}" aria-labelledby="${esc(c.id)}-h" data-rv>
      <h2 id="${esc(c.id)}-h">${esc(c.title)}</h2>
      <div><span class="tba">${esc(t('inner.tba'))}</span><p>${esc(t('inner.kurullar.note'))}</p></div>
    </section>`).join('\n    ')}
  </div>
</section>`;
