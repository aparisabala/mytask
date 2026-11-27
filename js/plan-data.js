/*
 * Plan content. Edit this file to change targets, tasks or advice.
 * Each month: t = title, tasks = checklist items, ms = milestone.
 * Changing the number or order of tasks in a month will shift saved ticks for that month.
 */
(function (root) {
  const PLAN = {
    // Base-scenario income target for each of the 36 months (USD).
    baseIncome: [500, 550, 700, 900, 1100, 1400, 1600, 1700, 1800, 2000, 2100, 2200,
      2500, 2500, 2500, 2700, 2700, 2700, 3000, 3000, 3000, 3300, 3300, 3300,
      3700, 3700, 3700, 4100, 4100, 4100, 4600, 4600, 4600, 5000, 5000, 5000],

    // Default simulator inputs.
    defaults: {
      debt: 17000, rate: 3.5, family: 350, personal: 80,
      neg: true, rate2: 2.5, negM: 3, start: '2026-12'
    },

    // Money rules used by the simulator.
    rules: {
      bufferShare: 0.20,         // share of surplus saved until the buffer is full
      allowanceShare: 0.10,      // peace allowance: share of income above the threshold
      allowanceThreshold: 1000
    },

    scenarioNotes: {
      cons: 'Slow: everything takes about 2 months longer and lands 25% lower. Plan for this one emotionally.',
      base: 'Base: a steady contract by month 4–6, normal raises and a small second stream in year 3.',
      strong: "Strong: a well-paid contract lands early. Nice if it happens, but don't count on it."
    },

    phases: [
      { id: 1, name: 'Stop the bleeding', from: 1, to: 3, goal: 'Face the numbers, negotiate interest, start applying.', tgt: '$500 → $700' },
      { id: 2, name: 'Build the income floor', from: 4, to: 9, goal: 'Land one steady remote client and make the debt start shrinking.', tgt: '$900 → $1,800' },
      { id: 3, name: 'Debt attack', from: 10, to: 18, goal: 'Every spare dollar to the highest-rate loan. No new lifestyle costs.', tgt: '$2,000 → $2,700' },
      { id: 4, name: 'Stability', from: 19, to: 27, goal: 'Emergency fund, a better role, a small second stream.', tgt: '$3,000 → $3,700' },
      { id: 5, name: 'Reach $5,000', from: 28, to: 36, goal: 'Senior-level main income plus a retainer plus SaaS. No single source over 70%.', tgt: '$4,100 → $5,000' }
    ],

    behind: {
      1: 'If no lender agrees to anything, keep paying what you can, keep it in writing, and focus fully on income. The plan still works. It just takes about 3 months longer.',
      2: 'Fewer than 3 interviews after 150 applications usually means a positioning problem, not a skills problem. Rewrite the headline, shorten the CV to one page and record the demo video. If month 6 passes with no steady contract, take a local full-time job as the floor.',
      3: "Behind on debt? Check where the money actually went. Don't take on a third client or work more hours. A month that's late but still on track is fine.",
      4: 'If the emergency fund keeps getting used, family costs have probably grown. Re-run the simulator with honest numbers and adjust the target date, not your sleep.',
      5: "$4,000 with low stress is a better result than $5,000 with burnout. The target can move 6 months. Your health can't be won back as easily."
    },

    months: [
      { t: 'Face the numbers', tasks: ['List every loan in one sheet: lender, amount, monthly interest, due date, relationship.', 'Calculate your real monthly gap (income − family − your costs − interest).', 'Tell one trusted family member the full picture.', 'Update LinkedIn and GitHub. Build a one-page portfolio with 3 projects, including your SaaS products.', 'Send 5 tailored remote applications every weekday (~100 this month).', "Keep the temporary job. Don't quit anything yet."], ms: 'Debt sheet finished and 80+ applications sent.' },
      { t: 'Negotiate the interest', tasks: ['Meet each lender in person with the written plan (see Lender playbook). Ask for a lower or frozen rate in exchange for fixed payments.', 'Ask family whether anyone could lend at 0–1% to close your most expensive loan.', 'Take no new loans except a cheaper one used to close an expensive one.', 'Triage the SaaS products: keep one, put the others in maintenance mode.', 'Define one narrow freelance offer (e.g. AI/LLM integration or automation for small businesses) and publish it on Upwork.', 'Continue 5 applications/day and 30 min/day of interview practice.'], ms: 'At least one lender agrees to lower interest, and a first interview.' },
      { t: 'First extra income', tasks: ['Land 1–2 small paid jobs ($100–500): bug fixes, integrations, scripts.', 'Use Claude to deliver fast, and price by the job, not by the hour.', 'Write a short case study after every job.', 'Track every taka spent this month in one simple sheet.', 'Keep applying: aim for 3+ interviews total by month end.'], ms: 'Income reaches ~$700 and the budget sheet is up to date.' },
      { t: 'Land a steady contract', tasks: ['Accept a part-time or full-time remote contract at $1,000–1,500/mo if the client is stable and pays on time.', 'Set up reliable payment (Payoneer or Wise to your bank) and ask your bank about the current incentive on inward remittance.', 'Start the buffer: 20% of the surplus until ~$430 is saved.', 'Send the first fixed payment to each lender on the agreed date.'], ms: 'First steady monthly income secured.' },
      { t: 'Reliability over volume', tasks: ['Send the main client a short daily update and a weekly demo.', 'Limit yourself to one side client.', 'Ask every happy client for a testimonial and one referral.', 'Send all spare surplus to the highest-rate loan.'], ms: 'Main client relationship solid and income ~$1,100.' },
      { t: 'Debt stops growing', tasks: ['Check: is surplus now bigger than interest? Debt should start falling this month or next.', 'No steady contract yet? Apply to Dhaka software companies with foreign clients as the fallback.', 'Do a 6-month review: what worked, what drained time without paying.', 'Take one full day off every week from now on.'], ms: 'Debt balance falls for the first time.' },
      { t: 'Raise your rate', tasks: ['Raise your freelance rate 20% for new clients.', 'Talk to 10 users of your kept SaaS and ship the one change most of them want.', 'Fix your weekly rhythm (see Sustainable week).'], ms: 'Income ~$1,600 with no extra hours.' },
      { t: 'Productize the service', tasks: ["Package one fixed-price offer (e.g. 'Internal AI tool in 3 weeks, $1,200').", 'Build a simple landing page for it with 2 case studies.', 'Pitch it to 10 businesses or agencies directly.'], ms: 'First fixed-price package sold or seriously discussed.' },
      { t: 'Buffer complete', tasks: ['Buffer reaches one month of expenses, so all surplus now goes to debt.', 'Start one written post a week about what you built with Claude (LinkedIn or X).', 'Re-run the simulator with actual numbers.'], ms: '$430 buffer saved and 4 posts published.' },
      { t: 'Ask for more', tasks: ['After ~6 months with the main client, list your results and ask for a raise or more hours.', 'If they say no, interview for a $2,000–2,500 role while staying employed.', 'Close the highest-rate loan, or the most stressful one.'], ms: 'Income ~$2,000 or a clear path to it.' },
      { t: 'One SaaS channel', tasks: ['Pick one acquisition channel for the SaaS (SEO, directories or a community) and give it 3 hours a week.', 'Add an annual plan and make sure payment collection works.', 'Keep the weekly post habit.'], ms: "First paying SaaS user, or a clear reason why there isn't one." },
      { t: 'Year 1 review', tasks: ['Compare debt and income to the plan in the simulator.', 'Archive the SaaS if it has 0 paying users after real effort.', 'Write down 3 things that brought peace and 3 that drained it.', 'Celebrate something small with family.'], ms: 'Debt clearly falling. Base target: under ~$12k.' },
      { t: 'Upgrade the main income', tasks: ['Target $2,500+ per month: a raise, a better client or a second part-time contract.', 'Keep living costs flat. The extra money goes to debt.'], ms: 'Income ~$2,500.' },
      { t: 'Halfway mark', tasks: ['Pay off a smaller loan completely for the momentum and the relationship.', 'Get a written receipt or acknowledgement for every loan you close.'], ms: 'First loan fully closed.' },
      { t: 'YouTube pilot begins', tasks: ['Record 2 screen-recorded videos of real builds with Claude. Keep editing minimal.', 'Plan 12 videos at 2 per month. Judge the results only after all 12.'], ms: 'First 2 videos published.' },
      { t: 'Referral engine', tasks: ['Ask every past client for an introduction.', 'Approach 2 agencies abroad offering white-label development.'], ms: 'One repeatable source of new leads.' },
      { t: 'Final push', tasks: ['Send everything spare to the remaining loans.', 'No new lifestyle commitments yet. Hold until debt-free.'], ms: 'Remaining debt small enough to see the end.' },
      { t: 'Debt-free target', tasks: ['Close the last loans and get written confirmation for each.', 'Thank your lenders. These relationships may matter later.', 'Redirect the monthly debt payment straight into the emergency fund.'], ms: 'Debt-free or one payment away (base scenario: month 18–19).' },
      { t: '3-month emergency fund', tasks: ['Build savings to ~$1,500 (3 months of expenses).', 'Review family costs. Allow a deliberate, modest upgrade.'], ms: '$1,500 saved.' },
      { t: 'SaaS to $200 MRR', tasks: ['Double down on the one channel that works.', 'Raise the price for new users if retention is good.'], ms: 'SaaS ~$200/mo.' },
      { t: 'Health month', tasks: ['Get a full health check-up.', 'Rebuild one habit lost during the debt years: exercise, reading, prayer, walks.'], ms: 'Energy is stable.' },
      { t: 'Role upgrade', tasks: ['Aim for $3,000–3,300 from the main source.', 'Update the portfolio with 2 years of results.'], ms: 'Income ~$3,300.' },
      { t: 'YouTube decision', tasks: ['12 videos done: count subscribers, but mostly count leads.', 'Continue at 2 videos a month only if it brought in leads or real enjoyment. Otherwise stop.'], ms: 'Clear keep-or-stop decision.' },
      { t: 'Year 2 review', tasks: ['Compare to the plan and adjust targets honestly.', 'Check that no single client is more than 80% of income.'], ms: 'Debt-free, with growing savings.' },
      { t: 'Second engine', tasks: ['Sign one maintenance retainer ($500–800/mo) with a past client.', 'Document repeatable work so it takes fewer hours.'], ms: 'Retainer signed.' },
      { t: 'SaaS to $400 MRR', tasks: ['Add the most-requested feature and raise prices.', 'Or merge the SaaS into your service offer if growth has stalled.'], ms: 'SaaS ~$300–400/mo.' },
      { t: '6-month emergency fund', tasks: ['Savings reach about 6 months of expenses.', 'After that, stop thinking about money daily. The system is working.'], ms: '6 months saved.' },
      { t: 'Senior positioning', tasks: ['Present yourself as a senior engineer or tech lead, with 3 years of shipped results as proof.', 'Target $3,500–4,000 from the main source.'], ms: 'Income ~$4,100 combined.' },
      { t: 'Raise the retainer', tasks: ['Raise the retainer price 15–20% at renewal.', "Turn down work that doesn't fit the plan."], ms: 'Retainer at full value.' },
      { t: 'Long-term savings', tasks: ['Start a monthly DPS or buy savings certificates with a fixed share of income.', "Write down what 'enough' means for you, so the target doesn't keep moving."], ms: 'Automatic monthly saving set up.' },
      { t: 'Protect your time', tasks: ['Cut one low-value commitment.', 'Keep the hard ceiling of 50 hours a week.'], ms: 'Workload sustainable.' },
      { t: 'Systematize', tasks: ['Turn your Claude workflows into templates and checklists so delivery is faster.', 'Raise prices for new work to match your speed.'], ms: 'Same income, fewer hours.' },
      { t: 'Close the gap', tasks: ['Check how far you are from $5,000 and which stream can close the gap with the least stress.', 'Make that one move.'], ms: 'Income ~$4,600.' },
      { t: '$5,000 month', tasks: ['Main income + retainer + SaaS ≥ $5,000.', 'No single source over 70% of the total.'], ms: 'First $5,000 month.' },
      { t: 'Lock it in', tasks: ['Repeat it: a second consecutive month at or near $5,000.', 'Raise the savings rate. Keep lifestyle growth deliberate.'], ms: 'Stable $5,000 for 2 months.' },
      { t: 'Year 3 review', tasks: ['Debt-free, 6 months saved, three income streams.', 'Decide on the next 3 years from a calm place, not from pressure.'], ms: 'Financially independent, debt-free and stable.' }
    ]
  };

  if (typeof module !== 'undefined' && module.exports) module.exports = PLAN;
  else root.PLAN = PLAN;
})(typeof window !== 'undefined' ? window : globalThis);
