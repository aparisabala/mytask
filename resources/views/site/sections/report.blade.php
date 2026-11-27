{{-- Progress: income and debt against the plan, month by month, and where money came from and went. --}}
<div class="grid2">
  <section class="card">
    <h2>Income: actual vs plan</h2>
    {{ \App\Support\Site\Chart::svg([
        ['name' => 'Actual income', 'color' => 'var(--accent)', 'type' => 'bar', 'data' => $actInc],
        ['name' => 'Plan target', 'color' => 'var(--muted)', 'dash' => true, 'data' => $tgtInc],
    ], $n, ['label' => 'Monthly income, actual and plan']) }}
  </section>
  <section class="card">
    <h2>Debt: actual vs model</h2>
    {{ \App\Support\Site\Chart::svg([
        ['name' => 'Actual debt', 'color' => 'var(--debt)', 'dots' => true, 'data' => $actDebt],
        ['name' => 'Model', 'color' => 'var(--muted)', 'dash' => true, 'data' => $modelDebt],
    ], $n, ['label' => 'Debt at month end, actual and model']) }}
  </section>
</div>

<section class="card">
  <div class="card-head"><h2>Month by month</h2>
    <span class="downloads"><a class="btn small" href="{{ route('site.export', 'entries') }}">Money CSV</a><a class="btn small" href="{{ route('site.export', 'loans') }}">Loans CSV</a><a class="btn small" href="{{ route('site.export', 'jobs') }}">Jobs CSV</a><a class="btn small" href="{{ route('site.export', 'tasks') }}">Tasks CSV</a></span>
  </div>
  <div class="tablewrap"><table>
    <thead><tr><th>Month</th><th class="r">Income</th><th class="r">Target</th><th class="r">Living</th><th class="r">Loan paid</th><th class="r">Interest</th><th class="r">Left over</th><th class="r">Debt end</th><th class="r">Model</th><th class="r">Tasks</th><th>Mood</th></tr></thead>
    <tbody>
    @for ($m = 1; $m <= $upto; $m++)
      @php $r = $rows[$m]; [$tn, $td] = $counts[$m] ?? [0, 0]; $gap = $r['income'] - $r['target']; @endphp
      <tr><td>{{ $m }} · {{ month_label($m) }}</td>
        <td class="r num">{{ money($r['income']) }}</td>
        <td class="r num {{ $r['income'] > 0 ? ($gap >= -0.05 * $r['target'] ? 'pos' : 'neg') : '' }}">{{ money($r['target']) }}</td>
        <td class="r num">{{ money($r['expense']) }}</td>
        <td class="r num">{{ money($r['paid']) }}</td>
        <td class="r num">{{ money($r['interest']) }}</td>
        <td class="r num {{ $r['net'] < 0 ? 'neg' : '' }}">{{ money($r['net'], true) }}</td>
        <td class="r num">{{ money($r['debt']) }}</td>
        <td class="r num muted">{{ money($r['model']) }}</td>
        <td class="r num">{{ $td }}/{{ $tn }}</td>
        <td>@isset($moods[$m]){{ str_repeat('●', (int) $moods[$m]) }}<span class="muted">{{ str_repeat('○', 5 - (int) $moods[$m]) }}</span>@endisset</td></tr>
    @endfor
    </tbody>
  </table></div>
</section>

<div class="grid3">
  <section class="card">
    <h3>Income streams</h3>
    @if (! $streams)<p class="empty">No income recorded yet.</p>@else
      <ul class="breakdown">
      @foreach ($streams as $s)
        @php $pct = $s['total'] / $incTotal * 100; @endphp
        <li><span>{{ $s['category'] }}</span><span class="num">{{ round($pct) }}%</span><div class="bar"><i style="width:{{ round($pct) }}%"></i></div></li>
      @endforeach
      </ul>
      @if ($topShare > 70 && $upto >= 19)<p class="status warn">▲ {{ $top['category'] }} is {{ round($topShare) }}% of income. The year-3 goal is no source above 70%.</p>@endif
    @endif
  </section>
  <section class="card">
    <h3>Living costs</h3>
    @if (! $costs)<p class="empty">No costs recorded yet.</p>@else
      <ul class="breakdown">
      @foreach ($costs as $c)
        @php $pct = $c['total'] / $expTotal * 100; @endphp
        <li><span>{{ $c['category'] }}</span><span class="num">{{ money((float) $c['total']) }}</span><div class="bar"><i style="width:{{ round($pct) }}%"></i></div></li>
      @endforeach
      </ul>
      <p class="muted small">Average {{ money($expTotal / $upto) }} per month.</p>
    @endif
  </section>
  <section class="card">
    <h3>Applications</h3>
    @php $jt = array_sum($funnel); @endphp
    @if (! $jt)<p class="empty">No applications recorded yet.</p>@else
      <ul class="breakdown">
      @foreach (config('site.job_statuses') as $k => $lab)
        @php $c = (int) ($funnel[$k] ?? 0); @endphp
        <li><span>{{ $lab }}</span><span class="num">{{ $c }}</span><div class="bar"><i style="width:{{ round($c / $jt * 100) }}%"></i></div></li>
      @endforeach
      </ul>
    @endif
  </section>
</div>
