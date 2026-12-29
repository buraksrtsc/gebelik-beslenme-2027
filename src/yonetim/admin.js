// Confirmation dialogs for buttons with data-confirm, print buttons (no inline JS, CSP-safe).
document.addEventListener('click', (e) => {
  const b = e.target.closest('[data-confirm]');
  if (b && !window.confirm(b.dataset.confirm)) return e.preventDefault();
  if (e.target.closest('[data-print]')) window.print();
});
// Prevent double submits: disable the button once the form is on its way.
document.addEventListener('submit', (e) => {
  if (e.defaultPrevented) return;
  const b = e.submitter;
  if (b && b.formTarget) return; // preview opens in the frame below; the form stays usable
  // Filter form: leave empty boxes out of the address so the link stays short.
  if (e.target.matches('[data-clean]')) {
    for (const i of e.target.elements) if (i.name && !i.value) i.disabled = true;
  }
  setTimeout(() => { if (b && !e.defaultPrevented) b.disabled = true; }, 0);
});
// Bulk mail: send the next ten by itself while the page stays open.
const auto = document.querySelector('form[data-auto]');
if (auto) setTimeout(() => auto.requestSubmit(), 700);
// Coming back with the browser's back button: everything works again.
window.addEventListener('pageshow', (e) => {
  if (e.persisted) document.querySelectorAll('form [disabled]:not([data-off])').forEach((i) => { i.disabled = false; });
});

// Registration list: filters apply by themselves. The server draws the page, this swaps the parts that changed.
const live = document.querySelector('[data-live]');
if (live) {
  const phone = window.matchMedia('(max-width: 760px)');
  const $ = (q) => live.querySelector(q);
  const all = (q) => [...live.querySelectorAll(q)];
  const TR = { İ: 'i', I: 'i', ı: 'i', ç: 'c', Ç: 'c', ğ: 'g', Ğ: 'g', ö: 'o', Ö: 'o', ş: 's', Ş: 's', ü: 'u', Ü: 'u' };
  const fold = (s) => s.replace(/./gsu, (c) => TR[c] ?? (c.toLowerCase().length === c.length ? c.toLowerCase() : c));
  const words = (s) => fold(s).split(/\s+/).filter(Boolean);
  const make = (tag, text, cls = '') => Object.assign(document.createElement(tag), { textContent: text, className: cls });
  let wait, call;

  // Paint the letters that match the search.
  const paint = (el, find) => {
    if (!find.length) return;
    const walk = document.createTreeWalker(el, NodeFilter.SHOW_TEXT);
    const nodes = [];
    while (walk.nextNode()) nodes.push(walk.currentNode);
    for (const node of nodes) {
      const text = node.data;
      const low = fold(text);
      const hit = new Uint8Array(text.length);
      for (const w of find) for (let i = low.indexOf(w); i > -1; i = low.indexOf(w, i + w.length)) hit.fill(1, i, i + w.length);
      if (!hit.includes(1)) continue;
      const out = document.createDocumentFragment();
      for (let i = 0; i < text.length;) {
        let end = i + 1;
        while (end < text.length && hit[end] === hit[i]) end++;
        out.append(hit[i] ? make('mark', text.slice(i, end)) : text.slice(i, end));
        i = end;
      }
      node.replaceWith(out);
    }
  };

  const field = (key) => $(`[data-field="${key}"]`);
  const used = (set) => [...set.querySelectorAll('input')].some((i) => (i.type === 'checkbox' ? i.checked : i.value));
  const dress = () => {
    const find = words($('[name=q]').value);
    all('td.ara').forEach((td) => paint(td, find));
    all('.flds [data-f]').forEach((b) => b.classList.toggle('has', used(field(b.dataset.f))));
  };
  const setup = () => {
    if (phone.matches) $('[name=q]').placeholder = $('[name=q]').dataset.short;
    dress();
  };

  // The list for an address; an expired session or an error opens the address itself.
  const get = async (url) => {
    call?.abort();
    call = new AbortController();
    live.classList.add('busy');
    try {
      const r = await fetch(url, { signal: call.signal });
      const doc = new DOMParser().parseFromString(await r.text(), 'text/html');
      if (!r.ok || !doc.querySelector('[data-live]')) throw new Error('no list');
      live.classList.remove('busy');
      const tools = document.querySelector('.head .tools');
      if (tools) tools.replaceWith(doc.querySelector('.head .tools'));
      return doc.querySelector('[data-live]');
    } catch (e) {
      if (e.name !== 'AbortError') location.href = url;
      return null;
    }
  };
  const say = () => { const c = $('[data-total]'); if (c) $('[role=status]').textContent = c.textContent + ' kayıt'; };

  // A box changed: keep the form, renew everything around it.
  const update = async () => {
    clearTimeout(wait);
    const q = new URLSearchParams();
    for (const [k, v] of new FormData($('form.finder'))) if (v.trim()) q.append(k, v);
    const next = await get('?' + q);
    if (!next) return;
    for (const part of ['.tabbar', '.chips', '.result']) $(part).replaceWith(next.querySelector(part));
    const count = new Map([...next.querySelectorAll('[data-n]')].map((n) => [n.dataset.n, n.textContent]));
    all('[data-n]').forEach((n) => { n.textContent = count.get(n.dataset.n) ?? '0'; });
    all('[data-total]').forEach((n) => { n.textContent = next.querySelector('[data-total]').textContent; });
    live.dataset.url = next.dataset.url;
    history.replaceState(null, '', next.dataset.url);
    dress();
    say();
    place();
  };
  // A link (tab, chip, page number): the whole box is new.
  const visit = async (url, push = true) => {
    const next = await get(url);
    if (!next) return;
    live.replaceChildren(...next.childNodes);
    live.dataset.url = next.dataset.url;
    if (push) history.pushState(null, '', next.dataset.url);
    document.documentElement.classList.remove('kilit');
    setup();
    say();
    live.focus({ preventScroll: true });
  };
  window.addEventListener('popstate', () => visit(location.href, false));

  /* Windows */
  const pick = (key) => {
    all('.two [data-field]').forEach((f) => f.classList.toggle('on', f.dataset.field === key));
    all('.two [data-f]').forEach((b) => b.classList.toggle('on', b.dataset.f === key));
    $('.two .r').scrollTop = 0;
  };
  const title = (key) => { $('.two .hd b').textContent = key ? field(key).querySelector('legend').textContent : 'Filtre ekle'; };
  // The small editor stands under its chip.
  const place = () => {
    const win = $('.two.one');
    if (!win) return;
    const chip = $(`[data-edit="${win.dataset.key}"]`)?.closest('.chip');
    if (!chip) return;
    chip.classList.add('open');
    const bar = $('.bar').getBoundingClientRect();
    const at = chip.getBoundingClientRect();
    win.style.top = at.bottom - bar.top + 8 + 'px';
    win.style.left = Math.max(0, Math.min(at.left - bar.left, bar.width - 336)) + 'px';
  };
  const shut = (focus) => {
    const drop = $('.drop[open]');
    if (!drop) return;
    drop.open = false;
    const win = $('.two');
    const key = win.classList.contains('one') && win.dataset.key;
    win.classList.remove('one', 'step');
    win.removeAttribute('style');
    all('.chip.open').forEach((c) => c.classList.remove('open'));
    document.documentElement.classList.remove('kilit');
    if (focus) ((key && $(`[data-edit="${key}"]`)) || drop.querySelector('summary')).focus();
  };
  const edit = (key) => {
    const win = $('.two');
    const same = win.classList.contains('one') && win.dataset.key === key;
    shut();
    if (same || !field(key)) return;
    win.classList.add('one');
    win.dataset.key = key;
    pick(key);
    title(key);
    $('.add').open = true;
    place();
    if (!phone.matches) field(key).querySelector('input')?.focus({ preventScroll: true });
  };
  live.addEventListener('toggle', (e) => {
    const drop = e.target;
    if (!drop.open) return;
    document.documentElement.classList.toggle('kilit', phone.matches);
    // A window that ends below the screen: move the page up, but never past the bar it hangs from.
    const low = drop.querySelector('.pop').getBoundingClientRect().bottom + 16 - innerHeight;
    if (!phone.matches && low > 0) scrollBy(0, Math.min(low, $('.bar').getBoundingClientRect().top));
    if (!drop.matches('.add') || $('.two.one')) return;
    title();
    $('[data-fields]').value = '';
    hits();
    const list = all('.flds [data-f]');
    pick((list.find((b) => b.classList.contains('has')) ?? list.find((b) => field(b.dataset.f).querySelector('.opt')) ?? list[0]).dataset.f);
    if (!phone.matches) $('[data-fields]').focus({ preventScroll: true });
  }, true);
  document.addEventListener('click', (e) => {
    const drop = $('.drop[open]');
    if (!drop || drop.contains(e.target) || (!phone.matches && e.target.closest('[data-edit]'))) return;
    shut();
    if (phone.matches) { e.preventDefault(); e.stopPropagation(); }
  }, true);
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape') shut(true); });

  // Search over the field names and their options.
  const hits = () => {
    const find = words($('[data-fields]').value);
    const box = $('.hits');
    box.hidden = !find.length;
    $('.flds').hidden = !!find.length;
    if (!find.length) return;
    const fits = (s) => find.every((w) => fold(s).includes(w));
    const row = (key, label, value) => {
      const b = Object.assign(make('button', ''), { type: 'button' });
      const name = make('span', label);
      paint(name, find);
      b.append(name);
      b.dataset.f = key;
      if (value !== undefined) { b.dataset.v = value; b.append(make('small', field(key).querySelector('legend').textContent)); }
      return b;
    };
    const names = all('.flds [data-f]').filter((b) => fits(b.textContent)).map((b) => row(b.dataset.f, b.textContent));
    const opts = all('.two .opt').filter((o) => fits(o.querySelector('span').textContent))
      .map((o) => row(o.closest('[data-field]').dataset.field, o.querySelector('span').textContent, o.querySelector('input').value));
    box.replaceChildren(...(names.length ? [make('h4', 'Alanlar'), ...names] : []), ...(opts.length ? [make('h4', 'Seçenekler'), ...opts.slice(0, 40)] : []));
    if (!box.children.length) box.append(make('p', 'Böyle bir alan veya seçenek yok.'));
  };

  live.addEventListener('input', (e) => {
    if (e.target.matches('[data-fields]')) return hits();
    clearTimeout(wait);
    wait = setTimeout(update, e.target.type === 'checkbox' ? 0 : 300);
  });
  live.addEventListener('submit', (e) => {
    e.preventDefault();
    if ($('.drop[open]')) shut(!phone.matches);
    if (phone.matches) document.activeElement?.blur();
    update();
  });
  live.addEventListener('keydown', (e) => {
    if (e.key !== 'Enter' || !e.target.matches('[data-fields]')) return;
    e.preventDefault();
    $('.hits:not([hidden]) button')?.click();
  });
  live.addEventListener('click', (e) => {
    const a = e.target.closest('.tabbar a, .chips a, .pager a, a[data-reset]');
    if (a && !e.ctrlKey && !e.metaKey && !e.shiftKey) {
      e.preventDefault();
      if (a.closest('.pager')) live.scrollIntoView();
      return visit(a.href);
    }
    const b = e.target.closest('button');
    if (!b) return;
    if (b.dataset.edit) return edit(b.dataset.edit);
    if (b.matches('[data-close]')) return shut();
    if (b.matches('[data-back]')) { $('.two').classList.remove('step'); return title(); }
    if (b.dataset.f) {
      pick(b.dataset.f);
      if (phone.matches) { $('.two').classList.add('step'); title(b.dataset.f); }
      if (b.dataset.v === undefined) return;
      const box = [...field(b.dataset.f).querySelectorAll('input')].find((i) => i.value === b.dataset.v);
      if (!box.checked) { box.checked = true; update(); }
      return;
    }
    if (b.matches('[data-clear]')) {
      field($('.two').dataset.key).querySelectorAll('input').forEach((i) => { if (i.type === 'checkbox') i.checked = false; else i.value = ''; });
      shut();
      update();
    }
  });

  document.documentElement.classList.add('js');
  setup();
}

// Bulk mail: only the ticked people get it. The hidden list, the button and its question follow the ticks.
const pick = document.querySelector('.pick');
if (pick) {
  const form = pick.closest('form');
  const send = form.querySelector('[data-send]');
  const boxes = [...pick.querySelectorAll('input[type="checkbox"]')];
  const sync = () => {
    const ids = boxes.filter((b) => b.checked).map((b) => b.value);
    const n = ids.length;
    form.elements.ids.value = ids.join(',');
    pick.querySelector('[data-count]').textContent = `${n} / ${boxes.length} seçili`;
    form.querySelector('[data-picked]').textContent = `${n} kişi`;
    send.textContent = n ? send.dataset.send.replace('{n}', n) : send.dataset.empty;
    send.dataset.confirm = send.dataset.ask.replace('{n}', n);
    send.disabled = !n;
    send.toggleAttribute('data-off', !n);
  };
  pick.addEventListener('change', sync);
  pick.addEventListener('click', (e) => {
    const b = e.target.closest('[data-pick]');
    if (!b) return;
    // "Select all" leaves cancelled ones to be ticked by hand, unless the list holds only those.
    const live = boxes.filter((i) => !i.hasAttribute('data-cancelled'));
    if (b.dataset.pick === 'all') (live.length ? live : boxes).forEach((i) => { i.checked = true; });
    else boxes.forEach((i) => { i.checked = false; });
    sync();
  });
  window.addEventListener('pageshow', sync); // the browser may bring ticks back
  sync();
}
