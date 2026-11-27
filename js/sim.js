/*
 * Debt and income model. Pure functions, no DOM, so they can be tested with Node.
 */
(function (root) {
  const MONTHS = 36;

  // Income for month m (1-based) under a scenario: 'cons' | 'base' | 'strong'.
  function incomeFor(base, scenario, m) {
    const b = base[m - 1];
    if (scenario === 'strong') return Math.round(500 + (b - 500) * 1.2);
    if (scenario === 'cons') {
      if (m <= 2) return 500;
      return Math.round(500 + (base[m - 3] - 500) * 0.75);
    }
    return b;
  }

  /*
   * p: { debt, rate, family, personal, neg, rate2, negM }   rates are % per month
   * opts: { base, scenario, rules: { bufferShare, allowanceShare, allowanceThreshold } }
   * Order of money each month: living costs -> buffer (share of surplus until one month
   * of costs is saved) -> debt (interest first). Once debt is 0, surplus goes to savings.
   * A negative surplus is added to the debt (the gap has to be borrowed).
   */
  function simulate(p, opts) {
    const { base, scenario, rules } = opts;
    let debt = p.debt, buf = 0, saved = 0, totalInt = 0;
    const bufTarget = p.family + p.personal;
    const rows = [];
    for (let m = 1; m <= MONTHS; m++) {
      const inc = incomeFor(base, scenario, m);
      const allowance = Math.max(0, (inc - rules.allowanceThreshold) * rules.allowanceShare);
      const exp = p.family + p.personal + allowance;
      const rate = (p.neg && m >= p.negM) ? p.rate2 : p.rate;
      const surplus = inc - exp;
      let interest = 0, toDebt = 0, toBuf = 0, toSave = 0;
      if (debt > 0) {
        interest = debt * rate / 100;
        if (surplus > 0 && buf < bufTarget) toBuf = Math.min(surplus * rules.bufferShare, bufTarget - buf);
        toDebt = surplus - toBuf;
        debt = debt + interest - toDebt;
        if (debt < 0) { toSave = -debt; toDebt += debt; debt = 0; }
      } else {
        toSave = Math.max(0, surplus);
      }
      buf += toBuf; saved += toSave; totalInt += interest;
      rows.push({ m, inc, exp, interest, toDebt, debt, buf, save: saved });
    }
    return { rows, totalInt };
  }

  function summarize(p, result) {
    const rows = result.rows;
    const free = rows.find(r => r.debt <= 0) || null;
    const peak = Math.max(p.debt, ...rows.map(r => r.debt));
    let turn = null;
    for (let i = 0; i < rows.length; i++) {
      const prev = i === 0 ? p.debt : rows[i - 1].debt;
      if (rows[i].debt < prev) { turn = rows[i].m; break; }
    }
    const fiveK = rows.find(r => r.inc >= 5000) || null;
    const last = rows[rows.length - 1];
    return {
      freeMonth: free ? free.m : null,
      peak,
      turnMonth: turn,
      totalInterest: result.totalInt,
      savedAtEnd: last.save + last.buf,
      fiveKMonth: fiveK ? fiveK.m : null
    };
  }

  const Sim = { MONTHS, incomeFor, simulate, summarize };
  if (typeof module !== 'undefined' && module.exports) module.exports = Sim;
  else root.Sim = Sim;
})(typeof window !== 'undefined' ? window : globalThis);
