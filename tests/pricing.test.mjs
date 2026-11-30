import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { computePrice, periodFor, nightsBetween } from '../src/js/lib/pricing.mjs';

const cfg = JSON.parse(readFileSync('content/registration.json', 'utf8'));

test('kayıt dönemi tarihe göre belirlenir', () => {
  assert.equal(periodFor(cfg, '2027-10-01'), 'early');
  assert.equal(periodFor(cfg, '2027-10-02'), 'normal');
});

test('gece sayısı giriş-çıkış farkıdır', () => {
  assert.equal(nightsBetween('2027-12-02', '2027-12-05'), 3);
  assert.equal(nightsBetween('2027-12-05', '2027-12-02'), 0);
});

test('yalnız kongre kaydı: kategori ücreti', () => {
  const r = computePrice(cfg, { category: 'dietitian' }, '2027-05-01');
  assert.equal(r.period, 'early');
  assert.equal(r.total, 4500);
  assert.deepEqual(r.items.map((i) => i.key), ['registration']);
});

test('konaklama, transfer, kurs ve gala toplanır', () => {
  const r = computePrice(cfg, {
    category: 'specialist',
    stay: { want: true, hotel: 'hotel-a', room: 'double', checkIn: '2027-12-02', checkOut: '2027-12-05' },
    extras: { transfer: 'both', courses: ['course-1', 'course-2'], gala: true, guests: 1 },
  }, '2027-11-01');
  assert.equal(r.period, 'normal');
  // 7500 + 3*5000 + 2*750 + 2*1000 + 2000 + 1*2000
  assert.equal(r.total, 7500 + 15000 + 1500 + 2000 + 2000 + 2000);
});

test('konaklama istenmezse otel ücreti eklenmez; bilinmeyen değerler yok sayılır', () => {
  const r = computePrice(cfg, {
    category: 'student', stay: { want: false, hotel: 'hotel-a', room: 'single', checkIn: '2027-12-02', checkOut: '2027-12-04' },
    extras: { transfer: 'none', courses: ['nope'], gala: false, guests: 5 },
  }, '2027-05-01');
  assert.equal(r.total, 1500);
});

test('misafir sayısı üst sınırla kısıtlanır', () => {
  const r = computePrice(cfg, { category: 'student', extras: { gala: true, guests: 9 } }, '2027-05-01');
  assert.equal(r.total, 1500 + 2000 + 2 * 2000);
});

test('çift kişilik odada refakatçi varsa konaklama 2 kişi için hesaplanır', () => {
  const stay = { want: true, hotel: 'hotel-a', room: 'double', checkIn: '2027-12-02', checkOut: '2027-12-04' };
  const alone = computePrice(cfg, { stay: { ...stay, roommateType: 'participant' } }, '2027-05-01');
  const withCompanion = computePrice(cfg, { stay: { ...stay, roommateType: 'companion' } }, '2027-05-01');
  assert.equal(alone.total, 2 * 5000);
  assert.equal(withCompanion.total, 2 * 5000 * 2);
  assert.equal(withCompanion.items[0].people, 2);
  // Tek kişilik odada refakatçi seçimi fiyatı değiştirmez.
  assert.equal(computePrice(cfg, { stay: { ...stay, room: 'single', roommateType: 'companion' } }, '2027-05-01').total, 2 * 4000);
});
