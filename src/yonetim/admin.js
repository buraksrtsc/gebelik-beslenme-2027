// Confirmation dialogs for buttons with data-confirm, print buttons (no inline JS, CSP-safe).
document.addEventListener('click', (e) => {
  const b = e.target.closest('[data-confirm]');
  if (b && !window.confirm(b.dataset.confirm)) return e.preventDefault();
  if (e.target.closest('[data-print]')) window.print();
});
// Prevent double submits: disable the button once the form is on its way.
document.addEventListener('submit', (e) => {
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
