import { validateField } from './lib/validate.mjs';

export function init() {
  const root = document.querySelector('[data-module="contact"]');
  if (!root) return;
  const lang = document.documentElement.lang === 'en' ? 'en' : 'tr';
  const toast = document.querySelector('.toast');

  const copy = root.querySelector('[data-copy]');
  copy?.addEventListener('click', async () => {
    try { await navigator.clipboard.writeText(copy.dataset.copy); } catch { return; }
    if (!toast) return;
    toast.textContent = copy.dataset.copied;
    toast.classList.add('show');
    setTimeout(() => toast.classList.remove('show'), 2600);
  });

  const form = root.querySelector('form');
  const summary = form.querySelector('.form-summary');
  const status = form.querySelector('.form-status');
  const check = (el) => {
    const msg = validateField({ value: el.value, type: el.type, required: el.required }, lang);
    el.setAttribute('aria-invalid', msg ? 'true' : 'false');
    form.querySelector(`#${el.id}-err`).textContent = msg;
    return !msg;
  };
  const fields = [...form.querySelectorAll('input, textarea')];
  fields.forEach((el) => el.addEventListener('blur', () => { if (el.value || el.getAttribute('aria-invalid')) check(el); }));
  form.addEventListener('submit', (e) => {
    e.preventDefault();
    const bad = fields.filter((el) => !check(el));
    summary.textContent = bad.length ? summary.dataset.summary : '';
    status.textContent = bad.length ? '' : form.dataset.inactive;
    bad[0]?.focus();
  });
}
