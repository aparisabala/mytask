// Submit small forms (task ticks, status changes, month pickers) as soon as they change.
document.addEventListener('change', e => {
  const el = e.target;
  if (el.matches('[data-autosubmit]') && el.form) {
    el.closest('.task')?.classList.toggle('done', el.checked);
    el.form.requestSubmit ? el.form.requestSubmit() : el.form.submit();
  }
});

// Keep your place: after a form posts back, or when a link only changes something on the same page
// (another month, another year), the page reopens at the same scroll position.
const KEY = 'sg-scroll:';
const pageOf = search => new URLSearchParams(search).get('p') || 'home';
const remember = search => { try { sessionStorage.setItem(KEY + search, String(scrollY)); } catch (_) {} };
document.addEventListener('submit', e => {
  const f = e.target;
  if (f.method === 'dialog') return;
  const back = f.querySelector('input[name=back]');
  remember(back && f.method === 'post' ? back.value.replace(/^\?$/, '') : location.search);
  if (f.method === 'get') remember('?' + new URLSearchParams(new FormData(f)).toString());
});
document.addEventListener('click', e => {
  const a = e.target.closest('a[href^="?"]');
  if (!a || a.getAttribute('href').includes('#')) return;
  const target = a.getAttribute('href');
  if (pageOf(target.slice(1)) === pageOf(location.search.slice(1))) remember(target);
});
try {
  const y = sessionStorage.getItem(KEY + location.search);
  if (y !== null && !location.hash) { sessionStorage.removeItem(KEY + location.search); scrollTo(0, +y); }
} catch (_) {}

// Pop-ups: [data-open="id"] opens <dialog id>, [data-close] or a click outside closes it.
document.addEventListener('click', e => {
  const opener = e.target.closest('[data-open]');
  if (opener) {
    const d = document.getElementById(opener.dataset.open);
    if (d && d.showModal) {
      e.preventDefault();
      opener.closest('details.menu')?.removeAttribute('open');
      d.showModal();
      d.querySelector('input:not([type=hidden]),select,textarea')?.focus();
    }
    return;
  }
  if (e.target.closest('[data-close]')) { e.target.closest('dialog')?.close(); return; }
  if (e.target.tagName === 'DIALOG') {
    const r = e.target.getBoundingClientRect();
    if (e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom) e.target.close();
  }
  // Close an open "More" menu when clicking elsewhere.
  document.querySelectorAll('details.menu[open]').forEach(m => { if (!m.contains(e.target)) m.removeAttribute('open'); });
});

// Sticky section tabs sit under the header: tell CSS how tall the header is, and highlight the section in view.
const header = document.querySelector('header.top');
const setHead = () => document.documentElement.style.setProperty('--head-h', (header?.offsetHeight || 0) + 'px');
setHead(); addEventListener('resize', setHead);
const tabs = [...document.querySelectorAll('nav.sections a')];
if (tabs.length && 'IntersectionObserver' in window) {
  const byId = new Map(tabs.map(a => [a.hash.slice(1), a]));
  const seen = new Map();
  const io = new IntersectionObserver(entries => {
    entries.forEach(en => seen.set(en.target.id, en.isIntersecting ? en.intersectionRatio : 0));
    let best = null, bestTop = Infinity;
    byId.forEach((a, id) => {
      const el = document.getElementById(id);
      if (!el || !(seen.get(id) > 0)) return;
      const top = Math.abs(el.getBoundingClientRect().top);
      if (top < bestTop) { bestTop = top; best = a; }
    });
    if (best) tabs.forEach(a => a.toggleAttribute('aria-current', a === best));
  }, { rootMargin: '-120px 0px -50% 0px', threshold: [0, 0.01, 0.5, 1] });
  byId.forEach((_, id) => { const el = document.getElementById(id); if (el) io.observe(el); });
}

// Messages after saving float at the top; "done" messages fade away, errors stay until closed.
document.querySelectorAll('.toast').forEach(t => {
  t.querySelector('[data-dismiss]')?.addEventListener('click', () => t.remove());
  if (!t.classList.contains('err')) setTimeout(() => t.classList.add('gone'), 3500);
});
