// Dev-only panel (open the page with ?ayar): drag sliders to place and size the countdown card,
// then copy the values. Nothing is saved to the site; values persist in this browser only.
const cd = document.querySelector('.hero-cd');
if (cd) {
  const KEY = 'cd-tuner';
  const knobs = [
    { k: '--cd-x', label: 'Sağa / sola (px)', min: -900, max: 300, step: 1, unit: 'px', v: 0 },
    { k: '--cd-y', label: 'Yukarı / aşağı (px)', min: -400, max: 400, step: 1, unit: 'px', v: 0 },
    { k: '--cd-s', label: 'Boyut (%)', min: 50, max: 160, step: 1, unit: '', v: 77, scale: 0.01 },
  ];
  let saved = {};
  try { saved = JSON.parse(localStorage.getItem(KEY) || '{}'); } catch {}
  const box = document.createElement('div');
  box.style.cssText = 'position:fixed;right:16px;bottom:16px;z-index:9999;width:280px;padding:16px;border-radius:16px;background:#fff;color:#061e6b;font:14px/1.4 system-ui,sans-serif;box-shadow:0 12px 40px rgba(6,30,107,.3)';
  box.innerHTML = '<strong style="display:block;margin-bottom:8px">Sayaç ayarı</strong>';
  const apply = (n, val) => {
    cd.style.setProperty(n.k, n.scale ? String(val * n.scale) : val + n.unit);
    n.out.textContent = val;
  };
  for (const n of knobs) {
    const val = saved[n.k] ?? n.v;
    const row = document.createElement('label');
    row.style.cssText = 'display:block;margin:10px 0';
    row.innerHTML = `<span>${n.label}: <b></b></span><input type="range" min="${n.min}" max="${n.max}" step="${n.step}" value="${val}" style="width:100%">`;
    n.out = row.querySelector('b');
    n.input = row.querySelector('input');
    n.input.addEventListener('input', () => { apply(n, +n.input.value); save(); });
    box.append(row);
    apply(n, val);
  }
  function save() {
    const o = {}; for (const n of knobs) o[n.k] = +n.input.value;
    try { localStorage.setItem(KEY, JSON.stringify(o)); } catch {}
    return o;
  }
  const btn = (txt, fn) => { const b = document.createElement('button'); b.textContent = txt; b.style.cssText = 'margin:6px 6px 0 0;padding:8px 12px;border:0;border-radius:10px;background:#0952b2;color:#fff;font-weight:700;cursor:pointer'; b.onclick = fn; box.append(b); return b; };
  const copy = btn('Değerleri kopyala', async () => {
    const o = save();
    const txt = `sayaç: x=${o['--cd-x']}px y=${o['--cd-y']}px boyut=%${o['--cd-s']} (ekran ${innerWidth}×${innerHeight})`;
    try { await navigator.clipboard.writeText(txt); copy.textContent = 'Kopyalandı ✓'; } catch { prompt('Kopyala:', txt); }
    setTimeout(() => (copy.textContent = 'Değerleri kopyala'), 1500);
  });
  btn('Sıfırla', () => { for (const n of knobs) { n.input.value = n.v; apply(n, n.v); } save(); });
  document.body.append(box);
}
