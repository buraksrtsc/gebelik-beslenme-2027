#!/usr/bin/env node
// End-to-end check with headless Chrome over the DevTools protocol (no dependencies; Node 22+).
//   npm run dev            (serves dist/ on :4321)
//   node tests/e2e/check.mjs [--url http://localhost:4321] [--no-shots]
// Checks every page × {tr, en} × {360, 768, 1280}: no console errors, no horizontal overflow, no broken images.
// Then reduced motion on the homepage, and keyboard paths (skip link, menu + Esc, language switch, form order).
import { spawn } from 'node:child_process';
import { mkdtempSync, mkdirSync, readFileSync, writeFileSync, existsSync, rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { setTimeout as sleep } from 'node:timers/promises';

const args = process.argv.slice(2);
const BASE = (args.includes('--url') ? args[args.indexOf('--url') + 1] : 'http://localhost:4321').replace(/\/$/, '');
const SHOTS = !args.includes('--no-shots');
const FOCUS = args.includes('--review-only'); // only section 4
const SHOT_DIR = fileURLToPath(new URL('../../docs/screens/', import.meta.url));
const PAGES = ['index', 'davet', 'kurullar', 'program', 'genel-bilgiler', 'kayit-konaklama', 'bildiriler', 'iletisim'];
const WIDTHS = [360, 768, 1280];
const CHROME = ['/Applications/Google Chrome.app/Contents/MacOS/Google Chrome', '/usr/bin/google-chrome', '/usr/bin/chromium'].find(existsSync);

const results = [];
const record = (name, ok, detail = '') => { results.push({ name, ok, detail }); console.log(`${ok ? '✔' : '✖'} ${name}${detail ? ` — ${detail}` : ''}`); };

// ---- Chrome + CDP ----
const profile = mkdtempSync(join(tmpdir(), 'gebes-e2e-'));
const chrome = spawn(CHROME, ['--headless=new', '--remote-debugging-port=0', `--user-data-dir=${profile}`, '--no-first-run', '--hide-scrollbars', 'about:blank'], { stdio: 'ignore' });
let port;
for (let i = 0; i < 100 && !port; i++) { await sleep(100); try { port = readFileSync(join(profile, 'DevToolsActivePort'), 'utf8').split('\n')[0]; } catch {} }
if (!port) throw new Error('Chrome did not start');
const { webSocketDebuggerUrl } = await (await fetch(`http://127.0.0.1:${port}/json/version`)).json();
const ws = new WebSocket(webSocketDebuggerUrl);
await new Promise((r) => ws.addEventListener('open', r, { once: true }));
let seq = 0; const pending = new Map(); const listeners = new Set();
ws.addEventListener('message', ({ data }) => {
  const m = JSON.parse(data);
  if (m.id && pending.has(m.id)) { const { res, rej } = pending.get(m.id); pending.delete(m.id); m.error ? rej(new Error(m.error.message)) : res(m.result); }
  else listeners.forEach((fn) => fn(m));
});
const send = (method, params = {}, sessionId) => new Promise((res, rej) => { const id = ++seq; pending.set(id, { res, rej }); ws.send(JSON.stringify({ id, method, params, sessionId })); });

const { targetId } = await send('Target.createTarget', { url: 'about:blank' });
const { sessionId: S } = await send('Target.attachToTarget', { targetId, flatten: true });
const cmd = (m, p) => send(m, p, S);
await Promise.all(['Page.enable', 'Runtime.enable', 'Log.enable'].map((m) => cmd(m)));

let errors = [];
listeners.add((m) => {
  if (m.sessionId !== S) return;
  if (m.method === 'Runtime.exceptionThrown') errors.push(m.params.exceptionDetails.exception?.description || m.params.exceptionDetails.text);
  if (m.method === 'Runtime.consoleAPICalled' && m.params.type === 'error') errors.push(m.params.args.map((a) => a.value ?? a.description).join(' '));
  if (m.method === 'Log.entryAdded' && m.params.entry.level === 'error') errors.push(`${m.params.entry.text} ${m.params.entry.url || ''}`);
});
const evalJs = async (expression) => {
  const r = await cmd('Runtime.evaluate', { expression, awaitPromise: true, returnByValue: true });
  if (r.exceptionDetails) throw new Error(r.exceptionDetails.exception?.description || r.exceptionDetails.text);
  return r.result.value;
};
async function open(url, width, { reduced = false } = {}) {
  await cmd('Emulation.setDeviceMetricsOverride', { width, height: width < 768 ? 780 : 900, deviceScaleFactor: 1, mobile: width < 768 });
  await cmd('Emulation.setEmulatedMedia', { features: [{ name: 'prefers-reduced-motion', value: reduced ? 'reduce' : 'no-preference' }] });
  errors = [];
  const loaded = new Promise((r) => { const fn = (m) => { if (m.sessionId === S && m.method === 'Page.loadEventFired') { listeners.delete(fn); r(); } }; listeners.add(fn); });
  await cmd('Page.navigate', { url });
  await loaded;
  await evalJs('document.fonts.ready.then(() => 1)');
  await sleep(350);
}
const key = async (k, code, keyCode, shift = false) => {
  const modifiers = shift ? 8 : 0;
  const text = k === 'Enter' ? '\r' : undefined; // Enter needs its text to activate buttons
  await cmd('Input.dispatchKeyEvent', { type: text ? 'keyDown' : 'rawKeyDown', key: k, code, windowsVirtualKeyCode: keyCode, modifiers, text });
  await cmd('Input.dispatchKeyEvent', { type: 'keyUp', key: k, code, windowsVirtualKeyCode: keyCode, modifiers });
  await sleep(60);
};
const tab = (shift) => key('Tab', 'Tab', 9, shift);
const active = () => evalJs(`(() => { const a = document.activeElement; const cs = getComputedStyle(a);
  return { id: a.id, cls: a.className?.baseVal ?? a.className, tag: a.tagName, href: a.getAttribute('href'), text: a.textContent.trim().slice(0, 40),
    ring: cs.outlineStyle !== 'none' && parseFloat(cs.outlineWidth) > 0 || cs.boxShadow !== 'none' }; })()`);

try {
  // ---- 1. Every page × language × width ----
  if (SHOTS && !FOCUS) mkdirSync(SHOT_DIR, { recursive: true });
  if (!FOCUS) for (const lang of ['tr', 'en']) for (const id of PAGES) for (const w of WIDTHS) {
    const url = `${BASE}${lang === 'en' ? '/en' : ''}/${id}.html`;
    await open(url, w);
    if (SHOTS) {
      const { data } = await cmd('Page.captureScreenshot', { format: 'jpeg', quality: 62 });
      writeFileSync(join(SHOT_DIR, `${lang}-${id}-${w}.jpg`), Buffer.from(data, 'base64'));
    }
    // Walk the page so lazy images load, then measure.
    const m = await evalJs(`(async () => {
      for (let y = 0; y < document.documentElement.scrollHeight; y += innerHeight * .8) { scrollTo(0, y); await new Promise(r => setTimeout(r, 40)); }
      await new Promise(r => setTimeout(r, 400));
      const broken = [...document.images].filter(i => i.complete && i.naturalWidth === 0).map(i => i.getAttribute('src'));
      const res = { sw: document.documentElement.scrollWidth, iw: innerWidth, broken, h1: document.querySelectorAll('h1').length };
      scrollTo(0, 0); return res; })()`);
    const problems = [];
    if (m.sw > m.iw) problems.push(`overflow ${m.sw}>${m.iw}`);
    if (m.broken.length) problems.push(`broken images: ${m.broken.join(', ')}`);
    if (m.h1 !== 1) problems.push(`${m.h1} h1 elements`);
    if (errors.length) problems.push(`console: ${errors.slice(0, 3).join(' | ')}`);
    record(`${lang}/${id} @${w}`, !problems.length, problems.join('; '));
  }

  // ---- 2. Reduced motion: both signature moments show their end state ----
  if (!FOCUS) for (const [lang, w] of [['tr', 1280], ['en', 360]]) {
    await open(`${BASE}${lang === 'en' ? '/en' : ''}/index.html`, w, { reduced: true });
    const r = await evalJs(`(() => {
      const morph = document.querySelector('[data-module="plate-morph"]');
      const formed = !!morph?.querySelector('.formed');
      const scene = document.querySelector('.jr-scene');
      const sizes = [...document.querySelectorAll('.jr-size')].filter(e => getComputedStyle(e).display !== 'none').length;
      const steps = [...document.querySelectorAll('.jr-step')].filter(e => getComputedStyle(e).opacity === '1').length;
      const cityR = getComputedStyle(document.querySelector('[data-module="city"]')).getPropertyValue('--r').trim();
      return { formed, sceneHidden: !scene || getComputedStyle(scene).display === 'none', sizes, steps, cityR };
    })()`);
    const ok = r.formed && r.sceneHidden && r.sizes === 10 && r.steps === 10 && r.cityR === '90%';
    record(`reduced motion ${lang} @${w}: full silhouette, all 10 topics with sizes, city open`, ok, JSON.stringify(r));
  }

  // ---- 3. Keyboard ----
  if (!FOCUS) {
  await open(`${BASE}/index.html`, 1280);
  await tab();
  let a = await active();
  record('keyboard: first Tab reaches the skip link with a visible ring', a.href === '#main' && a.ring, JSON.stringify(a));
  const seen = [];
  for (let i = 0; i < 14; i++) { await tab(); seen.push(await active()); }
  const lang = seen.find((x) => (x.cls || '').includes('lang'));
  record('keyboard: header links and language switch are reachable with visible focus', !!lang && seen.every((x) => x.ring), seen.map((x) => x.text || x.cls).join(' › '));

  await open(`${BASE}/index.html`, 360);
  await evalJs(`document.querySelector('[data-menu-toggle]').focus()`);
  await key('Enter', 'Enter', 13);
  const opened = await evalJs(`({ open: document.documentElement.classList.contains('menu-open'), inMenu: !!document.activeElement.closest('#menu') })`);
  for (let i = 0; i < 20; i++) await tab();
  const trapped = await evalJs(`!!document.activeElement.closest('#menu, [data-menu-toggle]')`);
  await key('Escape', 'Escape', 27);
  const closed = await evalJs(`({ open: document.documentElement.classList.contains('menu-open'), back: document.activeElement.matches('[data-menu-toggle]') })`);
  record('keyboard: mobile menu opens on Enter, keeps focus inside, Esc closes and returns focus', opened.open && opened.inMenu && trapped && !closed.open && closed.back, JSON.stringify({ opened, trapped, closed }));

  await open(`${BASE}/iletisim.html`, 1280);
  await evalJs(`document.querySelector('[data-copy]').focus()`);
  const order = [];
  for (let i = 0; i < 6; i++) { await tab(); const x = await active(); order.push(x.id || x.tag); }
  const want = ['cf-name', 'cf-email', 'cf-subject', 'cf-message', 'BUTTON'];
  const formOrder = want.every((id, i) => order.filter((o) => want.includes(o))[i] === id);
  record('keyboard: contact form tab order is name › e-mail › subject › message › send', formOrder, order.join(' › '));
  await evalJs(`document.querySelector('.contact-form [type=submit]').focus()`);
  await key('Enter', 'Enter', 13);
  const sub = await evalJs(`({ summary: document.querySelector('.form-summary').textContent, focus: document.activeElement.id })`);
  record('keyboard: sending the empty form shows the summary and focuses the first invalid field', !!sub.summary && sub.focus === 'cf-name', JSON.stringify(sub));
  }

  // ---- 4. Final-review regressions ----
  // Reload in the middle of the 40-week journey lands on the same step.
  await open(`${BASE}/index.html`, 1280);
  const onStep = () => evalJs(`[...document.querySelectorAll('.jr-step')].findIndex(e => e.classList.contains('on'))`);
  await evalJs(`(() => { const s = document.querySelectorAll('.jr-step')[5]; scrollTo(0, s.getBoundingClientRect().top + scrollY - innerHeight / 2 + s.offsetHeight / 2); })()`);
  await sleep(500);
  const before = { step: await onStep(), y: await evalJs('scrollY') };
  const reloaded = new Promise((r) => { const fn = (m) => { if (m.sessionId === S && m.method === 'Page.loadEventFired') { listeners.delete(fn); r(); } }; listeners.add(fn); });
  await cmd('Page.reload');
  await reloaded; await sleep(900);
  const after = { step: await onStep(), y: await evalJs('scrollY') };
  record('reload mid-journey keeps the visitor on the same step', before.step === 5 && after.step === before.step && Math.abs(after.y - before.y) < 40, JSON.stringify({ before, after }));

  // After the opening time the countdown says so on screen, not only to screen readers.
  const { identifier } = await cmd('Page.addScriptToEvaluateOnNewDocument', { source: `{ const T = Date.parse('2027-12-03T10:00:00+03:00'); Date.now = () => T; }` });
  for (const lang of ['tr', 'en']) {
    await open(`${BASE}${lang === 'en' ? '/en' : ''}/index.html`, 1280);
    const cd = await evalJs(`(() => { const r = document.querySelector('.hero-cd'); const h = r.querySelector('#cd-title');
      return { title: h.textContent.trim(), started: r.dataset.started, units: getComputedStyle(r.querySelector('.cd-units')).display }; })()`);
    record(`countdown after the start shows the started message (${lang})`, cd.title === cd.started && cd.units === 'none', JSON.stringify(cd));
  }
  await cmd('Page.removeScriptToEvaluateOnNewDocument', { identifier });

  // Reduced motion: the pinned about section does not leave screens of dead scroll.
  await open(`${BASE}/index.html`, 1280, { reduced: true });
  const pin = await evalJs(`(() => { const p = document.querySelector('.morph-pin'), s = document.querySelector('.morph-sticky');
    return { pin: p.offsetHeight, sticky: s.offsetHeight, pos: getComputedStyle(s).position }; })()`);
  record('reduced motion: about section is not pinned (no dead scroll)', pin.pos !== 'sticky' && pin.pin <= pin.sticky + 2, JSON.stringify(pin));
  await new Promise((r) => setTimeout(r, 2200));
  const hv = await evalJs(`(() => { const v = document.querySelector('[data-hero-video]');
    return { paused: v.paused, t: v.currentTime, poster: v.getAttribute('poster') }; })()`);
  record('reduced motion: hero clip stays on its poster frame', hv.paused && hv.t === 0 && /hero-poster\.webp$/.test(hv.poster), JSON.stringify(hv));

  // Safari plays <video> only from servers that answer byte ranges; the dev server must too.
  const rr = await fetch(`${BASE}/media/hero/hero.mp4`, { headers: { Range: 'bytes=0-99' } });
  record('dev server answers video byte ranges (Safari playback)', rr.status === 206 && /^bytes 0-99\//.test(rr.headers.get('content-range') || '') && (await rr.arrayBuffer()).byteLength === 100, `${rr.status} ${rr.headers.get('content-range')}`);

  // Hero shape: an arch window (round top, near-square foot) that matches the 7:9 clip, food chips outside it, the countdown card below it.
  for (const w of [1200, 1440, 1920]) {
    await open(`${BASE}/index.html`, w, { reduced: true });
    const e = await evalJs(`(() => { const el = document.querySelector('.hero-disc'), d = el.getBoundingClientRect(), cs = getComputedStyle(el);
      const v = document.querySelector('.hero-visual').getBoundingClientRect(), c = document.querySelector('.hero-cd-card').getBoundingClientRect();
      const R = d.width / 2, cx = d.left + R, cy = d.top + R;
      const isIn = (x, y) => x > d.left && x < d.right && y > d.top && y < d.bottom && (y > cy || (x - cx) ** 2 + (y - cy) ** 2 < R * R);
      const inside = [...document.querySelectorAll('.hero-orbit li')].map(l => { const r = l.getBoundingClientRect();
        return isIn(r.left + r.width / 2, r.top + r.height / 2); }).filter(Boolean).length;
      return { ratio: +(d.width / d.height).toFixed(3), inside, gap: Math.round(c.top - v.bottom),
        top: Math.round(parseFloat(cs.borderTopLeftRadius) - R), foot: +(parseFloat(cs.borderBottomLeftRadius) / d.width).toFixed(2) }; })()`);
    record(`hero @${w}: arch window matching the 720×926 clip, chips outside, countdown below`,
      Math.abs(e.ratio - 720 / 926) < 0.02 && e.inside === 0 && e.gap >= 0 && Math.abs(e.top) <= 1 && e.foot > 0 && e.foot < 0.2, JSON.stringify(e));
  }

  // 320 px phones: nothing wider than the screen, measured with the body clip lifted so clipped text counts.
  const wide = [];
  for (const lang of ['tr', 'en']) for (const id of PAGES) {
    await open(`${BASE}${lang === 'en' ? '/en' : ''}/${id}.html`, 320);
    const w = await evalJs(`(() => { document.body.style.overflowX = 'visible'; document.documentElement.style.overflowX = 'visible';
      const sw = document.documentElement.scrollWidth;
      const culprits = [...document.querySelectorAll('h1,h2,h3,p,li,a,dd,dt,span')].filter(e => e.getBoundingClientRect().right > innerWidth + 1 && !e.closest('[aria-hidden="true"]'))
        .slice(0, 3).map(e => e.tagName + '.' + (e.className || '') + ':' + e.textContent.trim().slice(0, 30));
      return { sw, culprits }; })()`);
    if (w.sw > 320 || w.culprits.length) wide.push(`${lang}/${id} ${w.sw} ${w.culprits.join(' | ')}`);
  }
  record('320 px: no page is wider than the screen and no text is clipped', !wide.length, wide.join(' ;; '));
} finally {
  ws.close();
  chrome.kill();
  await sleep(200);
  rmSync(profile, { recursive: true, force: true });
}

const failed = results.filter((r) => !r.ok);
console.log(`\n${results.length - failed.length}/${results.length} checks passed`);
process.exit(failed.length ? 1 : 0);
