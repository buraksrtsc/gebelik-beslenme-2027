import { esc } from '../i18n.mjs';
import { pageHero } from '../partials/page-hero.mjs';
import { topicList } from '../partials/topic-list.mjs';

export default (t) => {
  const p = t('inner.program');
  return `${pageHero({ t, title: t('pages.program.title'), lead: p.lead })}
<section class="section inner" aria-labelledby="prog-topics">
  <div class="wrap">
    <div class="notice" data-rv><span class="tba">${esc(t('inner.tba'))}</span><div><h2>${esc(p.notice)}</h2><p>${esc(p.noticeText)}</p></div></div>
    <h2 id="prog-topics" class="h2 inner-h">${esc(p.topicsTitle)}</h2>
    ${topicList(t)}
  </div>
</section>`;
};
