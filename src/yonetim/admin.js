// Confirmation dialogs for buttons with data-confirm (no inline JS, CSP-safe).
document.addEventListener('click', (e) => {
  const b = e.target.closest('[data-confirm]');
  if (b && !window.confirm(b.dataset.confirm)) e.preventDefault();
});
// Prevent double submits: disable the button once the form is on its way.
document.addEventListener('submit', (e) => {
  const b = e.submitter;
  if (b) setTimeout(() => { b.disabled = true; }, 0);
});
