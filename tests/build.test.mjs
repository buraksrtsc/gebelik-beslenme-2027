import { test } from 'node:test';
import assert from 'node:assert/strict';
import { mkdtempSync, readFileSync, existsSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join, dirname, resolve } from 'node:path';
import { build, PAGES } from '../build.mjs';

const out = mkdtempSync(join(tmpdir(), 'gbk-'));
await build({ outDir: out });
const read = (p) => readFileSync(join(out, p), 'utf8');
const all = PAGES.flatMap((p) => [p.file, 'en/' + p.file]);

test('every page exists in tr and en', () => {
  for (const f of all) assert.ok(existsSync(join(out, f)), f);
});

test('every srcset entry points to a built file', () => {
  for (const f of all) {
    for (const [, set] of read(f).matchAll(/\ssrcset="([^"]*)"/g)) {
      for (const url of set.split(',').map((x) => x.trim().split(/\s+/)[0])) {
        assert.ok(existsSync(resolve(out, dirname(f), url)), `${f}: ${url}`);
      }
    }
  }
});

test('html lang attribute matches language', () => {
  assert.match(read('index.html'), /<html lang="tr"/);
  assert.match(read('en/index.html'), /<html lang="en"/);
});

test('every page carries hreflang tr and en', () => {
  for (const f of all) {
    const h = read(f);
    assert.match(h, /hreflang="tr"/, f);
    assert.match(h, /hreflang="en"/, f);
  }
});

test('relative href/src resolve to built files', () => {
  for (const f of all) {
    const h = read(f);
    for (const [, url] of h.matchAll(/(?:href|src)="([^"]+)"/g)) {
      if (/^(#|https?:|mailto:|tel:|data:)/.test(url)) continue;
      const clean = url.split('#')[0].split('?')[0];
      if (!clean) continue;
      const target = resolve(join(out, dirname(f)), clean);
      assert.ok(existsSync(target), `${f} -> ${url}`);
    }
  }
});

test('no "undefined" leaks into output', () => {
  for (const f of all) assert.doesNotMatch(read(f), /undefined/, f);
});

const dict = (l) => JSON.parse(readFileSync(new URL(`../content/${l}.json`, import.meta.url)));

test('with no sponsors the homepage shows the "soon" message', () => {
  assert.ok(read('index.html').includes(dict('tr').sponsors.soon));
  assert.ok(read('en/index.html').includes(dict('en').sponsors.soon));
});

test('a sponsor renders its logo with the sponsor name as alt text', async () => {
  const out2 = mkdtempSync(join(tmpdir(), 'gbk-sp-'));
  await build({
    outDir: out2,
    overrides: { sponsors: { tiers: [{ name: { tr: 'Ana sponsor', en: 'Main sponsor' }, items: [{ name: 'Örnek Firma', logo: 'media/placeholders/hashas.svg', url: 'https://example.com' }] }] } },
  });
  for (const [f, l] of [['index.html', 'tr'], ['en/index.html', 'en']]) {
    const h = readFileSync(join(out2, f), 'utf8');
    assert.match(h, /<img[^>]+alt="Örnek Firma"/, f);
    assert.ok(!h.includes(dict(l).sponsors.soon), `${f} still shows soon`);
    assert.ok(h.includes(l === 'tr' ? 'Ana sponsor' : 'Main sponsor'), f);
  }
  assert.match(readFileSync(join(out2, 'en/index.html'), 'utf8'), /src="\.\.\/media\/placeholders\/hashas\.svg"/);
});

const mainText = (f) => read(f).split('<main id="main">')[1].split('</main>')[0];
const firstPara = (f) => (mainText(f).match(/<div class="letter"[^>]*>\s*<p>([^<]+)/) || [])[1];

test('the invitation letter opens with the PDF salutation in both languages', () => {
  assert.equal(firstPara('davet.html'), 'Değerli Sağlık Profesyonelleri,');
  assert.equal(firstPara('en/davet.html'), 'Dear Healthcare Professionals,');
});

test('registration page carries no IBAN', () => {
  for (const f of ['kayit-konaklama.html', 'en/kayit-konaklama.html']) assert.ok(!read(f).includes('TR85'), f);
});

test('registration form builds in tr and en with its data and six steps', () => {
  for (const f of ['kayit-formu.html', 'en/kayit-formu.html']) {
    const h = read(f);
    assert.match(h, /data-module="registration"/, f);
    assert.equal((h.match(/data-panel="/g) || []).length, 6, f);
    const json = h.match(/<script type="application\/json" id="reg-data">([\s\S]*?)<\/script>/);
    assert.ok(json, f);
    const { cfg, txt } = JSON.parse(json[1]);
    assert.equal(cfg.bank.accounts.length, 2, f);
    assert.equal(txt.steps.length, 6, f);
  }
});

test('contact page shows the secretariat e-mail', () => {
  for (const f of ['iletisim.html', 'en/iletisim.html']) assert.ok(mainText(f).includes('gebelikvebeslenme@simpleevent.com.tr'), f);
});

test('committee anchors linked from the homepage exist on kurullar.html', () => {
  for (const id of ['baskan', 'duzenleme', 'bilimsel', 'danisma']) {
    assert.match(read('kurullar.html'), new RegExp(`id="${id}"`), id);
    assert.match(read('index.html'), new RegExp(`kurullar\\.html#${id}`), id);
  }
});

test('inner pages are no longer stubs', () => {
  for (const f of all) assert.ok(!read(f).includes('page-stub'), f);
});

test('every register button opens the form in a new tab', () => {
  let count = 0;
  for (const f of all) {
    for (const [a] of read(f).matchAll(/<a [^>]*href="[^"]*kayit-formu\.html"[^>]*>/g)) {
      if (!/class="(btn|cd-cta)/.test(a)) continue;
      count++;
      assert.match(a, /target="_blank"/, `${f}: ${a}`);
      assert.match(a, /rel="noopener"/, `${f}: ${a}`);
    }
  }
  assert.ok(count > 0, 'no register button found');
});
