// Field checks shared by the contact and registration forms. Pure functions: the
// registration API repeats the same rules on the server (never trust the browser).
const MSG = {
  tr: { required: 'Bu alan zorunlu.', email: 'Geçerli bir e-posta adresi girin (örnek: ad@alan.com).' },
  en: { required: 'This field is required.', email: 'Enter a valid e-mail address (for example: name@domain.com).' },
};

const digits = (v) => String(v ?? '').replace(/\D/g, '');

// Exactly one "@", something before it, and a dotted domain whose last label has 2+ letters.
export function isValidEmail(value) {
  const v = String(value ?? '').trim();
  if (!v || /\s/.test(v)) return false;
  const parts = v.split('@');
  if (parts.length !== 2) return false;
  const [local, domain] = parts;
  if (!/^[A-Za-z0-9!#$%&'*+/=?^_`{|}~.-]+$/.test(local)) return false;
  if (!local || local.startsWith('.') || local.endsWith('.') || local.includes('..')) return false;
  const labels = domain.split('.');
  if (labels.length < 2 || labels.some((l) => !l || !/^[a-z0-9-]+$/i.test(l) || l.startsWith('-') || l.endsWith('-'))) return false;
  return /^[a-z]{2,}$/i.test(labels.at(-1));
}

// Known fake numbers people type to get past the form.
const FAKE_TCKN = new Set(['12345678901', '12345678912', '98765432109', '11223344556']);

// Turkish ID: 11 digits, no leading 0, not all one digit, official check digits 10 and 11.
export function isValidTckn(value) {
  const v = String(value ?? '').trim();
  if (!/^[1-9]\d{10}$/.test(v)) return false;
  if (/^(\d)\1{10}$/.test(v) || FAKE_TCKN.has(v)) return false;
  const d = [...v].map(Number);
  const odd = d[0] + d[2] + d[4] + d[6] + d[8];
  const even = d[1] + d[3] + d[5] + d[7];
  const d10 = (((odd * 7 - even) % 10) + 10) % 10;
  const d11 = d.slice(0, 10).reduce((a, b) => a + b, 0) % 10;
  return d[9] === d10 && d[10] === d11;
}

// Turkish mobile (5xx xxx xx xx, with or without 0 / +90). Foreign numbers: + and 8–15 digits.
export function isValidPhone(value, { foreign = false } = {}) {
  const raw = String(value ?? '').trim();
  if (/[a-z]/i.test(raw)) return false;
  const n = digits(raw);
  if (foreign) return n.length >= 8 && n.length <= 15;
  const local = n.startsWith('90') && n.length === 12 ? n.slice(2) : n.startsWith('0') && n.length === 11 ? n.slice(1) : n;
  return /^5\d{9}$/.test(local);
}

export const isValidTaxNo = (value) => /^\d{10}$/.test(String(value ?? '').trim());

// Date of birth as GG.AA.YYYY: a real calendar day, age 16 to 106 on `today`.
export function isValidBirthDate(value, today = new Date()) {
  const m = /^(\d{2})\.(\d{2})\.(\d{4})$/.exec(String(value ?? '').trim());
  if (!m) return false;
  const [d, mo, y] = [Number(m[1]), Number(m[2]), Number(m[3])];
  const dt = new Date(Date.UTC(y, mo - 1, d));
  if (dt.getUTCFullYear() !== y || dt.getUTCMonth() !== mo - 1 || dt.getUTCDate() !== d) return false;
  const t = today instanceof Date ? today : new Date(`${today}T12:00:00Z`);
  const ty = t.getUTCFullYear(), tm = t.getUTCMonth() + 1, td = t.getUTCDate();
  const age = ty - y - (tm < mo || (tm === mo && td < d) ? 1 : 0);
  return age >= 16 && age <= 106;
}

// ISO 13616 mod-97 check, so a typo in a configured IBAN fails the build tests.
export function isValidIban(value) {
  const v = String(value ?? '').replace(/\s/g, '').toUpperCase();
  if (!/^[A-Z]{2}\d{2}[A-Z0-9]{10,30}$/.test(v)) return false;
  const moved = v.slice(4) + v.slice(0, 4);
  let rem = 0;
  for (const ch of moved) {
    const num = /[A-Z]/.test(ch) ? String(ch.charCodeAt(0) - 55) : ch;
    for (const c of num) rem = (rem * 10 + Number(c)) % 97;
  }
  return rem === 1;
}

// Returns '' when valid, else the message.
export function validateField({ value = '', type = 'text', required = false }, lang = 'tr') {
  const m = MSG[lang] || MSG.tr;
  const v = String(value).trim();
  if (!v) return required ? m.required : '';
  if (type === 'email' && !isValidEmail(v)) return m.email;
  return '';
}
