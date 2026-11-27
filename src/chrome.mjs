import { esc } from './i18n.mjs';
import { sprite, icon } from './icons.mjs';

const NAV = ['davet', 'kurullar', 'program', 'genel-bilgiler', 'kayit-konaklama', 'bildiriler', 'iletisim'];

// In the header bar the last word of a multi-word label sits in its own span, so the
// label can break onto two lines when the bar runs short of room.
const twoLine = (s) => {
  const i = s.lastIndexOf(' ');
  return i < 0 ? esc(s) : `${esc(s.slice(0, i))} <span class="nl-2">${esc(s.slice(i + 1))}</span>`;
};

function navLinks(t, ctx, cls) {
  return NAV.map((id) => {
    const cur = ctx.pageId === id ? ' aria-current="page"' : '';
    const label = t(`pages.${id}.nav`);
    return `<li><a class="${cls}" href="${id}.html"${cur}>${cls === 'nav-link' ? twoLine(label) : esc(label)}</a></li>`;
  }).join('');
}

function homeLink(t, ctx, cls) {
  const cur = ctx.pageId === 'index' ? ' aria-current="page"' : '';
  const label = esc(t('chrome.homeNav'));
  return cls === 'nav-link'
    ? `<li><a class="nav-link nav-home" href="index.html"${cur}>${icon('home')}<span class="sr-only">${label}</span></a></li>`
    : `<li><a class="${cls}" href="index.html"${cur}>${label}</a></li>`;
}

function brand(t, ctx) {
  return `<a class="brand" href="index.html" aria-label="${esc(t('site.name'))}, ${esc(t('chrome.home'))}">
  <img class="brand-mark" src="${ctx.prefix}media/emblem-160.webp" width="160" height="157" alt="">
  <span class="brand-text"><span class="brand-top">${esc(t('site.brandTop'))}</span><span class="brand-bottom">${esc(t('site.brandBottom'))}</span></span>
</a>`;
}

function langSwitch(t, ctx, cls = '') {
  const other = ctx.lang === 'tr' ? 'en' : 'tr';
  return `<a class="lang ${cls}" href="${ctx.altHref}" hreflang="${other}" lang="${other}" aria-label="${esc(t('site.otherLangLabel'))}">${icon('globe')}<span>${esc(t('site.otherLang'))}</span></a>`;
}

export function header(t, ctx) {
  const firstCur = ctx.pageId === 'ilk-1000-gun' ? ' aria-current="page"' : '';
  return `${sprite()}
<div class="toast" role="status" aria-live="polite" data-soon-msg="${esc(t('hero.soon'))}"></div>
<a class="skip" href="#main">${esc(t('chrome.skip'))}</a>
<header id="header" class="header">
  <div id="progress" class="progress" aria-hidden="true"></div>
  <div class="header-in wrap">
    ${brand(t, ctx)}
    <nav class="nav" aria-label="${esc(t('chrome.nav'))}"><ul>${homeLink(t, ctx, 'nav-link')}${navLinks(t, ctx, 'nav-link')}</ul></nav>
    <div class="header-actions">
      <a class="btn btn-soft btn-sm first1000" href="ilk-1000-gun.html"${firstCur}>${icon('leaf')}<span>${esc(t('chrome.first1000'))}</span></a>
      ${langSwitch(t, ctx)}
      <a class="btn btn-primary btn-sm register" href="${esc(t('site.registerUrl'))}" data-soon>${esc(t('chrome.register'))}</a>
      <button class="burger" type="button" data-menu-toggle aria-controls="menu" aria-expanded="false" aria-label="${esc(t('chrome.menuOpen'))}" data-open="${esc(t('chrome.menuOpen'))}" data-close="${esc(t('chrome.menuClose'))}"><span></span><span></span></button>
    </div>
  </div>
</header>
<div id="menu" class="menu" aria-label="${esc(t('chrome.menu'))}">
  <nav class="menu-in wrap" aria-label="${esc(t('chrome.nav'))}">
    <ul class="menu-list">${homeLink(t, ctx, 'menu-link')}${navLinks(t, ctx, 'menu-link')}<li><a class="menu-link" href="ilk-1000-gun.html">${esc(t('chrome.first1000'))}</a></li></ul>
    <div class="menu-foot">
      <a class="btn btn-primary" href="${esc(t('site.registerUrl'))}" data-soon>${esc(t('chrome.register'))}</a>
      ${langSwitch(t, ctx, 'lang-lg')}
    </div>
  </nav>
</div>`;
}

const WAVES = [
  'M-20 120 C 180 40, 360 200, 600 110 S 1000 30, 1220 120 S 1400 170, 1460 140',
  'M-20 160 C 220 90, 420 230, 640 150 S 1020 80, 1240 160 S 1420 200, 1460 180',
  'M-20 200 C 240 150, 470 260, 700 190 S 1060 130, 1260 200 S 1430 230, 1460 220',
];

export function footer(t, ctx) {
  const s = (k) => esc(t(`secretariat.${k}`));
  return `<footer class="footer">
  <svg class="footer-waves" viewBox="0 0 1440 260" preserveAspectRatio="none" aria-hidden="true">
    ${WAVES.map((d, i) => `<path class="w${i}" d="${d}"/>`).join('')}
  </svg>
  <div class="footer-in wrap">
    <div class="footer-brand">
      ${brand(t, ctx)}
      <p class="footer-slogan">${esc(t('chrome.slogan'))}</p>
    </div>
    <div class="footer-col">
      <h2 class="footer-h">${esc(t('chrome.footerWhen'))}</h2>
      <p class="footer-line">${icon('calendar')}<span>${esc(t('site.dates'))}</span></p>
      <p class="footer-line">${icon('pin')}<span>${esc(t('site.city'))}</span></p>
    </div>
    <nav class="footer-col" aria-label="${esc(t('chrome.footerNav'))}">
      <h2 class="footer-h">${esc(t('chrome.footerNav'))}</h2>
      <ul class="footer-nav"><li><a href="ilk-1000-gun.html">${esc(t('chrome.first1000'))}</a></li>${navLinks(t, ctx, '')}</ul>
    </nav>
    <div class="footer-col">
      <h2 class="footer-h">${s('label')}</h2>
      <p class="footer-company">${s('company')}</p>
      <p class="footer-line">${icon('pin')}<span>${s('address')}</span></p>
      <p class="footer-line">${icon('mail')}<a href="mailto:${s('email')}" aria-label="${esc(t('chrome.email'))}: ${s('email')}">${s('email')}</a></p>
    </div>
  </div>
  <div class="footer-base wrap"><p>© 2027 ${esc(t('site.name'))}. ${esc(t('chrome.rights'))}</p>${langSwitch(t, ctx)}</div>
</footer>`;
}
