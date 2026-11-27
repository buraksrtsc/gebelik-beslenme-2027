import { esc } from '../i18n.mjs';
import { icon } from '../icons.mjs';
import { heroCountdown } from './countdown.mjs';

const ORBIT = ['brokoli', 'havuc', 'ceviz', 'yumurta', 'nar', 'somon', 'avokado', 'limon'];

// Lower band: the Ankara panorama (Kocatepe, Atakule) fades up into the page; four wave planes in the
// cover-wave colours sweep from the lower left up to the right edge and carry the countdown card.
function scape(m, prefix) {
  const srcset = m.srcset.split(', ').map((x) => prefix + x).join(', ');
  return `<div class="hero-scape" aria-hidden="true" data-enter style="--e:5">
    <div class="hs-photo"><img class="hs-city" src="${m.src}" srcset="${srcset}" sizes="(max-width: 767px) 100vw, 70vw" width="${m.w}" height="${m.h}" alt="" decoding="async" fetchpriority="low"></div>
    <svg class="hs-waves" viewBox="0 0 1440 420" preserveAspectRatio="none">
      <defs>
        <linearGradient id="hsSheen" x1="0" y1="1" x2="1" y2="0"><stop offset="0" stop-color="#fefffe" stop-opacity="0"/><stop offset=".4" stop-color="#fefffe" stop-opacity=".9"/><stop offset="1" stop-color="#eef4f4"/></linearGradient>
        <linearGradient id="hsMint" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#c4d6d7" stop-opacity=".25"/><stop offset=".55" stop-color="#c4d6d7" stop-opacity=".9"/><stop offset="1" stop-color="#9fbfcc"/></linearGradient>
        <linearGradient id="hsSteel" x1="0" y1="0" x2="1" y2=".6"><stop offset="0" stop-color="#72a4c1" stop-opacity=".3"/><stop offset=".5" stop-color="#72a4c1" stop-opacity=".92"/><stop offset="1" stop-color="#0952b2"/></linearGradient>
        <linearGradient id="hsDeep" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#0952b2" stop-opacity=".55"/><stop offset=".55" stop-color="#0952b2"/><stop offset="1" stop-color="#061e6b"/></linearGradient>
      </defs>
      <path class="hw hw-1" fill="url(#hsSheen)" d="M340 420C520 230 740 120 990 70C1160 36 1320 24 1440 18V420Z"/>
      <path class="hw hw-2" fill="url(#hsMint)" d="M470 420C660 270 860 170 1070 126C1220 96 1350 88 1440 88V420Z"/>
      <path class="hw hw-3" fill="url(#hsSteel)" d="M610 420C790 300 970 222 1150 186C1270 162 1370 156 1440 158V420Z"/>
      <path class="hw hw-4" fill="url(#hsDeep)" d="M760 420C920 330 1080 274 1230 250C1320 236 1390 234 1440 236V420Z"/>
    </svg>
  </div>`;
}

export function hero(t, ctx) {
  const v = ctx.media('heroVideo');
  const disc = v.placeholder
    ? `<img class="hero-media" src="${v.poster}" alt="" width="1920" height="1080">`
    : `<video class="hero-media" muted playsinline preload="metadata" poster="${v.poster}" data-hero-video><source src="${v.src}" type="video/mp4"></video>`;
  const chips = ORBIT.map((k, i) => {
    const m = ctx.media(k);
    return `<li style="--i:${i}"><img src="${m.src}" alt="" width="120" height="120" loading="lazy"></li>`;
  }).join('');
  return `<section class="hero" data-module="hero-video" aria-labelledby="hero-title">
  <div class="wrap hero-grid">
    <div class="hero-copy">
      <h1 id="hero-title" class="hero-title" data-enter style="--e:0"><span class="hero-eyebrow">${esc(t('hero.eyebrow'))}</span> ${esc(t('hero.title'))}</h1>
      <p class="hero-lead" data-enter style="--e:2">${esc(t('hero.lead'))}</p>
      <ul class="hero-meta" data-enter style="--e:3">
        <li>${icon('calendar')}<span>${esc(t('site.dates'))}</span></li>
        <li>${icon('pin')}<span>${esc(t('site.city'))}</span></li>
      </ul>
      <div class="hero-cta" data-enter style="--e:4">
        <a class="btn btn-primary" href="${esc(t('site.registerUrl'))}" data-soon>${esc(t('chrome.register'))}${icon('arrow')}</a>
        <a class="btn btn-ghost" href="program.html">${esc(t('hero.program'))}</a>
      </div>
    </div>
    <div class="hero-visual" data-enter style="--e:1">
      <ul class="hero-orbit" aria-hidden="true">${chips}</ul>
      <div class="hero-disc">${disc}</div>
    </div>
  </div>
  ${scape(ctx.media('heroCity'), ctx.prefix)}
  ${heroCountdown(t)}
</section>`;
}
