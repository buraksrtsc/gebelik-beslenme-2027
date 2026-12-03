import { esc } from '../i18n.mjs';
import { icon } from '../icons.mjs';

const head = (id, t, key, extra = '') => `<header class="sec-head" data-rv>
      <h2 id="${id}" class="h2">${esc(t(`${key}.title`))}</h2>
      <p class="sec-lead">${esc(t(`${key}.lead`))}</p>${extra}
    </header>`;

export function topicsGrid(t, ctx) {
  const cards = t('topics').map((tp) => `<li class="topic-card"><span class="topic-ic">${icon(tp.icon)}</span><h3>${esc(tp.title)}</h3><p>${esc(tp.text)}</p></li>`).join('');
  return `<section id="konular" class="section topics" aria-labelledby="topics-title">
  <div class="wrap">
    ${head('topics-title', t, 'topicsGrid')}
    <ul class="topic-grid" data-rv data-stagger>${cards}</ul>
    <a class="text-link" href="program.html">${esc(t('topicsGrid.link'))}${icon('arrow')}</a>
  </div>
</section>`;
}

export function committees(t, ctx) {
  const cards = t('committees.items').map((c) => `<li><a class="cmt-card" href="kurullar.html#${c.id}">
        <h3>${esc(c.title)}</h3>${icon('arrow')}</a></li>`).join('');
  return `<section id="kurullar" class="section committees" aria-labelledby="cmt-title">
  <div class="wrap">
    ${head('cmt-title', t, 'committees')}
    <ul class="cmt-grid" data-rv data-stagger>${cards}</ul>
  </div>
</section>`;
}

export function dates(t, ctx) {
  // Only dates that are known are shown; until a second date is set the section stays out (the congress date is in the hero).
  const known = t('dates.items').filter((d) => d.value);
  if (known.length < 2) return '';
  const items = known.map((d) => `<li class="fixed"><span class="date-label">${esc(d.label)}</span><span class="date-value">${esc(d.value)}</span></li>`).join('');
  return `<section id="tarihler" class="section dates" aria-labelledby="dates-title">
  <div class="wrap dates-grid">
    ${head('dates-title', t, 'dates', `
      <div class="dates-cta">
        <a class="btn btn-primary" href="${esc(t('site.registerUrl'))}" target="_blank" rel="noopener">${esc(t('chrome.register'))}${icon('arrow')}</a>
        <a class="btn btn-ghost" href="bildiriler.html">${esc(t('dates.abstracts'))}</a>
      </div>`)}
    <ol class="date-list" data-rv data-stagger>${items}</ol>
  </div>
</section>`;
}

export function sponsorsSection(t, ctx) {
  const tiers = ctx.sponsors.tiers || [];
  const body = tiers.length
    ? tiers.map((tier) => `<div class="sp-tier">
      <h3>${esc(tier.name[ctx.lang])}</h3>
      <ul class="sp-grid">${tier.items.map((s) => {
        const img = `<img src="${ctx.prefix}${esc(s.logo)}" alt="${esc(s.name)}" loading="lazy" decoding="async">`;
        return `<li>${s.url ? `<a href="${esc(s.url)}" target="_blank" rel="noopener">${img}</a>` : img}</li>`;
      }).join('')}</ul>
    </div>`).join('')
    : `<p class="sp-soon">${esc(t('sponsors.soon'))}</p>`;
  return `<section id="sponsorlar" class="section sponsors" aria-labelledby="sp-title">
  <div class="wrap">
    ${head('sp-title', t, 'sponsors')}
    <div data-rv>${body}</div>
  </div>
</section>`;
}

export function city(t, ctx) {
  const m = ctx.media('ankara');
  return `<section id="mekan" class="city" aria-labelledby="city-title">
  <div class="wrap">
    <figure class="city-fig" data-module="city">
      <img src="${m.src}" alt="${esc(m.alt)}" width="${m.w}" height="${m.h}" loading="lazy" decoding="async">
    </figure>
    <div class="city-card" data-rv>
      <h2 id="city-title" class="h2">${esc(t('city.title'))}</h2>
      <dl class="city-dl"><dt>${esc(t('city.venueLabel'))}</dt><dd><strong>${esc(t('city.city'))}</strong></dd></dl>
      <a class="text-link" href="genel-bilgiler.html">${esc(t('city.link'))}${icon('arrow')}</a>
    </div>
  </div>
</section>`;
}
