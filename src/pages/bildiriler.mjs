import { esc } from '../i18n.mjs';
import { icon } from '../icons.mjs';
import { pageHero } from '../partials/page-hero.mjs';
import { tbaBlocks } from '../partials/blocks.mjs';

export default (t) => {
  const b = t('inner.bildiriler');
  return `${pageHero({ t, title: t('pages.bildiriler.title'), lead: b.lead })}
<section class="section inner">
  <div class="wrap">
    ${tbaBlocks(t, b.blocks)}
    <div class="cta-band" data-rv>
      <div><h2>${esc(b.contact)}</h2><p>${esc(t('secretariat.company'))}</p></div>
      <a class="btn btn-ghost" href="mailto:${esc(t('secretariat.email'))}">${icon('mail')}${esc(t('secretariat.email'))}</a>
    </div>
  </div>
</section>`;
};
