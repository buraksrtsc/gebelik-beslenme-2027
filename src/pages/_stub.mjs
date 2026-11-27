import { esc } from '../i18n.mjs';
export default (t, ctx) => `<section class="section page-stub"><div class="wrap"><h1>${esc(t(`pages.${ctx.pageId}.title`))}</h1></div></section>`;
