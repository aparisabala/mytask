// Pop-up forms are written next to the section they belong to; move them to the page itself, so a button
// anywhere (the left column, the + Add menu) can open one even while its section's tab is hidden.
document.querySelectorAll('dialog.modal').forEach(d => document.body.append(d));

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
const keyOf = url => { const u = new URL(url, location.href); return u.pathname + u.search; };
const remember = url => { try { sessionStorage.setItem(KEY + keyOf(url), String(scrollY)); } catch (_) {} };
document.addEventListener('submit', e => {
  const f = e.target;
  if (f.method === 'dialog') return;
  const back = f.querySelector('input[name=back]');
  remember(back && f.method === 'post' ? back.value : location.href);
  if (f.method === 'get') { const u = new URL(f.action); u.search = new URLSearchParams(new FormData(f)).toString(); remember(u.href); }
});
document.addEventListener('click', e => {
  const a = e.target.closest('a[href]');
  if (!a || a.getAttribute('href').includes('#')) return;
  const u = new URL(a.href);
  if (u.origin === location.origin && u.pathname === location.pathname) remember(u.href);
});
try {
  const here = location.pathname + location.search;
  const y = sessionStorage.getItem(KEY + here);
  if (y !== null && !location.hash) { sessionStorage.removeItem(KEY + here); scrollTo(0, +y); }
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
const tabs = [...document.querySelectorAll('nav.sections:not([data-tabs]) a')];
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

// A link to "page#m-form" (the + Add menu, the Get started checklist, empty states) opens that form's pop-up
// when the page loads, or straight away when it's already this page. Closing it takes the #m-… off the address.
const openFromHash = () => {
  const id = decodeURIComponent(location.hash.slice(1));
  if (!id.startsWith('m-')) return;
  const d = document.getElementById(id);
  document.querySelectorAll('details.menu[open]').forEach(m => m.removeAttribute('open'));
  if (d && d.showModal && !d.open) {
    d.showModal();
    d.querySelector('input:not([type=hidden]),select,textarea')?.focus();
  } else if (!d) {
    history.replaceState(null, '', location.pathname + location.search);
  }
};
document.querySelectorAll('dialog.modal').forEach(d => d.addEventListener('close', () => {
  if (location.hash === '#' + d.id) history.replaceState(null, '', location.pathname + location.search);
}));
addEventListener('hashchange', openFromHash);
openFromHash();

// While a form is being saved: show it on the button, and don't send it twice.
document.addEventListener('submit', e => {
  const f = e.target;
  if (f.method !== 'post' || e.defaultPrevented) return;
  const b = e.submitter || f.querySelector('button:not([type=button])');
  if (!b) return;
  if (f.dataset.sending) { e.preventDefault(); return; }
  f.dataset.sending = '1';
  setTimeout(() => {
    b.setAttribute('aria-busy', 'true');
    if (!b.closest('.toggle') && b.textContent.trim().length < 40) b.dataset.label = b.textContent, b.textContent = 'Saving…';
  }, 0);
});
// Coming back with the browser's Back button: forms are ready again.
addEventListener('pageshow', () => document.querySelectorAll('form[data-sending]').forEach(f => {
  delete f.dataset.sending;
  f.querySelectorAll('[aria-busy]').forEach(b => { b.removeAttribute('aria-busy'); if (b.dataset.label) b.textContent = b.dataset.label; });
}));

// Password fields get a Show / Hide button.
document.querySelectorAll('input[type=password]').forEach(inp => {
  const wrap = document.createElement('div');
  wrap.className = 'pw';
  inp.replaceWith(wrap);
  wrap.append(inp);
  const t = document.createElement('button');
  t.type = 'button';
  t.className = 'btn small link';
  t.textContent = 'Show';
  t.setAttribute('aria-label', 'Show password');
  t.addEventListener('click', () => {
    const show = inp.type === 'password';
    inp.type = show ? 'text' : 'password';
    t.textContent = show ? 'Hide' : 'Show';
    t.setAttribute('aria-label', (show ? 'Hide' : 'Show') + ' password');
    inp.focus();
  });
  wrap.append(t);
});

// Real tabs (<x-site::section-tabs :switch="true">): one section shows at a time. The open tab is kept in the
// address (#status), so a reload or a form posted from inside it comes back to the same tab.
document.querySelectorAll('nav.sections[data-tabs]').forEach(nav => {
  // a tab whose section isn't on the page (e.g. History before any debt exists) is left out
  nav.querySelectorAll('a[data-tab]').forEach(a => { if (!document.getElementById(a.dataset.tab)) a.remove(); });
  const links = [...nav.querySelectorAll('a[data-tab]')];
  const panels = links.map(a => document.getElementById(a.dataset.tab));
  const show = (id, focus) => {
    if (!panels.some(p => p.id === id)) id = panels[0]?.id;
    panels.forEach(p => { p.hidden = p.id !== id; });
    links.forEach(a => {
      a.setAttribute('role', 'tab');
      a.setAttribute('aria-selected', a.dataset.tab === id ? 'true' : 'false');
      a.toggleAttribute('aria-current', a.dataset.tab === id);
    });
    if (focus) nav.querySelector('[aria-selected=true]')?.focus();
  };
  nav.setAttribute('role', 'tablist');
  nav.classList.add('on');
  links.forEach((a, i) => {
    a.addEventListener('click', e => {
      e.preventDefault();
      show(a.dataset.tab);
      history.replaceState(null, '', '#' + a.dataset.tab);
      try { sessionStorage.setItem('sg-tab:' + location.pathname, a.dataset.tab); } catch (_) {}
    });
    a.addEventListener('keydown', e => {
      const step = e.key === 'ArrowRight' ? 1 : e.key === 'ArrowLeft' ? -1 : 0;
      if (step) { e.preventDefault(); const to = links[(i + step + links.length) % links.length]; to.click(); to.focus(); }
    });
  });
  let saved = null;
  try { saved = sessionStorage.getItem('sg-tab:' + location.pathname); } catch (_) {}
  show(location.hash.slice(1) || saved);
  // a link to one of these sections (e.g. "#upcoming" in a message) opens its tab
  addEventListener('hashchange', () => {
    const id = location.hash.slice(1);
    if (panels.some(p => p.id === id)) { show(id); scrollTo({ top: 0 }); }
  });
});

// "Something to learn": the length and unit fields are for your own plan; the language courses are 36 months in words.
document.querySelectorAll('form.learn-add').forEach(f => {
  const sync = () => {
    const own = (f.querySelector('[data-start]:checked')?.value || 'own') === 'own';
    f.querySelectorAll('.own-only').forEach(el => { el.hidden = !own; });
    f.querySelectorAll('.course-only').forEach(el => { el.hidden = own; });
  };
  f.addEventListener('change', e => { if (e.target.matches('[data-start]')) sync(); });
  sync();
});

// Type lists (income / cost): choosing "+ New … type" shows the name field for it (and makes it required).
document.querySelectorAll('select[data-newcat]').forEach(sel => {
  const box = document.getElementById(sel.dataset.newcat);
  if (!box) return;
  const input = box.querySelector('input');
  const sync = () => {
    const isNew = /(^|\|)__new$/.test(sel.value);
    box.hidden = !isNew;
    if (input) { input.required = isNew; if (isNew) input.focus(); }
  };
  sel.addEventListener('change', sync);
  box.hidden = true;
  if (/(^|\|)__new$/.test(sel.value)) sync();
});
