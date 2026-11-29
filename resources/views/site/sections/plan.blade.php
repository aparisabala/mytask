{{-- Goals → Plan: all 36 months, each month's tasks, plan vs actual, and the monthly review. --}}
<div class="overall"><span class="muted small">All plan tasks</span><x-site::progress :done="$allD" :total="$allN" /><span class="num small">{{ $allD }} / {{ $allN }}</span></div>

<nav class="chips" aria-label="Months">
@for ($i = 1; $i <= 36; $i++)
  @if ($i % 12 === 1)<span class="year">Year {{ (int) ceil($i / 12) }}</span>@endif
  @php [$n, $d] = $counts[$i] ?? [0, 0]; @endphp
  <a class="chip{{ $i === $cur ? ' now' : '' }}" href="{{ route('site.goals', ['m' => $i]) }}" @if ($i === $m) aria-current="page" @endif title="{{ month_label($i) }}">{{ $i }}<span class="fill"><i style="width:{{ $n ? round($d / $n * 100) : 0 }}%"></i></span></a>
@endfor
</nav>
<p class="muted small">Bar under each month: tasks done. Outlined: the current month.</p>

<div class="grid2 wide-left">
  <section class="card">
    <p class="tag">Phase {{ (int) $phase['id'] }} · {{ fx($phase['name']) }}</p>
    <p class="eyebrow">Month {{ $m }} · {{ month_label($m) }}</p>
    <h2>{{ fx($month['title']) }}</h2>
    <ul class="tasks">@foreach ($tasks as $t)<x-site::task-row :t="$t" :editable="true" />@endforeach</ul>
    <x-site::form call="plan.task.store" class="inline">
      <input type="hidden" name="m" value="{{ $m }}">
      <label class="sr-only" for="newtask">New task</label>
      <input id="newtask" name="text" placeholder="Add your own task for this month" maxlength="300" required>
      <button class="btn">Add</button>
    </x-site::form>
    <div class="milestone"><b>Milestone:</b> {{ fx($month['milestone']) }}</div>
    <p class="behind"><b>If you’re behind:</b> {{ fx($phase['if_behind']) }}</p>
    <div class="pager">
      @if ($m > 1)<a class="btn" href="{{ route('site.goals', ['m' => $m - 1]) }}">← Month {{ $m - 1 }}</a>@endif
      @if ($m < 36)<a class="btn primary" href="{{ route('site.goals', ['m' => $m + 1]) }}">Month {{ $m + 1 }} →</a>@endif
    </div>
  </section>

  <div class="stack">
    <section class="card">
      <h3>Plan vs actual</h3>
      <table class="kv">
        <tr><th></th><th class="r">Plan</th><th class="r">Actual</th></tr>
        <tr><td>Income</td><td class="r num">{{ money($target) }}</td><td class="r num">{{ $act['started'] ? money($act['income']) : '—' }}</td></tr>
        <tr><td>Debt at month end</td><td class="r num">{{ money($model['debt']) }}</td><td class="r num">{{ money($act['debt']) }}</td></tr>
        <tr><td>Loan payments</td><td class="r num">{{ money($model['toDebt'] > 0 ? $model['toDebt'] : 0) }}</td><td class="r num">{{ $act['started'] ? money($act['paid']) : '—' }}</td></tr>
      </table>
      <p class="muted small">Plan uses the base scenario with your simulator settings. Actuals come from Money and Loans.</p>
      @if ($act['started'] && $act['income'] > 0)
        @php
          $r = $target > 0 ? $act['income'] / $target : INF;
          [$cls, $txt] = $r >= .95 ? ['ok', '● On track'] : ($r >= .7 ? ['warn', '▲ A little behind, which is normal'] : ['bad', '■ Behind. Read the note on the left']);
        @endphp
        <p class="status {{ $cls }}">{{ $txt }}</p>
      @endif
    </section>
    <section class="card">
      <h3>Month review</h3>
      <x-site::form call="plan.review.update" class="stack">
        <input type="hidden" name="m" value="{{ $m }}">
        <fieldset class="mood"><legend>How did this month feel?</legend>
          @foreach ([1 => 'Very hard', 2 => 'Hard', 3 => 'Okay', 4 => 'Good', 5 => 'Calm'] as $v => $lab)
            <label><input type="radio" name="mood" value="{{ $v }}" @checked((int) $review['mood'] === $v)><span>{{ $lab }}</span></label>
          @endforeach
        </fieldset>
        <div class="field"><label for="note">Notes</label><textarea id="note" name="note" rows="4" placeholder="What went well, what drained you, what to change">{{ $review['note'] }}</textarea></div>
        <button class="btn">Save review</button>
      </x-site::form>
    </section>
  </div>
</div>
