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

import { isValidTckn, isValidEmail, isValidPhone, isValidTaxNo, isValidBirthDate, isValidIban } from '../src/js/lib/validate.mjs';

test('TC kimlik: 11 hane ve resmî algoritma tutan numara geçer', () => {
  assert.equal(isValidTckn('10000000146'), true);
  assert.equal(isValidTckn(' 10000000146 '), true);
});

test('TC kimlik: tüm haneleri aynı olanlar reddedilir', () => {
  for (let d = 0; d <= 9; d++) assert.equal(isValidTckn(String(d).repeat(11)), false, String(d).repeat(11));
});

test('TC kimlik: bilinen sahte, kısa/uzun, 0 ile başlayan ve harfli numaralar reddedilir', () => {
  for (const v of ['12345678901', '1000000014', '100000001460', '01234567890', '1000000014a', '', '10000000147', '10000000156']) {
    assert.equal(isValidTckn(v), false, v);
  }
});

test('e-posta: tam bir @ ve uzantılı alan adı gerekir', () => {
  for (const v of ['ad@alan.com', 'ad.soyad@uni.edu.tr', 'a+b@x.co']) assert.equal(isValidEmail(v), true, v);
  for (const v of ['a,b@x.com', 'a<b>@x.com', 'a"b@x.com', 'adalan.com', 'a@@b.com', '@b.com', 'a@', 'a@b', 'a@b.c', 'a b@c.com', 'a@b..com', 'a@.com', 'a@b.com.', 'a@b@c.com']) {
    assert.equal(isValidEmail(v), false, v);
  }
});

test('the contact form e-mail check uses the same @ rules', () => {
  assert.notEqual(validateField({ value: 'a@@b.com', type: 'email' }, 'tr'), '');
  assert.notEqual(validateField({ value: '@b.com', type: 'email' }, 'tr'), '');
});

test('telefon: Türk cep numarası farklı yazımlarla geçer, yabancı numara + ile', () => {
  for (const v of ['0532 123 45 67', '5321234567', '+90 532 123 45 67', '905321234567']) assert.equal(isValidPhone(v), true, v);
  for (const v of ['0312 123 45 67', '532123456', '05321234567890', 'abc']) assert.equal(isValidPhone(v), false, v);
  assert.equal(isValidPhone('+49 151 2345 6789', { foreign: true }), true);
  assert.equal(isValidPhone('12', { foreign: true }), false);
});

test('vergi no 10 hane, doğum tarihi gerçek gün ve 16-106 yaş', () => {
  assert.equal(isValidTaxNo('1234567890'), true);
  assert.equal(isValidTaxNo('123456789'), false);
  assert.equal(isValidBirthDate('14.03.1985', '2027-12-03'), true);
  assert.equal(isValidBirthDate('29.02.1988', '2027-12-03'), true);
  assert.equal(isValidBirthDate('29.02.1987', '2027-12-03'), false);
  assert.equal(isValidBirthDate('31.04.1990', '2027-12-03'), false);
  assert.equal(isValidBirthDate('1985', '2027-12-03'), false);
  assert.equal(isValidBirthDate('1985-03-14', '2027-12-03'), false);
  assert.equal(isValidBirthDate('04.12.2011', '2027-12-03'), false);
  assert.equal(isValidBirthDate('03.12.2011', '2027-12-03'), true);
  assert.equal(isValidBirthDate('01.01.1900', '2027-12-03'), false);
});

test('kayıt ayarlarındaki IBAN numaraları geçerli', async () => {
  const { readFileSync } = await import('node:fs');
  const cfg = JSON.parse(readFileSync('content/registration.json', 'utf8'));
  assert.equal(cfg.bank.accounts.length, 2);
  for (const a of cfg.bank.accounts) assert.equal(isValidIban(a.iban), true, a.iban);
  assert.equal(isValidIban('TR150001002060978003325002'), false);
});
