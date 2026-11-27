import { esc } from '../i18n.mjs';
import { TARGET, timeLeft, pad2 } from '../js/lib/countdown.mjs';

export function countdown(t, ctx) {
  const left = timeLeft(TARGET, Date.now());
  const ticks = Array.from({ length: 60 }, (_, i) =>
    `<line x1="100" y1="8" x2="100" y2="${i % 5 === 0 ? 22 : 17}" transform="rotate(${i * 6} 100 100)"${i < left.s ? ' class="on"' : ''}/>`).join('');
  const unit = (k, val) => `<div class="cd-unit"><dt>${esc(t(`countdown.${k}`))}</dt><dd data-cd="${k}">${k === 'd' ? val : pad2(val)}</dd></div>`;
  return `<section class="section countdown" data-module="countdown" aria-labelledby="cd-title"
  data-live="${esc(t('countdown.live'))}" data-started="${esc(t('countdown.started'))}">
  <div class="wrap cd-grid">
    <div class="cd-ring" data-rv>
      <svg viewBox="0 0 200 200" aria-hidden="true"><g class="cd-ticks">${ticks}</g></svg>
      <div class="cd-center"><span class="cd-days" data-cd="d2">${left.d}</span><span class="cd-days-label">${esc(t('countdown.d'))}</span></div>
    </div>
    <div class="cd-copy" data-rv>
      <h2 id="cd-title" class="h2">${esc(t('countdown.title'))}</h2>
      <dl class="cd-units">${unit('d', left.d)}${unit('h', left.h)}${unit('m', left.m)}${unit('s', left.s)}</dl>
      <p class="cd-when">${esc(t('countdown.when'))}</p>
      <p class="cd-where">${esc(t('countdown.where'))}</p>
      <a class="btn btn-primary" href="${esc(t('site.registerUrl'))}" data-soon>${esc(t('chrome.register'))}</a>
      <p class="sr-only" aria-live="polite" data-cd-live></p>
    </div>
  </div>
</section>`;
}
