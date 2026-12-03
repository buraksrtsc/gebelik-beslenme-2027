import { esc } from '../i18n.mjs';
import { icon } from '../icons.mjs';
import { pageHero } from '../partials/page-hero.mjs';
import { tbaBlocks, mailLink } from '../partials/blocks.mjs';

// No fees, bank details or sponsorship terms here: everything is announced later.
export default (t) => {
  const k = t('inner.kayit');
  return `${pageHero({ t, title: t('pages.kayit-konaklama.title'), lead: k.lead })}
<section class="section inner">
  <div class="wrap">
    ${tbaBlocks(t, k.blocks)}
    <div class="cta-band" data-rv>
      <div><h2>${esc(k.ctaTitle)}</h2><p>${esc(k.ctaText)} ${mailLink(t)}</p></div>
      <a class="btn btn-primary" href="${esc(t('site.registerUrl'))}" target="_blank" rel="noopener">${esc(t('chrome.register'))}${icon('arrow')}</a>
    </div>
  </div>
</section>`;
};
