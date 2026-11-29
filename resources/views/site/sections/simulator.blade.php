{{-- Debts → Debt-free?: the plan model with your debts, income plan and living costs. --}}
@php
  $debt = []; $inc = [];
  foreach ($res['rows'] as $m => $r) { $debt[$m] = $r['debt']; $inc[$m] = $r['inc']; }
@endphp
<section class="card">
  <div class="card-head">
    <p class="muted small">If things go as planned: your debts (from above), your income plan and your living costs. Scenario: <strong>{{ config('site.scenarios')[$sc] ?? $sc }}</strong>{{ $p['neg'] ? ' · assumes lenders lower the rate to '.$p['rate2'].'%/mo from month '.(int) $p['negM'] : '' }}.</p>
    <x-site::modal-button id="m-sim" label="Change assumptions" class="btn small" />
  </div>
  <div class="tiles three">
    <x-site::tile label="Debt-free" :value="$p['debt'] <= 0 ? 'No debt' : ($s['free'] ? 'Month '.$s['free'] : 'Not in 36 mo')" :sub="$p['debt'] <= 0 ? 'nothing on the Debts page' : ($s['free'] ? e(month_label($s['free'])) : '')" :tone="$s['free'] ? 'good' : 'bad'" />
    <x-site::tile label="Peak debt" :value="money($s['peak'])" />
    <x-site::tile label="Debt starts falling" :value="$s['turn'] ? 'Month '.$s['turn'] : '—'" />
    <x-site::tile label="Interest paid" :value="money($s['interest'])" />
    <x-site::tile label="Saved by M36" :value="money($s['saved'])" sub="if costs stay flat" />
    <x-site::tile :label="fx('$5,000').' month'" :value="$s['five'] ? 'Month '.$s['five'] : 'Not yet'" />
  </div>
  {{ \App\Support\Site\Chart::svg([
      ['name' => 'Monthly income', 'color' => 'var(--accent)', 'data' => $inc],
      ['name' => 'Debt remaining', 'color' => 'var(--debt)', 'dash' => true, 'data' => $debt],
  ], 36, ['ref' => [usd(5000), fx('$5,000').' goal'], 'label' => 'Projected income and debt over 36 months']) }}
  <details><summary>Show the table</summary>
    <div class="tablewrap tall"><table>
      <thead><tr><th>Month</th><th class="r">Income</th><th class="r">Living</th><th class="r">Interest</th><th class="r">To debt</th><th class="r">Debt left</th><th class="r">Savings</th></tr></thead>
      <tbody>@foreach ($res['rows'] as $m => $r)
        <tr><td>{{ $m }} · {{ month_label($m) }}</td><td class="r num">{{ money($r['inc']) }}</td><td class="r num">{{ money($r['exp']) }}</td><td class="r num">{{ money($r['interest']) }}</td><td class="r num">{{ money($r['toDebt']) }}</td><td class="r num">{{ money($r['debt']) }}</td><td class="r num">{{ money($r['buf'] + $r['save']) }}</td></tr>
      @endforeach</tbody>
    </table></div>
  </details>
</section>

<x-site::modal id="m-sim" title="Change assumptions">
  <x-site::form call="debts.simulator.update" class="stack">
    <div class="fromsheet">
      <div><span class="eyebrow">Debt at plan start</span><span class="num">{{ money($p['debt']) }}</span></div>
      <div><span class="eyebrow">Average rate</span><span class="num">{{ $p['debt'] > 0 ? rate_pct($p['rate']).'/mo' : '—' }}</span></div>
      <p class="muted small">{{ $nLoans ? 'From your '.$nLoans.' debt'.($nLoans === 1 ? '' : 's').' on the Debts list above. Change them there.' : 'No debts on the Debts list above yet, so the model starts at zero. Add your debts there.' }}</p>
    </div>
    <div class="row">
      <div class="field"><label for="sf">Family (৳/mo)</label><input type="number" id="sf" name="family" min="0" step="1" value="{{ $p['family'] }}" required></div>
      <div class="field"><label for="sp">Your own costs (৳/mo)</label><input type="number" id="sp" name="personal" min="0" step="1" value="{{ $p['personal'] }}" required></div>
    </div>
    <label class="check"><input type="checkbox" name="negotiate" value="1" @checked($p['neg'])> Lenders agree to lower interest (what if)</label>
    <div class="row">
      <div class="field"><label for="sr2">New rate (%/mo)</label><input type="number" id="sr2" name="rate2" min="0" max="100" step="0.01" value="{{ $p['rate2'] }}" required></div>
      <div class="field"><label for="snm">From month</label><input type="number" id="snm" name="neg_month" min="1" max="36" value="{{ $p['negM'] }}" required></div>
    </div>
    <fieldset class="seg"><legend>Income scenario</legend>
      @foreach (config('site.scenarios') as $k => $lab)<label><input type="radio" name="scenario" value="{{ $k }}" @checked($k === $sc)><span>{{ $lab }}</span></label>@endforeach
    </fieldset>
    <p class="muted small">{{ config('site.scenario_notes')[$sc] ?? '' }}</p>
    <button class="btn primary">Update</button>
  </x-site::form>
</x-site::modal>
