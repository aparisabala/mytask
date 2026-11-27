// Run with: node --test tests/
const test = require('node:test');
const assert = require('node:assert/strict');
const PLAN = require('../js/plan-data.js');
const Sim = require('../js/sim.js');

const p = { ...PLAN.defaults };
const run = (scenario, over = {}) =>
  Sim.simulate({ ...p, ...over }, { base: PLAN.baseIncome, scenario, rules: PLAN.rules });

test('plan data is complete', () => {
  assert.equal(PLAN.baseIncome.length, 36);
  assert.equal(PLAN.months.length, 36);
  const covered = PLAN.phases.flatMap(ph => Array.from({ length: ph.to - ph.from + 1 }, (_, i) => ph.from + i));
  assert.deepEqual(covered, Array.from({ length: 36 }, (_, i) => i + 1));
  for (const ph of PLAN.phases) assert.ok(PLAN.behind[ph.id], `advice for phase ${ph.id}`);
});

test('debt grows at first: interest exceeds surplus today', () => {
  const r = run('base');
  assert.ok(r.rows[0].debt > p.debt);
});

test('base scenario is debt-free within 2 years', () => {
  const s = Sim.summarize(p, run('base'));
  assert.ok(s.freeMonth && s.freeMonth <= 24, `free at ${s.freeMonth}`);
});

test('scenarios are ordered: strong <= base <= slow', () => {
  const f = sc => Sim.summarize(p, run(sc)).freeMonth ?? 99;
  assert.ok(f('strong') <= f('base'));
  assert.ok(f('base') <= f('cons'));
});

test('lower interest never makes things worse', () => {
  const a = Sim.summarize(p, run('base', { neg: false }));
  const b = Sim.summarize(p, run('base', { neg: true }));
  assert.ok(b.totalInterest < a.totalInterest);
  assert.ok((b.freeMonth ?? 99) <= (a.freeMonth ?? 99));
});

test('money is conserved in the payoff month', () => {
  const r = run('base');
  const i = r.rows.findIndex(x => x.debt === 0);
  const prev = r.rows[i - 1].debt;
  const x = r.rows[i];
  // what went to debt equals the old balance plus that month's interest
  assert.ok(Math.abs(x.toDebt - (prev + x.interest)) < 1e-6);
});

test('zero debt means zero interest and everything saved', () => {
  const r = run('base', { debt: 0 });
  assert.equal(r.totalInt, 0);
  assert.equal(r.rows[0].debt, 0);
});
