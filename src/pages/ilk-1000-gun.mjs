import { esc } from '../i18n.mjs';
import { icon } from '../icons.mjs';
import { pageHero } from '../partials/page-hero.mjs';
import { topicList } from '../partials/topic-list.mjs';

export default (t, ctx) => {
  const k = t('inner.ilk');
  // Day spans of the three phases, shown as the bar under the counter (≈270 + 365 + 365).
  const spans = [270, 365, 365];
  return `${pageHero({ t, title: t('pages.ilk-1000-gun.title'), lead: k.lead })}
<section class="section inner first1000" aria-labelledby="why-title">
  <div class="wrap why-grid">
    <div class="count-card" data-module="count-up">
      <p class="count-num"><span data-count-to="1000" aria-hidden="true">1000</span><span class="sr-only">1000</span> <span class="count-label">${esc(k.countLabel)}</span></p>
      <ol class="phase-bar" aria-hidden="true">${spans.map((s, i) => `<li style="--s:${s}"><span>${esc(k.phases[i][0])}</span></li>`).join('')}</ol>
    </div>
    <div data-rv>
      <h2 id="why-title" class="h2 inner-h">${esc(k.whyTitle)}</h2>
      <p class="sec-lead">${esc(k.why)}</p>
    </div>
  </div>
</section>
<section class="section inner phases" aria-labelledby="phases-title">
  <div class="wrap">
    <h2 id="phases-title" class="h2 inner-h">${esc(k.phasesTitle)}</h2>
    <ol class="phase-list" data-rv data-stagger>${k.phases.map(([h, d, p]) => `<li><span class="phase-days">${esc(d)}</span><h3>${esc(h)}</h3><p>${esc(p)}</p></li>`).join('')}</ol>
  </div>
</section>
<section class="section inner" aria-labelledby="ft-title">
  <div class="wrap">
    <h2 id="ft-title" class="h2 inner-h">${esc(k.topicsTitle)}</h2>
    ${topicList(t)}
    <a class="text-link" href="${ctx.prefix}program.html">${esc(k.link)}${icon('arrow')}</a>
  </div>
</section>`;
};
