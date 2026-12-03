import { esc } from '../i18n.mjs';
import { icon } from '../icons.mjs';
import { pageHero } from '../partials/page-hero.mjs';

export default (t, ctx) => {
  const d = t('inner.davet');
  const [salute, ...paras] = d.letter;
  return `${pageHero({ t, title: t('pages.davet.title'), lead: d.lead })}
<section class="section inner" aria-label="${esc(t('pages.davet.title'))}">
  <div class="wrap letter-grid">
    <div class="letter" data-rv>
      <p>${esc(salute)}</p>
      ${paras.map((p) => `<p>${esc(p)}</p>`).join('\n      ')}
      <p class="letter-sign"><span>${esc(d.closing)}</span><strong>${esc(d.signer)}</strong><span>${esc(d.signerOrg)}</span></p>
    </div>
    <aside class="facts-card" data-rv aria-labelledby="facts-title">
      <h2 id="facts-title">${esc(d.factsTitle)}</h2>
      <dl class="facts">${d.facts.map(([k, v]) => `<div><dt>${esc(k)}</dt><dd>${esc(v)}</dd></div>`).join('')}</dl>
      <a class="btn btn-primary" href="${esc(t('site.registerUrl'))}" target="_blank" rel="noopener">${esc(t('chrome.register'))}${icon('arrow')}</a>
      <a class="text-link" href="program.html">${esc(d.program)}${icon('arrow')}</a>
    </aside>
  </div>
</section>`;
};
