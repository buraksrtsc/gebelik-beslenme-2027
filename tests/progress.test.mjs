import { test } from 'node:test';
import assert from 'node:assert/strict';
import { clamp01, sectionProgress, pageProgress } from '../src/js/lib/progress.mjs';

test('clamp01 bounds values to 0..1', () => {
  assert.equal(clamp01(-1), 0);
  assert.equal(clamp01(2), 1);
  assert.equal(clamp01(0.25), 0.25);
});

test('sectionProgress is 0 when the top sits at the viewport bottom', () => {
  assert.equal(sectionProgress(800, 400, 800), 0);
});

test('sectionProgress is 1 when the bottom reaches the viewport top', () => {
  assert.equal(sectionProgress(-400, 400, 800), 1);
});

test('pageProgress is scroll position over scrollable distance', () => {
  assert.equal(pageProgress(500, 1500, 500), 0.5);
});

test('pageProgress does not divide by zero on a page that cannot scroll', () => {
  assert.equal(pageProgress(0, 500, 500), 0);
});
