import { validateField, isValidEmail, isValidTckn, isValidPhone, isValidBirthDate, isValidTaxNo } from './lib/validate.mjs';
import { computePrice, periodFor, nightsBetween } from './lib/pricing.mjs';

const STORE = 'gebes-reg-draft';
const reduce = () => matchMedia('(prefers-reduced-motion: reduce)').matches;

export function init() {
  const root = document.querySelector('[data-module="registration"]');
  if (!root) return;
  const { cfg, txt } = JSON.parse(root.querySelector('#reg-data').textContent);
  const lang = document.documentElement.lang === 'en' ? 'en' : 'tr';
  const form = root.querySelector('.reg-form');
  const panels = [...form.querySelectorAll('[data-panel]')];
  const summary = form.querySelector('.form-summary');
  const today = new Date().toISOString().slice(0, 10);
  const money = (n) => `${n.toLocaleString(lang === 'en' ? 'en-GB' : 'tr-TR')} ₺`;
  let step = 0;

  // ---- values -------------------------------------------------------------
  const val = (name) => {
    const els = form.elements[name];
    if (!els) return '';
    if (els instanceof RadioNodeList) {
      if (els[0]?.type === 'checkbox') return [...els].filter((e) => e.checked).map((e) => e.value);
      return els.value;
    }
    if (els.type === 'checkbox') return els.checked;
    return els.value.trim();
  };

  const selection = () => ({
    category: val('category'),
    stay: { want: val('stay') === 'yes', hotel: val('hotel'), room: val('room'), roommateType: val('roommateType'), checkIn: val('checkIn'), checkOut: val('checkOut') },
    extras: { transfer: val('transfer'), courses: [].concat(val('courses') || []), gala: val('gala'), guests: val('guests') },
  });

  // ---- conditional fields: data-show="a=x|y;b" -------------------------------
  const holds = (cond) => cond.split(';').every((part) => {
    const [name, want] = part.split('=');
    const v = val(name);
    return want === undefined ? Boolean(v === true || (v && v !== 'no')) : want.split('|').includes(String(v));
  });
  const refresh = () => {
    form.querySelectorAll('[data-show]').forEach((el) => { el.hidden = !holds(el.dataset.show); });
    const out = form.querySelector('[data-nights]');
    const n = nightsBetween(val('checkIn'), val('checkOut'));
    out.textContent = n > 0 ? out.dataset.label.replace('{n}', n) : '';
    const total = money(computePrice(cfg, selection(), today).total);
    root.querySelectorAll('[data-live-total]').forEach((el) => { el.textContent = total; });
  };

  // ---- birth date typed as GG.AA.YYYY: dots are added while typing --------------
  form.addEventListener('input', (e) => {
    const el = e.target;
    if (!el.matches('[data-datemask]') || e.inputType?.startsWith('delete')) return;
    const d = el.value.replace(/\D/g, '').slice(0, 8);
    el.value = [d.slice(0, 2), d.slice(2, 4), d.slice(4)].filter(Boolean).join('.') + (d.length === 2 || d.length === 4 ? '.' : '');
  });

  // ---- personal invoice defaults to the name and TC number from step 1 ----------
  const prefillValue = { name: () => `${val('firstName')} ${val('lastName')}`.trim(), tckn: () => val('tckn') };
  const prefillEls = [...form.querySelectorAll('[data-prefill]')];
  form.addEventListener('input', (e) => { if (e.target.matches('[data-prefill]')) e.target.dataset.edited = ''; });
  const prefill = () => prefillEls.forEach((el) => {
    if (!('edited' in el.dataset) || !el.value.trim()) el.value = prefillValue[el.dataset.prefill]();
  });

  const period = periodFor(cfg, today);
  const periodEl = root.querySelector('[data-period]');
  periodEl.textContent = periodEl.dataset[period];
  // Category cards show only the price of the current period (early or normal).
  for (const k of cfg.categories) {
    const el = root.querySelector(`[name="category"][value="${k.id}"] ~ .choice-text [data-extra]`);
    if (el) el.textContent = money(k[period]);
  }

  // ---- validation ---------------------------------------------------------
  const E = txt.err;
  const required = validateField({ value: '', required: true }, lang);
  const CHECKS = {
    tckn: (v) => isValidTckn(v) || E.tckn,
    email: (v) => isValidEmail(v) || E.email,
    email2: (v) => (!isValidEmail(v) ? E.email : v.toLowerCase() === val('email').toLowerCase() || E.emailMatch),
    phone: (v) => isValidPhone(v, { foreign: val('nationality') === 'foreign' }) || E.phone,
    birthDate: (v) => isValidBirthDate(v, today) || E.birthDate,
    taxNo: (v) => isValidTaxNo(v) || E.taxNo,
    dates: () => nightsBetween(val('checkIn'), val('checkOut')) > 0 || E.dates,
  };

  const setError = (id, targets, msg) => {
    targets.forEach((el) => el.setAttribute('aria-invalid', msg ? 'true' : 'false'));
    const out = form.querySelector(`#rf-${id}-err`);
    if (out) out.textContent = msg;
    return !msg;
  };

  const visible = (el) => !el.closest('[hidden]');

  // One entry per question: [id, elements to mark, function returning '' or a message].
  function rules(scope) {
    const list = [];
    scope.querySelectorAll('fieldset.choice-group[id]').forEach((fs) => {
      const radios = [...fs.querySelectorAll('input[type="radio"]')];
      if (!radios.length || !radios[0].required) return;
      list.push([fs.id.slice(3), radios, () => (radios.some((r) => r.checked) ? '' : required), fs]);
    });
    scope.querySelectorAll('input:not([type="radio"]):not([name="courses"]):not([name="website"]), select, textarea').forEach((el) => {
      const id = el.id.slice(3);
      list.push([id, [el], () => {
        if (el.type === 'checkbox') return el.required && !el.checked ? E.consent : '';
        const v = el.value.trim();
        if (!v) return el.required ? required : '';
        const fn = CHECKS[el.dataset.check];
        const r = fn ? fn(v) : true;
        return r === true ? '' : r;
      }, el]);
    });
    return list.filter(([, , , anchor]) => visible(anchor));
  }

  function checkScope(scope) {
    const bad = rules(scope).filter(([id, els, fn]) => !setError(id, els, fn()));
    summary.textContent = bad.length ? `${summary.dataset.summary} (${bad.length})` : '';
    if (bad.length) bad[0][1][0].focus();
    return !bad.length;
  }

  // After a failed check, a field clears its own error as soon as it is fixed.
  form.addEventListener('input', (e) => {
    const el = e.target;
    const id = el.closest('fieldset.choice-group[id]')?.id.slice(3) ?? el.id?.slice(3);
    if (!id) return;
    const rule = rules(form).find(([rid]) => rid === id);
    if (rule && rule[1][0].getAttribute('aria-invalid') === 'true') setError(rule[0], rule[1], rule[2]());
  });

  // ---- steps --------------------------------------------------------------
  const stepOf = root.querySelector('[data-stepof]');
  const bar = root.querySelector('[data-bar]');
  const crumbs = [...root.querySelectorAll('[data-jump]')];
  const nextUp = form.querySelector('[data-next-up]');
  const btnBack = form.querySelector('[data-back]');
  const btnNext = form.querySelector('[data-next]');
  const btnSubmit = form.querySelector('[data-submit]');

  function goTo(i, { focus = true } = {}) {
    step = Math.max(0, Math.min(panels.length - 1, i));
    panels.forEach((p, k) => { p.hidden = k !== step; });
    crumbs.forEach((c, k) => {
      c.classList.toggle('is-done', k < step);
      c.disabled = k > step;
      if (k === step) c.setAttribute('aria-current', 'step'); else c.removeAttribute('aria-current');
    });
    bar.style.transform = `scaleX(${(step + 1) / panels.length})`;
    stepOf.textContent = txt.stepOf.replace('{n}', step + 1).replace('{total}', panels.length);
    btnBack.hidden = step === 0;
    btnNext.hidden = step === panels.length - 1;
    btnSubmit.hidden = step !== panels.length - 1;
    nextUp.textContent = step < panels.length - 1 ? txt.nextUp.replace('{step}', txt.steps[step + 1]) : '';
    summary.textContent = '';
    if (step === 4) prefill();
    if (step === panels.length - 1) renderSummary();
    if (!focus) return;
    root.querySelector('.reg-progress').scrollIntoView({ behavior: reduce() ? 'auto' : 'smooth', block: 'start' });
    const legend = panels[step].querySelector('legend');
    legend.tabIndex = -1;
    legend.focus({ preventScroll: true });
  }

  btnNext.addEventListener('click', () => { if (checkScope(panels[step])) goTo(step + 1); });
  btnBack.addEventListener('click', () => goTo(step - 1));
  crumbs.forEach((c, k) => c.addEventListener('click', () => { if (k < step) goTo(k); }));

  // ---- summary ------------------------------------------------------------
  const S = txt.summary;
  function lineLabel(item) {
    if (item.key === 'registration') return `${S.registration}: ${txt.congress.categories[item.id]} (${txt.congress[period]})`;
    if (item.key === 'stay') {
      const h = cfg.hotels.find((x) => x.id === item.id);
      return `${S.stay}: ${h.name}, ${txt.stay[val('room')]}, ${txt.stay.nights.replace('{n}', item.nights)}${item.people === 2 ? `, ${txt.stay.withCompanion}` : ''}`;
    }
    if (item.key === 'transfer') return `${S.transfer} (${item.legs === 2 ? txt.extras.transferBoth : val('transfer') === 'arrival' ? txt.extras.transferArrival : txt.extras.transferDeparture})`;
    if (item.key === 'course') return `${S.course}: ${txt.extras.courseNames[item.id]}`;
    return `${S.gala}${item.guests ? ` (+${item.guests})` : ''}`;
  }
  const EDIT = { registration: 1, stay: 2, transfer: 3, course: 3, gala: 3 };

  function renderSummary() {
    const { items, total } = computePrice(cfg, selection(), today);
    const rows = items.map((it) => `<tr><td>${esc(lineLabel(it))}</td><td class="num">${money(it.amount)}</td>
      <td><button type="button" class="btn-link" data-goto="${EDIT[it.key]}">${esc(S.edit)}</button></td></tr>`).join('');
    const noStay = val('stay') !== 'yes' ? `<p class="field-hint">${esc(txt.stay.skipped)}</p>` : '';
    form.querySelector('[data-summary-table]').innerHTML = `<h3>${esc(S.title)}</h3>
      <table class="reg-table"><thead><tr><th scope="col">${esc(S.item)}</th><th scope="col" class="num">${esc(S.amount)}</th><th><span class="sr-only">${esc(S.edit)}</span></th></tr></thead>
      <tbody>${rows}</tbody><tfoot><tr><th scope="row">${esc(S.total)}</th><td class="num">${money(total)}</td><td></td></tr></tfoot></table>${noStay}`;
  }
  form.addEventListener('click', (e) => {
    const b = e.target.closest('[data-goto]');
    if (b) goTo(Number(b.dataset.goto));
  });

  // ---- submit -------------------------------------------------------------
  // While registration.json says draft this is a preview: nothing is sent. Otherwise the
  // answers go to api/register.php, which checks them again and prices them itself.
  const api = root.dataset.api;
  const status = form.querySelector('.form-status');
  let sending = false;
  const token = () => {
    try {
      let t = sessionStorage.getItem(`${STORE}-token`);
      if (!t) { t = [...crypto.getRandomValues(new Uint8Array(16))].map((b) => b.toString(16).padStart(2, '0')).join(''); sessionStorage.setItem(`${STORE}-token`, t); }
      return t;
    } catch { return [...crypto.getRandomValues(new Uint8Array(16))].map((b) => b.toString(16).padStart(2, '0')).join(''); }
  };

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    if (sending) return;
    if (step !== panels.length - 1) { btnNext.click(); return; }
    if (!checkScope(panels[step])) return;
    if (val('website')) return; // honeypot: bots fill every field
    if (cfg.draft || !api) { showDone(computePrice(cfg, selection(), today).total, null); return; }

    sending = true;
    const label = btnSubmit.innerHTML;
    btnSubmit.disabled = true;
    btnSubmit.textContent = E.sending;
    status.textContent = '';
    let res = null;
    let body = null;
    try {
      res = await fetch(api, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({ ...collect(), lang, token: token() }),
      });
      body = await res.json().catch(() => null);
    } catch { /* network down: falls through to the server message */ }
    sending = false;
    btnSubmit.disabled = false;
    btnSubmit.innerHTML = label;

    if (res?.ok && body?.ok) {
      try { localStorage.removeItem(STORE); sessionStorage.removeItem(`${STORE}-token`); } catch { /* storage blocked */ }
      showDone(body.total, body.ref);
      return;
    }
    if (res?.status === 422 && body?.errors) { showServerErrors(body.errors); return; }
    status.textContent = body?.error === 'closed' ? E.closed : body?.error === 'rate' ? E.busy : E.server;
  });

  // The server found a problem the browser did not: open the step holding the first
  // field it names and mark every named field there.
  function showServerErrors(errors) {
    const names = Object.keys(errors);
    const at = (n) => form.querySelector(`#rf-${n}`) ?? form.elements[n]?.[0] ?? form.elements[n];
    const first = names.map(at).find(Boolean);
    const target = first?.closest('[data-panel]');
    if (target) goTo(panels.indexOf(target));
    for (const n of names) {
      const el = at(n);
      if (!el) continue;
      const msg = E[errors[n]] ?? errors[n];
      const group = el.closest('fieldset.choice-group[id]');
      setError(n, group ? [...group.querySelectorAll('input')] : [el], msg);
    }
    summary.textContent = `${summary.dataset.summary} (${names.length})`;
    if (first && !first.closest('[hidden]')) first.focus();
    if (!target) status.textContent = Object.values(errors).map((m) => E[m] ?? m).join(' ');
  }

  function showDone(total, sentRef) {
    const D = txt.done;
    const foreign = val('nationality') === 'foreign';
    const acc = cfg.bank.accounts.find((a) => a.for === (foreign ? 'foreign' : 'citizen')) ?? cfg.bank.accounts[0];
    const ref = sentRef ?? `${cfg.refPrefix}-0000`;
    const iban = acc.iban.replace(/(.{4})/g, '$1 ').trim();
    const done = root.querySelector('.reg-done');
    done.innerHTML = `${sentRef ? '' : `<p class="reg-draft">${esc(D.draftMsg)}</p>`}
      <h2>${esc(D.title)}</h2>
      <dl class="reg-dl">
        <div><dt>${esc(D.ref)}</dt><dd>${esc(ref)}</dd></div>
        <div><dt>${esc(D.total)}</dt><dd>${money(total)}</dd></div>
      </dl>
      <p>${esc(D.pay.replace('{days}', cfg.payment.dueDays))}</p>
      <p class="reg-code">${esc(`${ref} ${val('firstName')} ${val('lastName')}`)}</p>
      <dl class="reg-dl">
        <div><dt>${esc(D.holder)}</dt><dd>${esc(cfg.bank.holder)}</dd></div>
        <div><dt>${esc(D.bank)}</dt><dd>${esc(`${acc.bank} (${acc.currency})`)}</dd></div>
        <div><dt>${esc(D.iban)}</dt><dd class="reg-iban">${esc(iban)}</dd></div>
      </dl>
      <button type="button" class="btn btn-ghost btn-sm reg-copy" data-copy="${esc(acc.iban)}">${esc(D.copy)}</button>
      ${sentRef ? `<p>${esc(D.mail)}</p>` : ''}`;
    root.querySelector('.reg-layout').hidden = true;
    done.hidden = false;
    done.focus();
    done.querySelector('[data-copy]').addEventListener('click', async (ev) => {
      try { await navigator.clipboard.writeText(ev.currentTarget.dataset.copy); } catch { return; }
      const toast = document.querySelector('.toast');
      if (!toast) return;
      toast.textContent = D.copied;
      toast.classList.add('show');
      setTimeout(() => toast.classList.remove('show'), 2600);
    });
  }

  // ---- draft kept in this browser ------------------------------------------
  const collect = () => {
    const out = {};
    for (const el of form.elements) {
      if (!el.name || el.name === 'website') continue;
      if (el.type === 'radio') { if (el.checked) out[el.name] = el.value; } else if (el.type === 'checkbox') {
        if (el.name === 'courses') { if (el.checked) (out.courses ||= []).push(el.value); } else out[el.name] = el.checked;
      } else out[el.name] = el.value;
    }
    return out;
  };
  const save = () => {
    try { localStorage.setItem(STORE, JSON.stringify(collect())); } catch { /* storage blocked */ }
  };
  try {
    const saved = JSON.parse(localStorage.getItem(STORE) || 'null');
    if (saved) {
      for (const el of form.elements) {
        if (!el.name || !(el.name in saved)) continue;
        const v = saved[el.name];
        if (el.type === 'radio') el.checked = el.value === v;
        else if (el.type === 'checkbox') el.checked = Array.isArray(v) ? v.includes(el.value) : Boolean(v);
        else el.value = v;
      }
    }
    prefillEls.forEach((el) => { if (el.value.trim() && el.value !== prefillValue[el.dataset.prefill]()) el.dataset.edited = ''; });
  } catch { /* storage blocked or bad JSON: start empty */ }

  form.addEventListener('input', refresh);
  form.addEventListener('change', () => { refresh(); save(); });
  form.addEventListener('input', save);
  refresh();
  goTo(0, { focus: false });
}

function esc(s) {
  return String(s).replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' })[c]);
}
