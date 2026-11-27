/* UI: renders the phases, month planner and simulator. Depends on window.PLAN and window.Sim. */
(function () {
  const { PLAN, Sim } = window;
  const M = PLAN.months;
  const $ = id => document.getElementById(id);
  const fmt = n => (n < 0 ? '−$' : '$') + Math.round(Math.abs(n)).toLocaleString('en-US');
  const phaseOf = m => PLAN.phases.find(p => m >= p.from && m <= p.to);

  // ---------- storage ----------
  const KEY = 'steady-ground-v1';
  const blank = () => ({ version: 1, done: {}, actual: {}, start: PLAN.defaults.start, sel: 1, sim: null, scen: 'base' });
  let store = blank();
  try { const s = JSON.parse(localStorage.getItem(KEY) || 'null'); if (s) store = Object.assign(blank(), s); } catch (e) { /* storage blocked */ }
  function save() { try { localStorage.setItem(KEY, JSON.stringify(store)); } catch (e) { /* storage blocked */ } }

  function monthLabel(m) {
    const [y, mo] = (store.start || PLAN.defaults.start).split('-').map(Number);
    return new Date(y, (mo - 1) + (m - 1), 1).toLocaleString('en-US', { month: 'short', year: 'numeric' });
  }

  // ---------- simulator ----------
  const SIM_FIELDS = { sDebt: 'debt', sRate: 'rate', sFamily: 'family', sPersonal: 'personal', sRate2: 'rate2', sNegM: 'negM' };
  let simRows = [];

  function params() {
    const v = id => Math.max(0, parseFloat($(id).value) || 0);
    return { debt: v('sDebt'), rate: v('sRate'), family: v('sFamily'), personal: v('sPersonal'),
      neg: $('sNeg').checked, rate2: v('sRate2'), negM: Math.min(36, Math.max(1, Math.round(v('sNegM')) || 1)) };
  }
  function loadSimInputs() {
    const s = Object.assign({}, PLAN.defaults, store.sim || {});
    for (const [id, k] of Object.entries(SIM_FIELDS)) $(id).value = s[k];
    $('sNeg').checked = !!s.neg;
    setScenButtons();
  }
  function setScenButtons() {
    $('scen').querySelectorAll('button').forEach(b => b.setAttribute('aria-pressed', b.dataset.s === store.scen));
  }

  function cell(k, v) { return `<div class="cell"><span class="eyebrow">${k}</span><span class="v">${v}</span></div>`; }

  function runSim() {
    const p = params();
    store.sim = p; save();
    const r = Sim.simulate(p, { base: PLAN.baseIncome, scenario: store.scen, rules: PLAN.rules });
    const s = Sim.summarize(p, r);
    simRows = r.rows;
    $('results').innerHTML =
      cell('Debt-free', s.freeMonth ? `Month ${s.freeMonth} · ${monthLabel(s.freeMonth)}` : 'Not within 36 mo') +
      cell('Peak debt', fmt(s.peak)) +
      cell('Debt starts falling', s.turnMonth ? 'Month ' + s.turnMonth : '—') +
      cell('Interest paid', fmt(s.totalInterest)) +
      cell('Saved by M36 if costs stay flat', fmt(s.savedAtEnd)) +
      cell('$5,000 month', s.fiveKMonth ? 'Month ' + s.fiveKMonth : 'Not yet');
    $('scenNote').textContent = PLAN.scenarioNotes[store.scen];
    drawChart(r.rows, p.debt);
    $('simTable').innerHTML = '<thead><tr><th>Month</th><th>Income</th><th>Living</th><th>Interest</th><th>To debt</th><th>Debt left</th><th>Savings</th><th>Actual income</th><th>Actual debt</th></tr></thead><tbody>' +
      r.rows.map(x => {
        const a = store.actual[x.m] || {};
        return `<tr><td>${x.m} · ${monthLabel(x.m)}</td><td class="num">${fmt(x.inc)}</td><td class="num">${fmt(x.exp)}</td><td class="num">${fmt(x.interest)}</td><td class="num">${fmt(x.toDebt)}</td><td class="num">${fmt(x.debt)}</td><td class="num">${fmt(x.buf + x.save)}</td><td class="num">${has(a.inc) ? fmt(+a.inc) : '—'}</td><td class="num">${has(a.debt) ? fmt(+a.debt) : '—'}</td></tr>`;
      }).join('') + '</tbody>';
    renderMonth();
  }
  const has = v => v != null && v !== '';

  function drawChart(rows, startDebt) {
    const W = 720, H = 300, L = 56, R = 86, T = 16, B = 34;
    const actual = [];
    for (let m = 1; m <= 36; m++) { const a = store.actual[m]; if (a && has(a.debt)) actual.push([m, +a.debt]); }
    const maxY = Math.max(startDebt, 5000, ...rows.map(r => Math.max(r.debt, r.inc)), ...actual.map(a => a[1]));
    const step = maxY > 20000 ? 5000 : maxY > 10000 ? 2500 : 1000;
    const top = Math.ceil(maxY / step) * step;
    const x = m => L + m * (W - L - R) / 36, y = v => T + (1 - v / top) * (H - T - B);
    let g = '';
    for (let v = 0; v <= top; v += step) g += `<line x1="${L}" x2="${W - R}" y1="${y(v)}" y2="${y(v)}" stroke="var(--line)" stroke-width="1"/><text x="${L - 8}" y="${y(v) + 4}" text-anchor="end">${v >= 1000 ? '$' + (v / 1000) + 'k' : '$' + v}</text>`;
    for (let m = 0; m <= 36; m += 6) g += `<text x="${x(m)}" y="${H - 12}" text-anchor="middle">${m === 0 ? 'Now' : 'M' + m}</text>`;
    g += `<line x1="${L}" x2="${W - R}" y1="${y(5000)}" y2="${y(5000)}" stroke="var(--muted)" stroke-dasharray="2 4" stroke-width="1.5"/>`;
    const dPts = [[0, startDebt], ...rows.map(r => [r.m, r.debt])];
    const iPts = [[0, PLAN.baseIncome[0]], ...rows.map(r => [r.m, r.inc])];
    const path = pts => pts.map((p, i) => (i ? 'L' : 'M') + x(p[0]).toFixed(1) + ' ' + y(p[1]).toFixed(1)).join(' ');
    g += `<path d="${path(dPts)} L${x(36)} ${y(0)} L${x(0)} ${y(0)} Z" fill="var(--debt)" fill-opacity=".10"/>`;
    g += `<path d="${path(dPts)}" fill="none" stroke="var(--debt)" stroke-width="2" stroke-dasharray="6 4" stroke-linejoin="round"/>`;
    g += `<path d="${path(iPts)}" fill="none" stroke="var(--accent)" stroke-width="2" stroke-linejoin="round"/>`;
    for (const [m, v] of actual) g += `<rect x="${x(m) - 4}" y="${y(v) - 4}" width="8" height="8" fill="var(--debt)" stroke="var(--surface)" stroke-width="2"/>`;
    const lastI = iPts[36], lastD = dPts[36];
    g += `<circle cx="${x(36)}" cy="${y(lastI[1])}" r="4" fill="var(--accent)" stroke="var(--surface)" stroke-width="2"/>`;
    let li = y(lastI[1]) + 4, ld = y(lastD[1]) + 4; if (Math.abs(li - ld) < 14) ld = li + 14;
    g += `<text x="${x(36) + 8}" y="${li}" style="fill:var(--ink)">Income ${fmt(lastI[1])}</text>`;
    g += `<text x="${x(36) + 8}" y="${ld}" style="fill:var(--ink)">Debt ${fmt(lastD[1])}</text>`;
    g += `<line id="xh" x1="0" x2="0" y1="${T}" y2="${H - B}" stroke="var(--muted)" stroke-width="1" visibility="hidden"/>`;
    g += `<circle id="hd" r="4" fill="var(--debt)" stroke="var(--surface)" stroke-width="2" visibility="hidden"/><circle id="hi" r="4" fill="var(--accent)" stroke="var(--surface)" stroke-width="2" visibility="hidden"/>`;
    g += `<rect id="hit" x="${L}" y="${T}" width="${W - L - R}" height="${H - T - B}" fill="transparent"/>`;
    $('svgwrap').innerHTML = `<svg class="chart" viewBox="0 0 ${W} ${H}" role="img" aria-label="Projected income and debt over 36 months">${g}</svg><div class="tip" id="tip" hidden></div>`;
    const svg = $('svgwrap').querySelector('svg'), tip = $('tip');
    const q = id => svg.querySelector('#' + id);
    function move(ev) {
      const r = svg.getBoundingClientRect(); const sx = (ev.clientX - r.left) * W / r.width;
      const m = Math.max(0, Math.min(36, Math.round((sx - L) / ((W - L - R) / 36))));
      const d = dPts[m][1], i = iPts[m][1];
      q('xh').setAttribute('x1', x(m)); q('xh').setAttribute('x2', x(m)); q('xh').setAttribute('visibility', 'visible');
      q('hd').setAttribute('cx', x(m)); q('hd').setAttribute('cy', y(d)); q('hd').setAttribute('visibility', 'visible');
      q('hi').setAttribute('cx', x(m)); q('hi').setAttribute('cy', y(i)); q('hi').setAttribute('visibility', 'visible');
      const a = m > 0 ? store.actual[m] : null;
      const extra = a && has(a.debt) ? `<br>Actual debt ${fmt(+a.debt)}` : '';
      tip.hidden = false; tip.style.left = (x(m) * r.width / W) + 'px'; tip.style.top = (Math.min(y(d), y(i)) * r.height / H) + 'px';
      tip.innerHTML = `<b>${m === 0 ? 'Today' : 'Month ' + m + ' · ' + monthLabel(m)}</b><br>Income ${fmt(i)}<br>Debt ${fmt(d)}${extra}`;
    }
    function leave() { tip.hidden = true; ['xh', 'hd', 'hi'].forEach(id => q(id).setAttribute('visibility', 'hidden')); }
    q('hit').addEventListener('pointermove', move); q('hit').addEventListener('pointerleave', leave);
  }

  // ---------- planner ----------
  const doneCount = m => { const d = store.done[m] || {}; return M[m - 1].tasks.filter((_, i) => d[i]).length; };

  function renderPhases() {
    $('phaseGrid').innerHTML = PLAN.phases.map(p => {
      let tot = 0, dn = 0; for (let m = p.from; m <= p.to; m++) { tot += M[m - 1].tasks.length; dn += doneCount(m); }
      return `<button type="button" class="phase" data-m="${p.from}"><span class="range">Phase ${p.id} · Months ${p.from}–${p.to}</span><h3>${p.name}</h3><span class="goal">${p.goal}</span><span class="tgt">${p.tgt}/mo</span><div class="bar" aria-label="${dn} of ${tot} tasks done"><i style="width:${tot ? dn / tot * 100 : 0}%"></i></div></button>`;
    }).join('');
    $('phaseGrid').querySelectorAll('.phase').forEach(b => b.onclick = () => { select(+b.dataset.m); $('plan').scrollIntoView({ behavior: 'smooth' }); });
  }

  function renderChips() {
    let h = '';
    for (let m = 1; m <= 36; m++) {
      if ((m - 1) % 12 === 0) h += `<div class="year-label">Year ${Math.ceil(m / 12)}</div>`;
      const pct = doneCount(m) / M[m - 1].tasks.length * 100;
      const a = store.actual[m]; const logged = a && has(a.inc);
      h += `<button type="button" class="chip" data-m="${m}" aria-pressed="${store.sel === m}" title="${monthLabel(m)}: ${M[m - 1].t}">${m}${logged ? '<span class="logged"></span>' : ''}<span class="fill"><i style="width:${pct}%"></i></span></button>`;
    }
    $('chips').innerHTML = h;
    $('chips').querySelectorAll('.chip').forEach(b => b.onclick = () => select(+b.dataset.m));
    let tot = 0, dn = 0; for (let m = 1; m <= 36; m++) { tot += M[m - 1].tasks.length; dn += doneCount(m); }
    $('overallTxt').textContent = dn + ' / ' + tot; $('overallBar').style.width = (dn / tot * 100) + '%';
  }

  function renderMonth() {
    const m = store.sel, mo = M[m - 1], P = phaseOf(m), d = store.done[m] || {};
    const row = simRows[m - 1] || { debt: 0 };
    const baseInc = PLAN.baseIncome[m - 1];
    const a = store.actual[m] || {};
    let status = '';
    if (has(a.inc)) {
      const r = (+a.inc) / baseInc;
      status = r >= 0.95 ? '<span class="status ok">● On track</span>'
        : r >= 0.7 ? '<span class="status behind">▲ A little behind, which is normal</span>'
        : '<span class="status far">■ Behind. Read the note below</span>';
    }
    $('monthView').innerHTML = `
     <div class="mcard">
       <div class="mhead"><span class="phase-tag">Phase ${P.id} · ${P.name}</span><span class="eyebrow">Month ${m} · ${monthLabel(m)}</span><h2>${mo.t}</h2></div>
       <ul class="tasks">${mo.tasks.map((t, i) => `<li><label class="${d[i] ? 'done' : ''}"><input type="checkbox" id="t-${m}-${i}" data-i="${i}" ${d[i] ? 'checked' : ''}><span>${t}</span></label></li>`).join('')}</ul>
       <div class="milestone"><b>Milestone:</b> ${mo.ms}</div>
       <p class="ifbehind"><b>If you're behind:</b> ${PLAN.behind[P.id]}</p>
     </div>
     <div class="side">
       <div class="mcard">
         <span class="eyebrow">Targets (base scenario)</span>
         <div class="kv"><span>Income this month</span><span class="num">${fmt(baseInc)}</span>
         <span>Debt at month end<br><small class="muted">uses your simulator settings</small></span><span class="num">${fmt(row.debt)}</span></div>
       </div>
       <div class="mcard">
         <span class="eyebrow">Log what actually happened</span>
         <div class="field"><label for="aInc">Income earned ($)</label><input id="aInc" type="number" min="0" step="10" value="${a.inc ?? ''}" placeholder="e.g. ${baseInc}"></div>
         <div class="field"><label for="aDebt">Debt at month end ($)</label><input id="aDebt" type="number" min="0" step="50" value="${a.debt ?? ''}" placeholder="e.g. ${Math.round(row.debt)}"></div>
         <div class="field"><label for="aNote">Note to self</label><textarea id="aNote" rows="3" placeholder="What went well, what drained you">${esc(a.note || '')}</textarea></div>
         ${status}
         ${has(a.debt) ? `<span class="muted" style="font-size:.85rem">Debt vs model: <span class="num">${fmt(+a.debt - row.debt)}</span></span>` : ''}
       </div>
       <div class="navbtns"><button type="button" class="btn" id="prevM" ${m === 1 ? 'disabled' : ''}>← Month ${m - 1 || ''}</button><button type="button" class="btn primary" id="nextM" ${m === 36 ? 'disabled' : ''}>Month ${m < 36 ? m + 1 : ''} →</button></div>
     </div>`;
    $('monthView').querySelectorAll('.tasks input').forEach(c => c.onchange = () => {
      store.done[m] = store.done[m] || {}; store.done[m][c.dataset.i] = c.checked; save();
      c.closest('label').classList.toggle('done', c.checked); renderChips(); renderPhases();
    });
    const upd = () => { store.actual[m] = { inc: $('aInc').value, debt: $('aDebt').value, note: $('aNote').value }; save(); };
    $('aInc').onchange = () => { upd(); renderChips(); runSim(); };
    $('aDebt').onchange = () => { upd(); runSim(); };
    $('aNote').oninput = upd;
    $('prevM').onclick = () => select(Math.max(1, m - 1));
    $('nextM').onclick = () => select(Math.min(36, m + 1));
  }
  const esc = s => s.replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));

  function select(m) { store.sel = m; save(); renderChips(); renderMonth(); }

  // ---------- backup ----------
  function flash(msg) { $('backupMsg').textContent = msg; }
  $('exportBtn').onclick = () => {
    const blob = new Blob([JSON.stringify(store, null, 2)], { type: 'application/json' });
    const a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = `steady-ground-backup-${new Date().toISOString().slice(0, 10)}.json`;
    document.body.appendChild(a); a.click(); a.remove();
    setTimeout(() => URL.revokeObjectURL(a.href), 1000);
    flash('Backup saved to your downloads folder.');
  };
  $('importFile').onchange = e => {
    const f = e.target.files[0]; if (!f) return;
    f.text().then(txt => {
      const data = JSON.parse(txt);
      if (typeof data !== 'object' || !data.done || !data.actual) throw new Error('shape');
      store = Object.assign(blank(), data); save(); boot();
      flash('Backup restored.');
    }).catch(() => flash('That file is not a Steady Ground backup. Choose a .json file made with "Export backup".'))
      .finally(() => { e.target.value = ''; });
  };
  $('resetBtn').onclick = () => { $('resetConfirm').hidden = false; };
  $('resetNo').onclick = () => { $('resetConfirm').hidden = true; };
  $('resetYes').onclick = () => { store = blank(); save(); $('resetConfirm').hidden = true; boot(); flash('Progress cleared.'); };

  // ---------- wiring ----------
  $('startMonth').onchange = () => { store.start = $('startMonth').value || PLAN.defaults.start; save(); runSim(); renderChips(); };
  [...Object.keys(SIM_FIELDS), 'sNeg'].forEach(id => $(id).addEventListener('input', runSim));
  $('simReset').onclick = () => { store.sim = null; loadSimInputs(); runSim(); };
  $('scen').querySelectorAll('button').forEach(b => b.onclick = () => { store.scen = b.dataset.s; setScenButtons(); runSim(); });

  function boot() {
    $('startMonth').value = store.start;
    loadSimInputs();
    renderPhases(); renderChips(); runSim();
  }
  boot();
})();
