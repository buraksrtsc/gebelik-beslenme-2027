// Field validation for the (passive) contact form. Returns '' when valid, else the message.
const MSG = {
  tr: { required: 'Bu alan zorunlu.', email: 'Geçerli bir e-posta adresi girin (örnek: ad@alan.com).' },
  en: { required: 'This field is required.', email: 'Enter a valid e-mail address (for example: name@domain.com).' },
};
const EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;

export function validateField({ value = '', type = 'text', required = false }, lang = 'tr') {
  const m = MSG[lang] || MSG.tr;
  const v = String(value).trim();
  if (!v) return required ? m.required : '';
  if (type === 'email' && !EMAIL.test(v)) return m.email;
  return '';
}
