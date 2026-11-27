import { test } from 'node:test';
import assert from 'node:assert/strict';
import { validateField } from '../src/js/lib/validate.mjs';

test('an empty required field reports it is required', () => {
  assert.equal(validateField({ value: '', required: true }, 'tr'), 'Bu alan zorunlu.');
  assert.equal(validateField({ value: '   ', required: true }, 'en'), 'This field is required.');
});

test('a malformed e-mail gets the e-mail message', () => {
  assert.equal(validateField({ value: 'a@b', type: 'email' }, 'tr'), 'Geçerli bir e-posta adresi girin (örnek: ad@alan.com).');
  assert.equal(validateField({ value: 'ad alan.com', type: 'email' }, 'en'), 'Enter a valid e-mail address (for example: name@domain.com).');
});

test('valid values and empty optional fields pass', () => {
  assert.equal(validateField({ value: 'ad@alan.com', type: 'email', required: true }, 'tr'), '');
  assert.equal(validateField({ value: '', type: 'email' }, 'tr'), '');
  assert.equal(validateField({ value: 'Merhaba', required: true }, 'tr'), '');
});
