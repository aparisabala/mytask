{{-- Debt sheet: list of debts, one-form payment entry for all debts, each debt's history, and a 12-month grid per plan year. --}}
@php
  $cell = function (int $id, int $m) use ($grid, $show): ?float {
      if ($show === 'balance') return $grid['bal'][$id][$m] ?? null;
      $f = $grid['flow'][$id][$m] ?? null;
      if (! $f) return null;
      return $show === 'principal' ? $f['paid'] - $f['interest'] : $f[$show];
  };
@endphp
<section class="card part" id="debts">
  <div class="card-head"><h2>Your debts</h2><span class="btns"><x-site::modal-button id="m-debt" label="+ Debt" class="btn small primary" />@if ($open)<x-site::modal-button id="m-pay" label="Record payments" class="btn small" />@endif</span></div>
  @if ($now)
  <div class="debt-sum">
    <div><span class="eyebrow">Total owed</span><span class="num">{{ money($total) }}</span></div>
    <div><span class="eyebrow">+ Interest this month</span><span class="num">{{ money($intMonth) }}</span></div>
    <div class="all"><span class="eyebrow">Total with interest</span><span class="num">{{ money($total + $intMonth) }}</span></div>
  </div>
  @endif
  <div class="tablewrap"><table class="sheet">
    <thead><tr><th>Lender</th><th class="r">Started at</th><th>Owed as of</th><th class="r">Rate /mo</th><th>Relationship</th><th class="r">Owed now</th><th class="r">Interest /mo</th><th class="r" title="Owed now plus one month’s interest">With interest</th><th>Unpaid interest</th></tr></thead>
    <tbody>
    @foreach ($now as $i => $l)
      @php $b = max(0, (float) $l['balance']); @endphp
      <tr><td>{{ $l['lender'] }}@if ($i === 0 && $b > 0.005 && count($open) > 1) <span class="pill in">Pay first</span>@endif @if ($b <= 0.005) <span class="pill">Closed</span>@endif</td>
        <td class="r num">{{ money((float) $l['principal']) }}</td><td class="num">{{ $l['opened'] }}</td>
        <td class="r num">{{ rate_pct($l['rate']) }}</td><td>{{ $l['relationship'] }}</td>
        <td class="r num"><strong>{{ money($b) }}</strong></td><td class="r num">{{ money($b * $l['rate'] / 100) }}</td><td class="r num">{{ money($b * (1 + $l['rate'] / 100)) }}</td><td>@if ($l['compounds'])<span class="pill out">Added to debt</span>@else<span class="muted">Not added</span>@endif</td></tr>
    @endforeach
    </tbody>
    <tfoot>
      @if ($now)
      <tr class="sum"><td>Total</td><td class="r num">{{ money($startTotal) }}</td><td colspan="3"></td><td class="r num">{{ money($total) }}</td><td class="r num">{{ money($intMonth) }}</td><td class="r num"><strong>{{ money($total + $intMonth) }}</strong></td><td></td></tr>
      @endif
    </tfoot>
  </table></div>
  @if (! $now)<div class="empty"><p>No debts yet. Add each one with what you owe today and its monthly interest rate.</p><x-site::modal-button id="m-debt" label="+ Add your first debt" /></div>@endif
</section>

@if ($open)
<x-site::modal id="m-pay" title="Record payments" size="wide">
  <p class="muted small">Fill in only the debts you paid or that grew. Leave “Of which interest” blank to use this month's interest, capped at the payment. Where unpaid interest adds up, interest not paid by the month's last day is added to the debt then.</p>
  <x-site::form call="debts.record.sheet" class="stack">
    <div class="row wrap">
      <div class="field"><label for="sd">Date</label><input type="date" id="sd" name="d" value="{{ today_ymd() }}" required></div>
      @if ($hasAccounts)<div class="field"><label for="sacc">Paid from</label><select id="sacc" name="account_id">{{ \App\Services\Site\Accounts::options(null, '— not tracked') }}</select></div>@endif
      <div class="field grow"><label for="sn">Note (optional)</label><input id="sn" name="note" maxlength="200" placeholder="e.g. Paid from client invoice"></div>
    </div>
    <div class="tablewrap"><table class="sheet">
      <thead><tr><th>Lender</th><th class="r">Owed now</th><th class="r">Interest due</th><th>Last payment</th><th class="r">Paid (৳)</th><th class="r">Of which interest (৳)</th><th class="r">Added to balance (৳)</th></tr></thead>
      <tbody>
      @foreach ($open as $l)
        @php $id = (int) $l['id']; $due = round(max(0, (float) $l['balance']) * $l['rate'] / 100, 2); $lp = $last[$id] ?? null; @endphp
        <tr><td>{{ $l['lender'] }}</td><td class="r num">{{ money((float) $l['balance']) }}</td><td class="r num">{{ money($due) }}@if ($l['compounds'])@php [$mDue, $mPaid] = $interest[$id]; $left = $mDue - $mPaid; @endphp<br><span class="small {{ $left >= 1 ? 'neg' : 'pos' }}">{{ $left >= 1 ? money($left).' unpaid, added '.$monthEnd : 'paid this month' }}</span>@endif</td>
          <td class="num muted">{{ $lp ? $lp['d'].' · '.money((float) $lp['amount']) : '—' }}</td>
          <td><label class="sr-only" for="p{{ $id }}">Paid to {{ $l['lender'] }}</label><input type="number" id="p{{ $id }}" name="paid_{{ $id }}" min="0" step="0.01" inputmode="decimal"></td>
          <td><label class="sr-only" for="i{{ $id }}">Interest part for {{ $l['lender'] }}</label><input type="number" id="i{{ $id }}" name="int_{{ $id }}" min="0" step="0.01" inputmode="decimal" placeholder="{{ number_format($due, 2, '.', '') }}"></td>
          <td><label class="sr-only" for="a{{ $id }}">Added to {{ $l['lender'] }}</label><input type="number" id="a{{ $id }}" name="add_{{ $id }}" min="0" step="0.01" inputmode="decimal"></td></tr>
      @endforeach
      </tbody>
    </table></div>
    <div><button class="btn primary">Save all</button></div>
  </x-site::form>
</x-site::modal>
@endif

@if ($now)
<section class="card part" id="history">
  <div class="card-head"><h2>Each debt: history and changes</h2><a class="btn small" href="{{ route('site.export', 'loans') }}">Payments CSV</a></div>
  <p class="muted small">Open a debt to see every payment and addition, record one with a note, change its name or rate, or delete it.</p>
  @php $firstId = $open[0]['id'] ?? null; @endphp
  @foreach ($now as $l)
    @php $id = (int) $l['id']; $bal = max(0, (float) $l['balance']); $suggest = round($bal * $l['rate'] / 100, 2); @endphp
    <details class="loan">
      <summary>
        <span class="lname">{{ $l['lender'] }}@if ($id === $firstId && count($open) > 1) <span class="pill in">Pay first</span>@endif @if ($bal <= 0.005) <span class="pill">Closed</span>@endif @if ($l['compounds']) <span class="pill out" title="Unpaid interest is added to the balance at month end">Interest adds up</span>@endif</span>
        <span class="num">{{ money($bal) }}</span>
        <span class="num muted">{{ rate_pct($l['rate']) }}/mo</span>
      </summary>
      <div class="loan-body">
        <p class="muted small">Started {{ $l['opened'] }} at {{ money((float) $l['principal']) }}{{ $l['relationship'] !== '' ? ' · '.$l['relationship'] : '' }} · interest now about {{ money($suggest) }}/month @if ($l['notes'] !== '')<br>{!! nl2br(e($l['notes'])) !!}@endif</p>
        <x-site::form call="debts.record.store" class="row wrap">
          <input type="hidden" name="loan_id" value="{{ $id }}">
          <div class="field"><label for="mk{{ $id }}">Record</label><select id="mk{{ $id }}" name="kind"><option value="payment">Payment</option><option value="charge">Added to balance</option></select></div>
          <div class="field"><label for="md{{ $id }}">Date</label><input type="date" id="md{{ $id }}" name="d" value="{{ today_ymd() }}" required></div>
          <div class="field"><label for="ma{{ $id }}">Amount (৳)</label><input type="number" id="ma{{ $id }}" name="amount" min="0.01" step="0.01" required></div>
          <div class="field"><label for="mi{{ $id }}">Of which interest (৳)</label><input type="number" id="mi{{ $id }}" name="interest" min="0" step="0.01" value="{{ $suggest }}"></div>
          @if ($hasAccounts)<div class="field"><label for="mac{{ $id }}">Paid from</label><select id="mac{{ $id }}" name="account_id">{{ \App\Services\Site\Accounts::options(null, '— not tracked') }}</select></div>@endif
          <div class="field grow"><label for="mn{{ $id }}">Note</label><input id="mn{{ $id }}" name="note" maxlength="200"></div>
          <button class="btn primary">Save</button>
        </x-site::form>
        <p class="muted small">“Added to balance” is for unpaid interest the lender adds, or more money borrowed from the same person.</p>
        @if (! empty($moves[$id]))
        <div class="tablewrap"><table>
          <thead><tr><th>Date</th><th>Type</th><th class="r">Amount</th><th class="r">Interest</th><th class="r">Principal</th><th>Note</th><th></th></tr></thead>
          <tbody>@foreach ($moves[$id] as $mv)
            <tr><td class="num">{{ $mv['d'] }}</td><td>{{ $mv['kind'] === 'payment' ? 'Payment' : ($mv['auto'] ? 'Unpaid interest' : 'Added') }}</td>
              <td class="r num">{{ money((float) $mv['amount']) }}</td><td class="r num">{{ $mv['kind'] === 'payment' ? money((float) $mv['interest']) : '—' }}</td>
              <td class="r num">{{ $mv['kind'] === 'payment' ? money($mv['amount'] - $mv['interest']) : '+'.money((float) $mv['amount']) }}</td>
              <td>{{ $mv['note'] }}</td><td>@if ($mv['auto'])<span class="muted small" title="Added automatically at month end">auto</span>@else<x-site::delete-button call="debts.record.delete" :id="(int) $mv['id']" what="record" />@endif</td></tr>
          @endforeach</tbody></table></div>
        @endif
        <details class="edit"><summary>Edit or delete this debt (name, rate, notes)</summary>
          <x-site::form call="debts.loan.update" class="row wrap">
            <input type="hidden" name="id" value="{{ $id }}">
            <div class="field"><label for="ul{{ $id }}">Lender</label><input id="ul{{ $id }}" name="lender" value="{{ $l['lender'] }}" required></div>
            <div class="field"><label for="ur{{ $id }}">Rate (%/month)</label><input type="number" id="ur{{ $id }}" name="rate" min="0" max="100" step="0.01" value="{{ $l['rate'] }}" required></div>
            <div class="field"><label for="ux{{ $id }}">Relationship</label><input id="ux{{ $id }}" name="relationship" value="{{ $l['relationship'] }}"></div>
            <div class="field grow"><label for="un{{ $id }}">Notes</label><input id="un{{ $id }}" name="notes" value="{{ $l['notes'] }}"></div>
            @if ($hasAccounts)<div class="field"><label for="ua{{ $id }}">Money went into</label><select id="ua{{ $id }}" name="account_id">{{ \App\Services\Site\Accounts::options($l['account_id'] ? (int) $l['account_id'] : null, 'Not into an account') }}</select></div>@endif
            <label class="check"><input type="checkbox" name="compounds" value="1" @checked($l['compounds'])> Unpaid interest is added to what I owe</label>
            <button class="btn">Save</button>
          </x-site::form>
          <x-site::delete-button call="debts.loan.delete" :id="$id" what="debt and its history" />
        </details>
      </div>
    </details>
  @endforeach
</section>
@endif

<section class="card part" id="grid">
  <div class="card-head">
    <h2>Month by month · Year {{ $year }}</h2>
    <form method="get" action="{{ route('site.debts') }}" class="inline">
      <label for="sy" class="sr-only">Year</label>
      <select id="sy" name="y" data-autosubmit>@for ($y = 1; $y <= 3; $y++)<option value="{{ $y }}" @selected($y === $year)>Year {{ $y }} · {{ month_label($y * 12 - 11) }}–{{ month_label($y * 12) }}</option>@endfor</select>
      <label for="ss" class="sr-only">Show</label>
      <select id="ss" name="show" data-autosubmit>{{ select_options($SHOW, $show, true) }}</select>
      <noscript><button class="btn small">Show</button></noscript>
      @if ($grid['loans'])<a class="btn small" href="{{ route('site.export', 'loans') }}">Payments CSV</a>@endif
    </form>
  </div>
  @if (! $grid['loans'])
    <p class="empty">The grid fills in once you add a debt.</p>
  @else
  <div class="tablewrap"><table class="sheet grid">
    <thead><tr><th>Lender</th>
      @foreach ($grid['months'] as $m)<th class="r{{ $m === $cur ? ' now' : '' }}" title="Month {{ $m }}">{{ month_start($m)->format('M y') }}</th>@endforeach
      @if ($show !== 'balance')<th class="r">Year</th>@endif</tr></thead>
    <tbody>
    @php $colSum = []; $grand = 0.0; @endphp
    @foreach ($grid['loans'] as $l)
      @php $id = (int) $l['id']; $rowSum = 0.0; @endphp
      <tr><td>{{ $l['lender'] }}</td>
      @foreach ($grid['months'] as $m)
        @php $v = $cell($id, $m); if ($v !== null) { $rowSum += $v; $colSum[$m] = ($colSum[$m] ?? 0) + $v; } @endphp
        <td class="r num{{ $m === $cur ? ' now' : '' }}">@if ($v === null)<span class="muted">—</span>@else{{ money($v) }}@endif</td>
      @endforeach
      @php $grand += $rowSum; @endphp
      @if ($show !== 'balance')<td class="r num"><strong>{{ money($rowSum) }}</strong></td>@endif</tr>
    @endforeach
    </tbody>
    <tfoot><tr class="sum"><td>Total</td>
      @foreach ($grid['months'] as $m)<td class="r num{{ $m === $cur ? ' now' : '' }}">{{ isset($colSum[$m]) ? money($colSum[$m]) : '—' }}</td>@endforeach
      @if ($show !== 'balance')<td class="r num">{{ money($grand) }}</td>@endif</tr></tfoot>
  </table></div>
  <p class="muted small">{{ $show === 'balance' ? 'Balance on the last day of each month; the current month shows today. Future months stay empty.' : 'Totals of what you recorded in each month.' }} Records dated before {{ month_label(1) }} count in the first month. Highlighted: the current month.</p>
  @endif
</section>

<x-site::modal id="m-debt" title="Add a debt">
  <x-site::form call="debts.loan.store" class="stack">
    <div class="row"><div class="field"><label for="nl">Lender</label><input id="nl" name="lender" required maxlength="100" placeholder="Name or initials"></div>
    <div class="field"><label for="nx">Relationship</label><input id="nx" name="relationship" maxlength="100" placeholder="Family, friend, moneylender…"></div></div>
    <div class="row"><div class="field"><label for="np">You owe now (৳)</label><input type="number" id="np" name="principal" min="0" step="0.01" required inputmode="decimal"></div>
    <div class="field"><label for="nr">Interest (% per month)</label><input type="number" id="nr" name="rate" min="0" max="100" step="0.01" required placeholder="3.5"></div></div>
    <div class="field"><label for="no">Owed as of</label><input type="date" id="no" name="opened" value="{{ today_ymd() }}" required></div>
    <div class="field"><label for="nacc">Where did the borrowed money go?</label>
      @if ($hasAccounts)
        <select id="nacc" name="account_id">{{ \App\Services\Site\Accounts::options(null, 'Not into an account (older debt, or already spent)') }}</select>
        <p class="muted small">Choose an account only for money you borrow now. It’s added to that account’s balance on the “Owed as of” date.</p>
      @else
        <p class="muted small">To show borrowed money in your cash or bank balance, first <a href="{{ route('site.money') }}#m-account">add that account</a> on Money.</p>
      @endif
    </div>
    <label class="check"><input type="checkbox" name="compounds" value="1"> Unpaid interest is added to what I owe</label>
    <div class="field"><label for="nn">Notes (optional)</label><textarea id="nn" name="notes" rows="2" placeholder="Due dates, what was agreed"></textarea></div>
    <button class="btn primary">Add debt</button></x-site::form>
  <p class="muted small">Monthly rate from what you pay: interest per month ÷ amount × 100. Example: ৳20,000 ÷ ৳5,00,000 × 100 = 4%.</p>
</x-site::modal>
