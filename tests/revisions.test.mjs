// First-impression revisions: no FAQ, no "to be announced" lines, a home icon in the menu,
// a Google Maps pin on the contact page, and the countdown sitting inside the hero.
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { mkdtempSync, readFileSync, readdirSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { build } from '../build.mjs';

const out = mkdtempSync(join(tmpdir(), 'gbk-rev-'));
await build({ outDir: out });
const read = (p) => readFileSync(join(out, p), 'utf8');
const pages = (dir) => readdirSync(join(out, dir)).filter((f) => f.endsWith('.html')).map((f) => join(dir, f));
const all = [...pages('.'), ...pages('en')];
const text = (html) => html.replace(/<script[\s\S]*?<\/script>|<style[\s\S]*?<\/style>/g, '').replace(/<[^>]+>/g, ' ');

test('no page says "to be announced" in either language', () => {
  for (const f of all) assert.doesNotMatch(text(read(f)), /duyurulacak|to be announced|will be announced|açıklanacak/i, f);
});

test('the general info page has no FAQ', () => {
  for (const f of ['genel-bilgiler.html', 'en/genel-bilgiler.html']) assert.doesNotMatch(read(f), /class="section inner faq"|<details/, f);
});

test('the header menu starts with a home icon link that names itself for screen readers', () => {
  for (const [f, label, href] of [['index.html', 'Ana sayfa', 'index.html'], ['en/davet.html', 'Home', 'index.html']]) {
    const nav = read(f).match(/<nav class="nav"[\s\S]*?<\/nav>/)[0];
    const first = nav.match(/<li>([\s\S]*?)<\/li>/)[1];
    assert.match(first, new RegExp(`class="nav-link nav-home" href="${href}"`), f);
    assert.match(first, /#i-home/, f);
    assert.match(first, new RegExp(`<span class="sr-only">${label}</span>`), f);
  }
  assert.match(read('index.html').match(/<nav class="nav"[\s\S]*?<\/nav>/)[0], /nav-home" href="index.html" aria-current="page"/);
});

test('multi-word menu labels carry a line break point before the last word', () => {
  const nav = read('index.html').match(/<nav class="nav"[\s\S]*?<\/nav>/)[0];
  assert.match(nav, /Bilimsel <span class="nl-2">Program<\/span>/);
  assert.match(nav, /Kayıt ve <span class="nl-2">Konaklama<\/span>/);
  assert.match(nav, />Davet</);
});

test('the contact map is a Google Maps embed pinned on the office address', () => {
  for (const f of ['iletisim.html', 'en/iletisim.html']) {
    const html = read(f);
    assert.match(html, /<iframe[^>]+src="https:\/\/www\.google\.com\/maps\?q=Kay%C4%B1k%20Sokak%20No%3A1A%20%C3%87ankaya%20Ankara&amp;output=embed"/, f);
    assert.doesNotMatch(html, /openstreetmap/, f);
  }
});

test('the countdown sits inside the hero and the city section follows the hero', () => {
  for (const f of ['index.html', 'en/index.html']) {
    const html = read(f);
    const hero = html.match(/<section class="hero[\s\S]*?<\/section>/)[0];
    assert.match(hero, /class="hero-cd"[^>]*data-module="countdown"/, f);
    assert.doesNotMatch(html, /class="section countdown"/, f);
    const after = html.slice(html.indexOf(hero) + hero.length);
    assert.match(after, /^\s*<section id="mekan" class="city"/, f);
  }
});

test('links between pages stay in the same language', () => {
  const names = 'index|davet|kurullar|program|genel-bilgiler|kayit-konaklama|bildiriler|iletisim';
  for (const f of pages('en')) {
    const html = read(f).replace(/<link rel="alternate"[^>]*>/g, '').replace(/<a class="lang[^>]*>/g, '');
    assert.doesNotMatch(html, new RegExp(`href="\\.\\./(${names})\\.html`), f);
  }
});

test('the First 1000 Days page and its links are gone', () => {
  assert.ok(!all.includes('ilk-1000-gun.html') && !all.includes(join('en', 'ilk-1000-gun.html')));
  for (const f of all) {
    assert.doesNotMatch(read(f), /ilk-1000-gun|first1000|hero-concept/, f);
  }
});

test('the abstracts page lists submission rules, the review process and poster specs', () => {
  for (const [f, titles] of [
    ['bildiriler.html', ['Bildiri özetleri gönderim kuralları', 'Bildirilerin değerlendirilmesi', 'Teknik özellikler']],
    ['en/bildiriler.html', ['Abstract submission rules', 'Review of abstracts', 'Technical specifications']],
  ]) {
    const html = read(f);
    for (const h of titles) assert.match(html, new RegExp(`<h2 id="[a-z-]+" class="h2[^"]*"[^>]*>${h}</h2>`), `${f}: ${h}`);
    const rules = html.match(/<ol class="rule-list"[\s\S]*?<\/ol>/)[0];
    assert.equal(rules.match(/<li>/g).length, 11, f);
    assert.equal(html.match(/<ul class="check-list"[\s\S]*?<\/ul>/)[0].match(/<li>/g).length, 4, f);
    assert.match(html, /<dl class="spec-tiles"[\s\S]*?9:16[\s\S]*?1440×2560[\s\S]*?8 MB[\s\S]*?<\/dl>/, f);
    assert.doesNotMatch(html, /tba-card/, f);
  }
});

test('no page mentions the first 1000 days, in the text or the meta description', () => {
  for (const f of all) assert.doesNotMatch(read(f), /1000 g[üu]n|1000 days/i, f);
});

test('the hero disc plays the real clip, muted, with a poster frame', () => {
  for (const [f, pre] of [['index.html', ''], ['en/index.html', '../']]) {
    const hero = read(f).match(/<section class="hero[\s\S]*?<\/section>/)[0];
    assert.match(hero, new RegExp(`<video class="hero-media" muted loop playsinline preload="metadata" poster="${pre}media/hero/hero-poster\\.webp" data-hero-video><source src="${pre}media/hero/hero\\.mp4" type="video/mp4"></video>`), f);
    assert.doesNotMatch(hero, /placeholders\/heroPoster/, f);
  }
  for (const p of ['media/hero/hero.mp4', 'media/hero/hero-poster.webp']) assert.ok(readFileSync(join(out, p)).length > 1000, p);
});

test('the city section shows the real Anıtkabir night photo, not the placeholder', () => {
  for (const [f, pre] of [['index.html', ''], ['en/index.html', '../']]) {
    const fig = read(f).match(/<figure class="city-fig"[\s\S]*?<\/figure>/)[0];
    assert.match(fig, new RegExp(`src="${pre}media/city/ankara\\.webp"`), f);
    assert.doesNotMatch(fig, /placeholders\/ankara/, f);
    assert.match(fig, /alt="[^"]*(Anıtkabir)[^"]*"/, f);
  }
  assert.ok(readFileSync(join(out, 'media/city/ankara.webp')).length > 50000);
});
