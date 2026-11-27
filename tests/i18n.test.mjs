import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { createT, flatKeys } from '../src/i18n.mjs';

test('createT resolves dotted keys', () => {
  assert.equal(createT({ a: { b: 'x' } }, 'tr')('a.b'), 'x');
});

test('createT throws on a missing key', () => {
  assert.throws(() => createT({ a: { b: 'x' } }, 'tr')('a.c'), /Missing key tr:a\.c/);
});

test('tr.json and en.json have identical key sets', () => {
  const tr = JSON.parse(readFileSync('content/tr.json', 'utf8'));
  const en = JSON.parse(readFileSync('content/en.json', 'utf8'));
  assert.deepEqual(flatKeys(en).sort(), flatKeys(tr).sort());
});
