import { esc } from '../i18n.mjs';
import { icon } from '../icons.mjs';
import { heroCountdown } from './countdown.mjs';

const ORBIT = ['brokoli', 'havuc', 'ceviz', 'yumurta', 'nar', 'somon', 'avokado', 'limon'];

// Stylised Ankara line: low blocks, Atakule, Kocatepe domes and minarets, Anıtkabir colonnade.
const SKYLINE = `<svg class="hero-skyline" viewBox="0 0 1440 160" preserveAspectRatio="xMidYMax slice" aria-hidden="true">
  <path d="M0 160V128h60v-14h48v22h40v-30h56v18h44v26h52v-40h26v40h40V118h70v-12h40v24h36v-20h52v30h46v20Z"/>
  <path d="M296 160V52h8v108Z"/><ellipse cx="300" cy="44" rx="18" ry="13"/><path d="M298 31V6h4v25Z"/>
  <path d="M598 160v-34h44v-18h60v18h36v-26h48v60Z"/>
  <path d="M820 160v-40c0-34 32-54 60-54s60 20 60 54v40Z"/><path d="M846 160v-30c0-16 12-26 24-26v56Z"/><path d="M890 104c12 0 24 10 24 26v30h-24Z"/>
  <path d="M800 160V46l3-12 3 12v114Z"/><path d="M836 160V58l3-12 3 12v102Z"/><path d="M918 160V58l3-12 3 12v102Z"/><path d="M954 160V46l3-12 3 12v114Z"/>
  <path d="M1000 160v-22h50v-14h44v36Z"/>
  <path d="M1110 160v-14h200v14Z"/><path d="M1124 146v-36h172v36Z"/><path d="M1118 110h184v-8h-184Z"/>
  <path d="M1320 160v-26h52v-18h68v44Z"/>
</svg>`;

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
  <svg class="hero-waves" viewBox="0 0 1440 900" preserveAspectRatio="none" aria-hidden="true">
    <path d="M-40 640 C 260 520, 520 760, 820 620 S 1300 480, 1500 600"/>
    <path d="M-40 700 C 280 600, 560 820, 860 690 S 1320 560, 1500 680"/>
  </svg>
  <div class="wrap hero-grid">
    <div class="hero-copy">
      <h1 id="hero-title" class="hero-title" data-enter style="--e:0"><span class="hero-eyebrow">${esc(t('hero.eyebrow'))}</span> ${esc(t('hero.title'))}</h1>
      <p class="hero-concept" data-enter style="--e:1">${icon('leaf')}<span>${esc(t('hero.concept'))}</span></p>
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
  ${SKYLINE}
  ${heroCountdown(t)}
</section>`;
}
