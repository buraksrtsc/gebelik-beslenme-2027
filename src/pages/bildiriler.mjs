import { esc } from '../i18n.mjs';
import { icon } from '../icons.mjs';
import { pageHero } from '../partials/page-hero.mjs';

// Abstract submission: the numbered rules, how abstracts are reviewed, and the digital poster specs.
export default (t) => {
  const b = t('inner.bildiriler');
  return `${pageHero({ t, title: t('pages.bildiriler.title'), lead: b.lead })}
<section class="section inner abs" aria-labelledby="abs-rules">
  <div class="wrap abs-grid">
    <h2 id="abs-rules" class="h2 abs-h" data-rv>${esc(b.rulesTitle)}</h2>
    <ol class="rule-list" data-rv data-stagger>${b.rules.map((r) => `<li><p>${esc(r)}</p></li>`).join('')}</ol>
  </div>
</section>
<section class="section abs abs-review" aria-labelledby="abs-review">
  <div class="wrap abs-grid">
    <h2 id="abs-review" class="h2 abs-h" data-rv>${esc(b.reviewTitle)}</h2>
    <ul class="check-list" data-rv data-stagger>${b.review.map((r) => `<li><p>${esc(r)}</p></li>`).join('')}</ul>
  </div>
</section>
<section class="section inner abs" aria-labelledby="abs-tech">
  <div class="wrap abs-grid">
    <div class="abs-h" data-rv>
      <h2 id="abs-tech" class="h2">${esc(b.techTitle)}</h2>
      <p class="abs-lead">${esc(b.techLead)}</p>
    </div>
    <div class="tech" data-rv>
      <div class="poster-frame" aria-hidden="true"><span>9:16</span></div>
      <div class="tech-body">
        <dl class="spec-tiles">${b.specs.map(([v, k]) => `<div><dt>${esc(k)}</dt><dd>${esc(v)}</dd></div>`).join('')}</dl>
        <ul class="note-list">${b.techNotes.map((n) => `<li>${esc(n)}</li>`).join('')}</ul>
      </div>
    </div>
  </div>
</section>
<section class="section inner">
  <div class="wrap">
    <div class="cta-band" data-rv>
      <div><h2>${esc(b.contact)}</h2><p>${esc(t('secretariat.company'))}</p></div>
      <a class="btn btn-ghost" href="mailto:${esc(t('secretariat.email'))}">${icon('mail')}${esc(t('secretariat.email'))}</a>
    </div>
  </div>
</section>`;
};
