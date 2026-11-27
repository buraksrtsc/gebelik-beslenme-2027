import { esc } from '../i18n.mjs';
import { icon } from '../icons.mjs';
import { STAGES } from '../js/lib/journey.mjs';

// Signature moment 2: the 40-week journey. Steps carry the real content;
// the sticky scene is a visual echo of the active step (aria-hidden).
export function journey(t, ctx) {
  const topics = t('topics');
  const tri = t('journey.tri');
  const fill = (s, k, v) => s.replace(`{${k}}`, v);
  const steps = STAGES.map((st, i) => {
    const tp = topics[i];
    const m = ctx.media(st.fruit);
    return `<li class="jr-step" data-i="${i}">
        <div class="jr-step-head">
          <span class="jr-ic">${icon(tp.icon)}</span>
          <span class="jr-week">${esc(fill(t('journey.week'), 'w', st.week))}</span>
        </div>
        <h3>${esc(tp.title)}</h3>
        <p>${esc(tp.text)}</p>
        <p class="jr-size"><img src="${m.src}" alt="" width="40" height="40" loading="lazy" decoding="async">${esc(fill(t('journey.size'), 'f', m.alt))}</p>
      </li>`;
  }).join('\n      ');
  const fruits = STAGES.map((st, i) => {
    const m = ctx.media(st.fruit);
    const k = (0.34 + 0.66 * i / (STAGES.length - 1)).toFixed(3);
    return `<img class="jr-fruit" src="${m.src}" alt="" width="240" height="240" style="--k:${k}" data-i="${i}" data-name="${esc(m.alt)}" decoding="async">`;
  }).join('');
  const segs = tri.map((x, i) => `<div class="jr-seg" data-t="${i + 1}"><span class="jr-seg-bar"><i></i></span><span class="jr-seg-label">${esc(x)}</span></div>`).join('');
  return `<section id="yolculuk" class="journey" aria-labelledby="journey-title">
  <div class="wrap">
    <header class="jr-head" data-rv>
      <h2 id="journey-title" class="h2">${esc(t('journey.title'))}</h2>
      <p class="jr-lead">${esc(t('journey.lead'))}</p>
    </header>
    <div class="jr-grid" data-module="journey">
      <div class="jr-scene" aria-hidden="true">
        <div class="jr-card">
          <div class="jr-count"><span class="jr-count-label">${esc(t('journey.weekLabel'))}</span><span class="jr-count-num" data-week>4</span></div>
          <div class="jr-stage">${fruits}</div>
          <p class="jr-now"><span class="jr-now-label">${esc(t('journey.sizeLabel'))}</span><span data-fruit>${esc(ctx.media(STAGES[0].fruit).alt)}</span></p>
          <p class="jr-topic" data-topic>${esc(topics[0].title)}</p>
          <div class="jr-tri">${segs}</div>
        </div>
      </div>
      <ol class="jr-steps">
      ${steps}
      </ol>
    </div>
  </div>
</section>`;
}
