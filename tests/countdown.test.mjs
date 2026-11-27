import { test } from 'node:test';
import assert from 'node:assert/strict';
import { TARGET, timeLeft, pad2 } from '../src/js/lib/countdown.mjs';

test('TARGET is 3 December 2027 09:00 Turkey time', () => {
  assert.equal(TARGET, Date.UTC(2027, 11, 3, 6, 0, 0));
});

test('timeLeft splits the remaining time into days, hours, minutes, seconds', () => {
  assert.deepEqual(timeLeft(TARGET, TARGET - 90061000), { d: 1, h: 1, m: 1, s: 1, done: false });
});

test('timeLeft returns zeros and done once the target has passed', () => {
  assert.deepEqual(timeLeft(TARGET, TARGET + 5000), { d: 0, h: 0, m: 0, s: 0, done: true });
});

test('pad2 pads single digits', () => {
  assert.equal(pad2(5), '05');
  assert.equal(pad2(42), '42');
});
