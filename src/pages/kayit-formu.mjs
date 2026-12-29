import { readFileSync } from 'node:fs';
import { esc } from '../i18n.mjs';
import { icon } from '../icons.mjs';
import { bareHeader } from '../chrome.mjs';

// Multi-step registration form. Prices, dates and bank accounts come from
// content/registration.json; while it says draft:true the form only previews.
const cfg = JSON.parse(readFileSync(new URL('../../content/registration.json', import.meta.url), 'utf8'));

const req = ' <span aria-hidden="true">*</span>';
const show = (cond) => (cond ? ` data-show="${esc(cond)}" hidden` : '');
const hint = (id, text) => (text ? `<p class="field-hint" id="rf-${id}-hint">${esc(text)}</p>` : '');
const desc = (id, h) => `aria-describedby="${h ? `rf-${id}-hint ` : ''}rf-${id}-err"`;
const err = (id) => `<p class="field-err" id="rf-${id}-err"></p>`;

function input(id, label, o = {}) {
  const { type = 'text', required = true, wide = false, auto = '', mode = '', max = '', check = '', when = '', help = '', attrs = '', ph = '' } = o;
  return `<div class="field${wide ? ' field-wide' : ''}"${show(when)}>
      <label for="rf-${id}">${esc(label)}${required ? req : ''}</label>
      <input id="rf-${id}" name="${id}" type="${type}"${required ? ' required aria-required="true"' : ''} ${desc(id, help)}${auto ? ` autocomplete="${auto}"` : ''}${mode ? ` inputmode="${mode}"` : ''}${max ? ` maxlength="${max}"` : ''}${check ? ` data-check="${check}"` : ''}${ph ? ` placeholder="${esc(ph)}"` : ''}${attrs}>
      ${hint(id, help)}${err(id)}
    </div>`;
}

function textarea(id, label, { required = false, when = '' } = {}) {
  return `<div class="field field-wide"${show(when)}>
      <label for="rf-${id}">${esc(label)}${required ? req : ''}</label>
      <textarea id="rf-${id}" name="${id}" rows="3"${required ? ' required aria-required="true"' : ''} ${desc(id)}></textarea>
      ${err(id)}
    </div>`;
}

function select(id, label, options, { placeholder = '', required = true, wide = false, when = '' } = {}) {
  const opts = options.map(([v, l]) => `<option value="${esc(v)}">${esc(l)}</option>`).join('');
  return `<div class="field${wide ? ' field-wide' : ''}"${show(when)}>
      <label for="rf-${id}">${esc(label)}${required ? req : ''}</label>
      <select id="rf-${id}" name="${id}"${required ? ' required aria-required="true"' : ''} ${desc(id)}>${placeholder ? `<option value="">${esc(placeholder)}</option>` : ''}${opts}</select>
      ${err(id)}
    </div>`;
}

// A radio group is one fieldset; its error sits under the options.
function radios(id, label, options, { required = true, checked = '', when = '', cls = '' } = {}) {
  // extra: one line under the label, or a list of lines (only the first is replaced at run time).
  const extras = (v, extra) => [].concat(extra).filter(Boolean)
    .map((line, i) => `<span class="choice-extra"${i ? '' : ` data-extra="${esc(v)}"`}>${esc(line)}</span>`).join('');
  const items = options.map(([v, l, extra = '']) => `<label class="choice">
        <input type="radio" name="${id}" value="${esc(v)}"${v === checked ? ' checked' : ''}${required ? ' required' : ''}>
        <span class="choice-text">${esc(l)}${extras(v, extra)}</span>
      </label>`).join('');
  return `<fieldset class="field field-wide choice-group" id="rf-${id}" aria-describedby="rf-${id}-err"${show(when)}>
      <legend>${esc(label)}${required ? req : ''}</legend>
      <div class="choices ${cls}">${items}</div>
      ${err(id)}
    </fieldset>`;
}

function checkbox(id, label, { value = 'yes', required = false, when = '', name = id, link = '' } = {}) {
  return `<div class="field field-wide"${show(when)}>
      <label class="check">
        <input type="checkbox" id="rf-${id}" name="${name}" value="${esc(value)}"${required ? ' required aria-required="true"' : ''} aria-describedby="rf-${id}-err">
        <span>${esc(label)}${required ? req : ''}${link}</span>
      </label>
      ${err(id)}
    </div>`;
}

const tl = (n) => `${n.toLocaleString('tr-TR')} ₺`;
const fmtDate = (iso, lang) => new Date(`${iso}T12:00:00Z`).toLocaleDateString(lang === 'en' ? 'en-GB' : 'tr-TR', { day: 'numeric', month: 'long', year: 'numeric', timeZone: 'UTC' });

export default (t, ctx) => {
  // A focused page: no header bar, the form starts at the top.
  if (ctx.header) ctx.header = () => bareHeader(t);
  const r = t('registration');
  const p = r.personal, c = r.congress, s = r.stay, x = r.extras, inv = r.invoice, sm = r.summary;
  const d = cfg.dates;
  const panel = (i, body) => `<fieldset class="reg-panel" data-panel="${i}"${i ? ' hidden' : ''}>
      <legend class="reg-legend"><span class="reg-legend-n">${esc(r.stepOf.replace('{n}', String(i + 1)).replace('{total}', String(r.steps.length)))}</span>${esc(r.steps[i])}</legend>
      <div class="field-grid">${body}</div>
    </fieldset>`;
  const readLink = `<a class="check-link" href="#" data-soon>${esc(sm.linkText)}</a>`;

  const steps = [
    // 1. Personal
    `${select('title', p.title, p.titles.map((v) => [v, v]), { placeholder: p.select })}
     <div class="field-gap" aria-hidden="true"></div>
     ${input('firstName', p.firstName, { auto: 'given-name' })}
     ${input('lastName', p.lastName, { auto: 'family-name' })}
     ${radios('nationality', p.nationality, [['citizen', p.citizen], ['foreign', p.foreign]], { checked: 'citizen', cls: 'choices-seg' })}
     ${input('tckn', p.tckn, { mode: 'numeric', max: 11, check: 'tckn', when: 'nationality=citizen', auto: 'off' })}
     ${input('passport', p.passport, { when: 'nationality=foreign', auto: 'off' })}
     ${input('birthDate', p.birthDate, { mode: 'numeric', max: 10, check: 'birthDate', auto: 'bday', ph: p.datePlaceholder, attrs: ' data-datemask' })}
     ${input('email', p.email, { type: 'email', check: 'email', auto: 'email' })}
     ${input('email2', p.email2, { type: 'email', check: 'email2', auto: 'email', attrs: ' data-nopaste' })}
     ${input('phone', p.phone, { type: 'tel', check: 'phone', auto: 'tel', help: p.phoneHint })}
     ${select('profession', p.profession, p.professions.map((v) => [v, v]), { placeholder: p.select })}
     ${input('institution', p.institution, { auto: 'organization' })}
     ${input('city', p.city, { auto: 'address-level2' })}`,
    // 2. Congress
    `${radios('category', c.category, cfg.categories.map((k) => [k.id, c.categories[k.id], tl(k.early)]), { cls: 'choices-cards' })}
     <div class="field field-wide reg-period"><p><strong>${esc(c.period)}:</strong> <span data-period data-early="${esc(c.early)}" data-normal="${esc(c.normal)}">${esc(c.early)}</span></p>
       <p class="field-hint">${esc(c.periodNote.replace('{date}', fmtDate(d.earlyDeadline, ctx.lang)))}</p></div>
     ${radios('abstract', c.abstract, [['no', c.no], ['yes', c.yes]], { checked: 'no', cls: 'choices-seg' })}
     ${input('abstractNo', c.abstractNo, { required: false, when: 'abstract=yes' })}`,
    // 3. Accommodation
    `${radios('stay', s.want, [['no', c.no], ['yes', c.yes]], { cls: 'choices-seg' })}
     ${radios('hotel', s.hotel, cfg.hotels.map((h) => [h.id, h.name, [s.singlePrice.replace('{p}', tl(h.single)), s.doublePrice.replace('{p}', tl(h.double))]]), { when: 'stay=yes', cls: 'choices-cards' })}
     ${radios('room', s.room, [['single', s.single], ['double', s.double]], { when: 'stay=yes', cls: 'choices-seg' })}
     ${radios('roommateType', s.roommateType, [['participant', s.rmParticipant], ['companion', s.rmCompanion]], { when: 'stay=yes;room=double', cls: 'choices-seg' })}
     ${input('companionName', s.companionName, { wide: true, when: 'stay=yes;room=double;roommateType=companion', help: s.companionHint })}
     ${input('roommate', s.roommate, { required: false, wide: true, when: 'stay=yes;room=double;roommateType=participant', help: s.roommateHint })}
     ${checkbox('matchOk', s.matchOk, { required: true, when: 'stay=yes;room=double;roommateType=participant;roommate=' })}
     ${input('checkIn', s.checkIn, { type: 'date', when: 'stay=yes', attrs: ` min="${d.stayMin}" max="${d.stayMax}"` })}
     ${input('checkOut', s.checkOut, { type: 'date', check: 'dates', when: 'stay=yes', attrs: ` min="${d.stayMin}" max="${d.stayMax}"` })}
     <p class="field field-wide reg-nights" data-show="stay=yes" hidden><output data-nights data-label="${esc(s.nights)}"></output></p>`,
    // 4. Extras
    `${radios('transfer', x.transfer, [['none', x.transferNone], ['arrival', x.transferArrival], ['departure', x.transferDeparture], ['both', x.transferBoth]], { checked: 'none' })}
     <div class="field field-wide"${show('transfer=arrival|departure|both')}><div class="choices"><label class="choice">
       <input type="checkbox" id="rf-flightLater" name="flightLater" value="yes">
       <span class="choice-text">${esc(x.flightLater)}<span class="choice-extra">${esc(x.flightLaterNote)}</span></span></label></div></div>
     ${input('flightNo', x.flightNo, { required: false, when: 'transfer=arrival|departure|both;flightLater=false' })}
     <div class="field-gap" aria-hidden="true"></div>
     ${input('arrivalTime', x.arrivalTime, { type: 'time', required: false, when: 'transfer=arrival|both;flightLater=false' })}
     ${input('departureTime', x.departureTime, { type: 'time', required: false, when: 'transfer=departure|both;flightLater=false' })}
     <fieldset class="field field-wide choice-group" id="rf-courses" aria-describedby="rf-courses-err"><legend>${esc(x.courses)}</legend><div class="choices">
       ${cfg.extras.courses.map((k) => `<label class="choice"><input type="checkbox" name="courses" value="${esc(k.id)}"><span class="choice-text">${esc(x.courseNames[k.id])}<span class="choice-extra">${tl(k.price)}</span></span></label>`).join('')}
     </div>${err('courses')}</fieldset>
     ${checkbox('gala', `${x.gala} (${tl(cfg.extras.gala.price)})`)}
     ${select('guests', x.guests, Array.from({ length: cfg.extras.gala.maxGuests + 1 }, (_, i) => [String(i), String(i)]), { required: false, when: 'gala' })}`,
    // 5. Invoice
    `${radios('invType', inv.type, [['personal', inv.personal], ['corporate', inv.corporate]], { checked: 'personal', cls: 'choices-seg' })}
     ${input('invName', inv.name, { when: 'invType=personal', auto: 'name', attrs: ' data-prefill="name"' })}
     ${input('invTckn', inv.tckn, { mode: 'numeric', max: 11, check: 'tckn', when: 'invType=personal;nationality=citizen', auto: 'off', attrs: ' data-prefill="tckn"' })}
     ${input('company', inv.company, { wide: true, when: 'invType=corporate', auto: 'organization' })}
     ${input('taxOffice', inv.taxOffice, { when: 'invType=corporate' })}
     ${input('taxNo', inv.taxNo, { mode: 'numeric', max: 10, check: 'taxNo', when: 'invType=corporate' })}
     ${checkbox('efatura', inv.efatura, { when: 'invType=corporate' })}
     ${textarea('invAddress', inv.address, { required: true })}
     ${radios('payer', inv.payer, Object.entries(inv.payers), { checked: 'self' })}
     ${input('sponsorName', inv.sponsorName, { wide: true, when: 'payer=sponsor' })}`,
    // 6. Summary and consent
    `<div class="field-wide reg-summary" data-summary-table></div>
     ${checkbox('kvkk', sm.kvkk, { required: true, link: ` ${readLink}` })}
     ${checkbox('terms', sm.terms, { required: true, link: ` ${readLink}` })}
     ${checkbox('marketing', sm.marketing)}
     <div class="hp" aria-hidden="true"><label for="rf-website">Website</label><input id="rf-website" name="website" tabindex="-1" autocomplete="off"></div>`,
  ];

  // Text the module needs at run time; config travels with it so prices have one source.
  const data = JSON.stringify({ cfg, txt: { steps: r.steps, stepOf: r.stepOf, nextUp: r.nextUp, err: r.err, summary: sm, stay: s, done: r.done, congress: c, extras: x, invoice: inv } })
    .replace(/</g, '\\u003c');

  return `<section class="section inner reg" data-module="registration" data-api="${ctx.prefix}api/register.php" aria-labelledby="page-title">
  <div class="wrap">
    <h1 id="page-title" class="sr-only">${esc(t('pages.kayit-formu.title'))}</h1>
    <div class="reg-layout">
      <aside class="reg-aside">
        <nav class="reg-progress" aria-label="${esc(t('pages.kayit-formu.title'))}">
          <p class="reg-stepof" data-stepof aria-live="polite">${esc(r.stepOf.replace('{n}', '1').replace('{total}', String(r.steps.length)))}</p>
          <div class="reg-bar" aria-hidden="true"><span data-bar></span></div>
          <ol class="reg-steps">${r.steps.map((name, i) => `<li><button type="button" class="reg-step" data-jump="${i}" title="${esc(r.jumpTo)}"${i ? ' disabled' : ' aria-current="step"'}><span class="reg-step-n"><span class="reg-step-i">${i + 1}</span>${icon('check', 'ic reg-step-ok')}</span><span class="reg-step-t">${esc(name)}</span></button></li>`).join('')}</ol>
        </nav>
        <div class="reg-total" aria-live="polite">
          <p class="reg-total-l">${esc(r.liveTotal)}</p>
          <p class="reg-total-v" data-live-total>0 ₺</p>
          <p class="reg-total-n">${esc(r.liveTotalNote)}</p>
        </div>
      </aside>
      <form class="reg-form" novalidate aria-label="${esc(t('pages.kayit-formu.title'))}">
        <p class="reg-req">${esc(r.required)}</p>
        <p class="form-summary" role="alert" data-summary="${esc(r.errSummary)}"></p>
        ${steps.map((body, i) => panel(i, body)).join('\n')}
        <div class="reg-nav">
          <button type="button" class="reg-back" data-back hidden>${icon('arrow', 'ic reg-back-ic')}${esc(r.back)}</button>
          <div class="reg-nav-go">
            <p class="reg-next-up" data-next-up></p>
            <p class="reg-nav-total"><span>${esc(r.liveTotal)}</span> <strong data-live-total>0 ₺</strong></p>
            <button type="button" class="btn btn-primary reg-go" data-next>${esc(r.next)}${icon('arrow')}</button>
            <button type="submit" class="btn btn-primary reg-go reg-send" data-submit hidden>${esc(r.submit)}${icon('arrow')}</button>
          </div>
        </div>
        <p class="reg-saved">${esc(r.draftSaved)}</p>
        <p class="form-status" role="status" aria-live="polite"></p>
      </form>
    </div>
    <div class="reg-done" data-done hidden tabindex="-1"></div>
  </div>
  <script type="application/json" id="reg-data">${data}</script>
</section>`;
};
