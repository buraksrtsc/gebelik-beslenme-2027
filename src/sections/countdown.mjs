import { esc } from '../i18n.mjs';
import { icon } from '../icons.mjs';
import { TARGET, timeLeft, pad2 } from '../js/lib/countdown.mjs';

// Compact countdown card in the hero's lower right, over the wave band, with a register button at its end.
export function heroCountdown(t) {
  const left = timeLeft(TARGET, Date.now());
  const unit = (k, val) => `<div class="cd-unit"><dt>${esc(t(`countdown.${k}`))}</dt><dd data-cd="${k}">${k === 'd' ? val : pad2(val)}</dd></div>`;
  return `<div class="hero-cd" data-module="countdown" role="group" aria-labelledby="cd-title"
    data-live="${esc(t('countdown.live'))}" data-started="${esc(t('countdown.started'))}">
    <div class="wrap hero-cd-in">
      <div class="hero-cd-card" data-enter style="--e:5">
        <p id="cd-title" class="cd-title">${esc(t('countdown.title'))}</p>
        <dl class="cd-units">${unit('d', left.d)}${unit('h', left.h)}${unit('m', left.m)}${unit('s', left.s)}</dl>
        <a class="cd-cta" href="${esc(t('site.registerUrl'))}" target="_blank" rel="noopener"><span>${esc(t('chrome.register'))}</span><span class="cd-cta-ic">${icon('arrow')}</span></a>
        <p class="sr-only" aria-live="polite" data-cd-live></p>
      </div>
    </div>
  </div>`;
}
