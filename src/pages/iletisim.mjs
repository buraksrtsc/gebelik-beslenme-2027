import { esc } from '../i18n.mjs';
import { icon } from '../icons.mjs';
import { pageHero } from '../partials/page-hero.mjs';

const field = (id, label, { type = 'text', required = false, area = false, auto = '' } = {}) => {
  const attrs = `id="cf-${id}" name="${id}"${required ? ' required aria-required="true"' : ''} aria-describedby="cf-${id}-err"${auto ? ` autocomplete="${auto}"` : ''}`;
  return `<div class="field${area ? ' field-wide' : ''}">
        <label for="cf-${id}">${esc(label)}${required ? ' <span aria-hidden="true">*</span>' : ''}</label>
        ${area ? `<textarea ${attrs} rows="5"></textarea>` : `<input type="${type}" ${attrs}>`}
        <p class="field-err" id="cf-${id}-err"></p>
      </div>`;
};

// The form validates but never sends: it points people to the secretariat e-mail until a backend exists.
export default (t) => {
  const c = t('inner.iletisim');
  const email = t('secretariat.email');
  return `${pageHero({ t, title: t('pages.iletisim.title'), lead: c.lead })}
<section class="section inner" data-module="contact">
  <div class="wrap contact-grid">
    <div class="contact-side">
      <div class="facts-card" data-rv>
        <h2>${esc(t('secretariat.label'))}</h2>
        <p class="footer-company">${esc(t('secretariat.company'))}</p>
        <p class="contact-line">${icon('pin')}<span>${esc(t('secretariat.address'))}</span></p>
        <p class="contact-line">${icon('mail')}<a href="mailto:${esc(email)}">${esc(email)}</a></p>
        <button type="button" class="btn btn-soft btn-sm" data-copy="${esc(email)}" data-copied="${esc(c.copied)}">${esc(c.copy)}</button>
      </div>
      <iframe class="contact-map" title="${esc(c.mapTitle)}" loading="lazy" referrerpolicy="no-referrer"
        src="https://www.openstreetmap.org/export/embed.html?bbox=32.70%2C39.86%2C32.98%2C39.98&amp;layer=mapnik"></iframe>
    </div>
    <form class="contact-form facts-card" novalidate data-rv aria-labelledby="cf-title" data-inactive="${esc(c.inactive.replace('{email}', email))}">
      <h2 id="cf-title">${esc(c.formTitle)}</h2>
      <p class="form-summary" role="alert" data-summary="${esc(c.errSummary)}"></p>
      <div class="field-grid">
      ${field('name', c.name, { required: true, auto: 'name' })}
      ${field('email', c.email, { type: 'email', required: true, auto: 'email' })}
      ${field('subject', c.subject, { area: false })}
      ${field('message', c.message, { required: true, area: true })}
      </div>
      <button type="submit" class="btn btn-primary">${esc(c.send)}${icon('arrow')}</button>
      <p class="form-status" role="status" aria-live="polite"></p>
    </form>
  </div>
</section>`;
};
