{{-- Money → Income plan: what you expect to earn each month. Fixed (every month), extra (one month), future (expected later). --}}
@php
  $kinds = config('site.income_kinds');
  $range = function (array $r): string {
      $f = month_label(\App\Services\Site\IncomePlan::monthOf($r['from_month']));
      if ($r['kind'] === 'extra') return 'in '.$f;
      return 'from '.$f.($r['to_month'] ? ' until '.month_label(\App\Services\Site\IncomePlan::monthOf($r['to_month'])) : ' on');
  };
@endphp
<section class="card">
  <div class="card-head">
    <h3>What you expect to earn</h3>
    <x-site::modal-button id="m-income" label="+ Planned income" class="btn small primary" />
  </div>
  @if (! $lines)
    <div class="empty"><p>No income planned yet, so every target is {{ money(0) }}. Add your fixed income first (salary, retainer), then any extra or future income.</p><x-site::modal-button id="m-income" label="+ Plan your income" /></div>
  @else
  <div class="tablewrap"><table>
    <thead><tr><th>Type</th><th>Source</th><th>When</th><th class="r">Amount</th><th></th></tr></thead>
    <tbody>@foreach ($lines as $r)
      <tr><td><span class="pill {{ $r['kind'] === 'fixed' ? 'in' : ($r['kind'] === 'future' ? 'warn' : '') }}">{{ $kinds[$r['kind']] }}</span></td>
        <td>{{ $r['source'] }}@if ($r['category'] !== '') <span class="muted small">· {{ $r['category'] }}</span>@endif @if ($r['note'] !== '')<br><span class="muted small">{{ $r['note'] }}</span>@endif</td>
        <td class="small">{{ $range($r) }}</td>
        <td class="r num">{{ money((float) $r['amount']) }}@if ($r['kind'] !== 'extra')<span class="muted small">/mo</span>@endif</td>
        <td><x-site::delete-button action="income_plan_delete" :id="(int) $r['id']" what="income line" /></td></tr>
    @endforeach</tbody>
  </table></div>
  @endif
  <p class="muted small">Every income target in the app comes from here. Nothing planned means a target of {{ money(0) }}.</p>
</section>
<section class="card">
  <div class="card-head">
    <h3>Planned vs actual · Year {{ $year }}</h3>
    <form method="get" action="{{ route('site.money') }}" class="inline">
      <label for="iy" class="sr-only">Year</label>
      <select id="iy" name="y" data-autosubmit>@for ($y = 1; $y <= 3; $y++)<option value="{{ $y }}" @selected($y === $year)>Year {{ $y }} · {{ month_label($y * 12 - 11) }}–{{ month_label($y * 12) }}</option>@endfor</select>
      <noscript><button class="btn small">Show</button></noscript>
    </form>
  </div>
  <div class="tablewrap"><table class="sheet">
    <thead><tr><th>Month</th><th class="r">Fixed</th><th class="r">Extra</th><th class="r">Future</th><th class="r">Planned</th><th class="r">Actual</th><th class="r">Difference</th></tr></thead>
    <tbody>
    @php $sum = ['fixed' => 0, 'extra' => 0, 'future' => 0, 'total' => 0]; $actSum = 0.0; @endphp
    @for ($m = $first; $m <= $first + 11; $m++)
      @php $r = $months[$m]; foreach ($sum as $k => $_) { $sum[$k] += $r[$k]; } $a = $actual[$m]; if ($a !== null) { $actSum += $a; } @endphp
      <tr @if ($m === $cm) class="cur" @endif><td>{{ $m }} · {{ month_label($m) }}</td>
        <td class="r num">@if ($r['fixed']){{ money($r['fixed']) }}@else<span class="muted">—</span>@endif</td>
        <td class="r num">@if ($r['extra']){{ money($r['extra']) }}@else<span class="muted">—</span>@endif</td>
        <td class="r num">@if ($r['future']){{ money($r['future']) }}@else<span class="muted">—</span>@endif</td>
        <td class="r num"><strong>{{ money($r['total']) }}</strong></td>
        <td class="r num">@if ($a === null)<span class="muted">—</span>@else{{ money($a) }}@endif</td>
        <td class="r num {{ $a === null ? '' : ($a >= $r['total'] ? 'pos' : 'neg') }}">{{ $a === null ? '' : money($a - $r['total'], true) }}</td></tr>
    @endfor
    </tbody>
    <tfoot><tr class="sum"><td>Year {{ $year }}</td><td class="r num">{{ money($sum['fixed']) }}</td><td class="r num">{{ money($sum['extra']) }}</td><td class="r num">{{ money($sum['future']) }}</td><td class="r num">{{ money($sum['total']) }}</td><td class="r num">{{ money($actSum) }}</td><td></td></tr></tfoot>
  </table></div>
  <p class="muted small">Actual comes from Money. Future income is counted in “Planned”; the Simulator’s Slow scenario delays it 2 months and lowers it 25%.</p>
</section>

<x-site::modal id="m-income" title="Add planned income">
  <x-site::form action="income_plan_add" class="stack">
    <fieldset class="seg"><legend>Type</legend>@foreach ($kinds as $k => $lab)<label><input type="radio" name="kind" value="{{ $k }}" @checked($k === 'fixed')><span>{{ $lab }}</span></label>@endforeach</fieldset>
    <ul class="muted small kinds">@foreach ($KIND_NOTE as $k => $t)<li><b>{{ $kinds[$k] }}:</b> {{ $t }}</li>@endforeach</ul>
    <div class="row"><div class="field"><label for="is">Source</label><input id="is" name="source" required maxlength="100" placeholder="e.g. Office salary, Client X"></div>
    <div class="field"><label for="ic">Category</label><select id="ic" name="category" data-newcat="ic_new">{{ select_options(\App\Services\Site\Categories::all('income'), 'Main contract') }}<option value="__new">+ New income type…</option></select></div></div>
    <div class="field newcat" id="ic_new"><label for="ic_newn">Name of the new type</label><input id="ic_newn" name="new_category" maxlength="60" placeholder="e.g. Rent received"></div>
    <div class="field"><label for="ia">Amount (৳ per month; for extra, the one-off amount)</label><input type="number" id="ia" name="amount" min="1" step="1" required inputmode="decimal"></div>
    <div class="row"><div class="field"><label for="if">From (or the month, for extra)</label><input type="month" id="if" name="from_month" value="{{ month_start($cm)->format('Y-m') }}" required></div>
    <div class="field"><label for="it">Until (optional)</label><input type="month" id="it" name="to_month"></div></div>
    <div class="field"><label for="in">Note (optional)</label><input id="in" name="note" maxlength="200" placeholder="e.g. paid on the 5th"></div>
    <button class="btn primary">Add to plan</button></x-site::form>
  <p class="muted small">Leave “Until” empty if it continues to the end of the plan. “Until” is ignored for extra income.</p>
</x-site::modal>
