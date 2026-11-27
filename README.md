# Steady Ground

A 36-month plan to get out of high-interest debt and build a steady $5,000/month income, as a small local web app.

## Run it

Double-click `index.html`. It works straight from disk with no server and no install.

If your browser won't save progress when the page is opened from a file, run a local server instead:

```
npm start
```

That serves the folder at http://localhost:5173. It needs Node.js.

## Files

| File | What it holds |
|---|---|
| `index.html` | Page structure and the playbook text |
| `css/styles.css` | All styling, light and dark themes |
| `js/plan-data.js` | **The plan itself**: monthly tasks, milestones, phases, income targets, money rules. Edit this to change the plan. |
| `js/sim.js` | Debt and income model (pure functions, no page code) |
| `js/app.js` | Renders the page and saves progress |
| `tests/sim.test.js` | Tests for the model |

## Your progress

Ticks, logged income and debt, notes and simulator settings are saved in the browser (localStorage).
Use **Export backup** at the top of the month plan now and then, and **Import backup** to restore it or
move it to another device. Exported backups are git-ignored so personal numbers don't get committed.

Note: if you change the number or order of tasks in a month in `plan-data.js`, saved ticks for that month
can shift to different tasks.

## How the model works

Each month: income (from the chosen scenario) pays living costs, including a "peace allowance" of 10% of
income above $1,000. Then 20% of what's left goes to a buffer until it equals one month of costs.
The rest pays interest and principal. A negative month adds to the debt. After the debt is gone,
the surplus is counted as savings. Rules live in `PLAN.rules` in `plan-data.js`.

## Test

```
npm test
```
