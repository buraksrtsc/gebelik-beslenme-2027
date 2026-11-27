import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { MORPH_ITEMS, SILHOUETTE_PATH } from '../src/data/morph-layout.mjs';
import { easeInOutCubic, itemPose } from '../src/js/lib/morph.mjs';

const media = JSON.parse(readFileSync(new URL('../content/media.json', import.meta.url)));
const close = (a, b) => ['x', 'y', 'r', 's'].forEach((k) => assert.ok(Math.abs(a[k] - b[k]) < 1e-9, `${k}: ${a[k]} vs ${b[k]}`));

test('easeInOutCubic keeps its end points and midpoint', () => {
  assert.equal(easeInOutCubic(0), 0);
  assert.equal(easeInOutCubic(1), 1);
  assert.equal(easeInOutCubic(0.5), 0.5);
});

test('there are 18 items and every key exists in media.json', () => {
  assert.equal(MORPH_ITEMS.length, 18);
  for (const it of MORPH_ITEMS) assert.ok(media[it.key], `missing media key ${it.key}`);
});

test('silhouette path is a non-empty SVG path', () => {
  assert.match(SILHOUETTE_PATH, /^M/);
});

test('itemPose at t=0 is the plate pose', () => {
  close(itemPose(MORPH_ITEMS[0], 0, 0, 18), MORPH_ITEMS[0].plate);
});

test('itemPose at t=1 is the body pose, even for the most delayed item', () => {
  close(itemPose(MORPH_ITEMS[17], 1, 17, 18), MORPH_ITEMS[17].body);
});

test('at t=0.5 every item sits between its two poses', () => {
  MORPH_ITEMS.forEach((it, i) => {
    const { x } = itemPose(it, 0.5, i, 18);
    assert.ok(x >= Math.min(it.plate.x, it.body.x) - 1e-9 && x <= Math.max(it.plate.x, it.body.x) + 1e-9, `item ${i}`);
  });
});
