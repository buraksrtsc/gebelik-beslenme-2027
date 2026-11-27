import { test } from 'node:test';
import assert from 'node:assert/strict';
import { clipRadius, parallaxY } from '../src/js/lib/city.mjs';

test('clipRadius opens from 18% to 90% and clamps', () => {
  assert.equal(clipRadius(0), 18);
  assert.equal(clipRadius(1), 90);
  assert.equal(clipRadius(5), 90);
  assert.equal(clipRadius(-1), 18);
  assert.equal(clipRadius(0.5), 54);
});

test('parallaxY moves against the scroll by 6% per viewport offset', () => {
  assert.equal(parallaxY(1), -6);
  assert.equal(parallaxY(-0.5), 3);
  assert.equal(parallaxY(0), 0);
});
