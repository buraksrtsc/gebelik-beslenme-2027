import { test } from 'node:test';
import assert from 'node:assert/strict';
import { mkdtempSync, readFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { build } from '../build.mjs';
import { esc, flatKeys } from '../src/i18n.mjs';

const out = mkdtempSync(join(tmpdir(), 'gbk-rf-'));
await build({ outDir: out });
const read = (p) => readFileSync(join(out, p), 'utf8');
const tr = JSON.parse(readFileSync('content/tr.json', 'utf8'));

test('esc refuses undefined and null so a missing field stops the build', () => {
  assert.throws(() => esc(undefined), /undefined/);
  assert.throws(() => esc(null), /null/);
});

test('flatKeys walks into arrays so translation parity covers list items', () => {
  assert.deepEqual(flatKeys({ a: [{ b: 1 }, 'x'] }), ['a.0.b', 'a.1']);
});

test('the opening time is not stated as fact (only the date is known)', () => {
  for (const f of ['index.html', 'en/index.html']) assert.doesNotMatch(read(f), /09[.:]00/, f);
});

test('topic cards carry their short description', () => {
  const card = read('index.html').match(/<li class="topic-card">[\s\S]*?<\/li>/)[0];
  assert.ok(card.includes(`<p>${esc(tr.topics[0].text)}</p>`), card);
});

test('hero h1 text keeps a space between "2. Ulusal" and the title', () => {
  const h1 = read('index.html').match(/<h1 id="hero-title"[^>]*>([\s\S]*?)<\/h1>/)[1].replace(/<[^>]+>/g, '');
  assert.match(h1, /Ulusal\s+Gebelik/);
});
