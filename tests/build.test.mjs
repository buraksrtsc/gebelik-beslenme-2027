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
