{{-- Status: one verdict per area, what needs attention, the 36-month path, milestones. --}}
<p class="muted">@if ($scored)<strong>{{ $okN }} of {{ $scored }} areas on track.</strong>@endif {{ ! $started ? 'The plan starts in '.month_label(1).'; until then this shows where you stand going in.' : 'Phase goal: '.fx($phase['goal']) }}</p>

<section class="card">
  <div class="card-head"><h2>36 months</h2><span class="muted small">{{ month_label(1) }} – {{ month_label(36) }}</span></div>
  <div class="strip" role="img" aria-label="Month {{ $cm }} of 36. Past months coloured by income against target.">
    @foreach ($phases as $ph)
      <div class="seg" style="grid-column:{{ (int) $ph['from_m'] }} / {{ (int) $ph['to_m'] + 1 }}"><span>{{ fx($ph['name']) }}</span></div>
    @endforeach
    @foreach ($strip as $m => $s)<a class="cell {{ $s }}" style="grid-column:{{ $m }}" href="{{ route('site.goals', ['m' => $m]) }}" title="Month {{ $m }} · {{ month_label($m) }}{{ ['ok' => ' · income on target', 'warn' => ' · income a bit short', 'bad' => ' · income well short'][$s] ?? '' }}"></a>@endforeach
  </div>
  <div class="legend"><span><i class="sw bar" style="--c:var(--good)"></i>Income on target</span><span><i class="sw bar" style="--c:var(--warn)"></i>A bit short</span><span><i class="sw bar" style="--c:var(--bad)"></i>Well short</span><span><i class="sw bar" style="--c:var(--accent)"></i>Now</span></div>
</section>

{{-- "Needs attention" is shown at the top of Home. --}}
<section class="card">
  <h2>Status by area</h2>
  <div class="tablewrap"><table class="board">
    <thead><tr><th>Area</th><th>Status</th><th class="r">Now</th><th>Compared with</th><th></th></tr></thead>
    <tbody>
    @foreach ($rows as $r)
      <tr><td><strong>{{ $r[0] }}</strong></td><td><span class="pill {{ $r[1] }}">{{ $LABEL[$r[1]] }}</span></td>
        <td class="r num">{{ $r[2] }}</td><td class="muted">{{ $r[3] }}</td><td class="r"><a href="{{ $r[5] }}">{{ $r[6] }}</a></td></tr>
    @endforeach
    </tbody>
  </table></div>
</section>

<section class="card">
  <h2>Milestones</h2>
  <table class="kv"><tbody>
    <tr><th>Debt starts falling</th><td class="r num">{{ $sum['turn'] ? 'M'.$sum['turn'].' · '.month_label($sum['turn']) : '—' }}</td></tr>
    <tr><th>Income reaches {{ fx('$5,000') }}</th><td class="r num">{{ $sum['five'] ? 'M'.$sum['five'].' · '.month_label($sum['five']) : '—' }}</td></tr>
    <tr><th>Debt-free</th><td class="r num">{{ $p['debt'] <= 0 ? 'No debt' : ($sum['free'] ? 'M'.$sum['free'].' · '.month_label($sum['free']) : 'after M36') }}</td></tr>
    <tr><th>Paid to lenders so far</th><td class="r num">{{ money($paid) }}</td></tr>
    <tr><th>Of which interest</th><td class="r num">{{ money($intPaid) }}</td></tr>
    <tr><th>This month’s milestone</th><td class="small">{{ fx($month['milestone']) }}</td></tr>
  </tbody></table>
  <p class="muted small">Dates come from the plan model (base scenario). Change its assumptions under Debts → Debt-free?</p>
</section>
