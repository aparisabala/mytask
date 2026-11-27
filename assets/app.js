// Submit small forms (task ticks, status changes, month pickers) as soon as they change.
document.addEventListener('change', e => {
  const el = e.target;
  if (el.matches('[data-autosubmit]') && el.form) {
    el.closest('.task')?.classList.toggle('done', el.checked);
    el.form.requestSubmit ? el.form.requestSubmit() : el.form.submit();
  }
});

// Keep the scroll position when a form posts back to the same page.
const KEY = 'sg-scroll:' + location.search;
document.addEventListener('submit', () => { try { sessionStorage.setItem(KEY, String(scrollY)); } catch (_) {} });
try {
  const y = sessionStorage.getItem(KEY);
  if (y !== null) { sessionStorage.removeItem(KEY); scrollTo(0, +y); }
} catch (_) {}
