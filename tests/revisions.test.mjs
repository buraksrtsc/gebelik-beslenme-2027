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
  const names = 'index|davet|kurullar|program|genel-bilgiler|kayit-konaklama|bildiriler|iletisim|ilk-1000-gun';
  for (const f of pages('en')) {
    const html = read(f).replace(/<link rel="alternate"[^>]*>/g, '').replace(/<a class="lang[^>]*>/g, '');
    assert.doesNotMatch(html, new RegExp(`href="\\.\\./(${names})\\.html`), f);
  }
});
