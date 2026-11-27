// Full-screen menu for narrow screens: Esc closes, focus returns to the toggle.
export function initMenu() {
  const btn = document.querySelector('[data-menu-toggle]');
  const panel = document.getElementById('menu');
  if (!btn || !panel) return;
  const root = document.documentElement;
  const focusables = () => [...panel.querySelectorAll('a[href], button:not([disabled])')];

  function set(open) {
    root.classList.toggle('menu-open', open);
    btn.setAttribute('aria-expanded', String(open));
    btn.setAttribute('aria-label', open ? btn.dataset.close : btn.dataset.open);
    panel.toggleAttribute('inert', !open);
    if (open) focusables()[0]?.focus();
  }

  btn.addEventListener('click', () => set(!root.classList.contains('menu-open')));
  panel.addEventListener('click', (e) => { if (e.target.closest('a')) set(false); });
  document.addEventListener('keydown', (e) => {
    if (!root.classList.contains('menu-open')) return;
    if (e.key === 'Escape') { set(false); btn.focus(); return; }
    if (e.key === 'Tab') {
      const items = [btn, ...focusables()];
      const i = items.indexOf(document.activeElement);
      const next = e.shiftKey ? (i <= 0 ? items.length - 1 : i - 1) : (i === items.length - 1 ? 0 : i + 1);
      e.preventDefault();
      items[next].focus();
    }
  });
  matchMedia('(min-width: 1280px)').addEventListener('change', (m) => { if (m.matches) set(false); });
  panel.setAttribute('inert', '');
}
