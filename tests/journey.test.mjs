import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { STAGES, stageAt } from '../src/js/lib/journey.mjs';
import { icon } from '../src/icons.mjs';

const load = (f) => JSON.parse(readFileSync(new URL(`../content/${f}`, import.meta.url)));
const media = load('media.json');

test('stageAt(0) is week 4 of the first trimester', () => {
  assert.deepEqual(stageAt(0), { index: 0, week: 4, trimester: 1 });
});

test('stageAt(1) is week 40 of the third trimester', () => {
  assert.deepEqual(stageAt(1), { index: 9, week: 40, trimester: 3 });
});

test('stageAt(0.5) is week 22 of the second trimester', () => {
  assert.deepEqual(stageAt(0.5), { index: 5, week: 22, trimester: 2 });
});

test('stageAt clamps progress outside 0..1', () => {
  assert.deepEqual(stageAt(-1), stageAt(0));
  assert.deepEqual(stageAt(2), stageAt(1));
});

test('trimester boundaries follow weeks 13 and 27', () => {
  // week = round(4 + 36p): p for week 13 → 0.25, week 14 → 0.2778
  assert.equal(stageAt(0.25).trimester, 1);
  assert.equal(stageAt(10 / 36).trimester, 2);
  assert.equal(stageAt(23 / 36).trimester, 2);
  assert.equal(stageAt(24 / 36).trimester, 3);
});

test('STAGES has 10 stages from week 4 to 40 with fruit media', () => {
  assert.equal(STAGES.length, 10);
  assert.deepEqual(STAGES.map((s) => s.week), [4, 8, 12, 16, 20, 24, 28, 32, 36, 40]);
  for (const s of STAGES) assert.ok(media[s.fruit], `missing media key ${s.fruit}`);
});

for (const lang of ['tr', 'en']) {
  test(`${lang}: topics has 10 entries with title, text and a known icon`, () => {
    const topics = load(`${lang}.json`).topics;
    assert.equal(topics.length, STAGES.length);
    for (const tp of topics) {
      assert.ok(tp.title && tp.text, 'title and text required');
      assert.doesNotThrow(() => icon(tp.icon));
    }
  });
}
