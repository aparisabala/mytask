{{-- Money → Payments due: due dates to keep track of, with one email reminder each (default 10 days before). --}}
@php
  $remindDefault = config('site.remind_days_default');
  $when = function (int $days): string {
      if ($days < 0) return plural_days(abs($days)).' late';
      if ($days === 0) return 'today';
      if ($days === 1) return 'tomorrow';
      return 'in '.$days.' days';
  };
@endphp
@if (! $mailOn)
  <p class="note">Email reminders are off (<a href="{{ route('site.settings') }}#email">Settings → Email reminders</a>). Dates are still tracked here.</p>
@elseif ($mailErr !== '')
  <p class="note err">The last reminder email failed ({{ $mailErr }}). Check <a href="{{ route('site.settings') }}#email">Settings → Email reminders</a>.</p>
@endif

<section class="card">
  <div class="card-head">
    <h3>Coming up and late</h3>
    <x-site::modal-button id="m-payment" label="+ Payment date" class="btn small primary" />
  </div>
  @if (! $open)
    <div class="empty"><p>Nothing unpaid in the next 90 days. Add every date you must pay something: debt instalments, rent, bills, fees. You get an email {{ $remindDefault }} days before each.</p><x-site::modal-button id="m-payment" label="+ Add a payment date" /></div>
  @else
    <div class="tablewrap"><table class="pay">
      <thead><tr><th>Due</th><th>What</th><th class="r">Amount</th><th>When</th><th>Reminder</th><th></th></tr></thead>
      <tbody>@foreach ($open as $o)@include('site.sections.payment-row', ['o' => $o, 'paid' => false])@endforeach</tbody>
    </table></div>
    <p class="muted small">The next 90 days, plus anything unpaid from the last {{ config('site.overdue_lookback_days') }} days. One email per date, {{ $remindDefault }} days before (or what you set for that payment).</p>
  @endif
</section>

@if ($recentPaid || $payments)
<details class="card fold">
  <summary><h3>Paid recently and all payment dates</h3><span class="muted small">{{ count($payments) }} set up</span></summary>
  @if ($recentPaid)
    <div class="tablewrap"><table class="pay"><tbody>@foreach (array_reverse($recentPaid) as $o)@include('site.sections.payment-row', ['o' => $o, 'paid' => true])@endforeach</tbody></table></div>
  @endif
  @if ($payments)
  <div class="tablewrap"><table>
    <thead><tr><th>What</th><th>Repeats</th><th>From</th><th class="r">Amount</th><th>Email</th><th></th></tr></thead>
    <tbody>@foreach ($payments as $p)
      <tr><td>{{ $p['title'] }}@if ($p['lender']) <span class="muted small">· {{ $p['lender'] }}</span>@endif</td>
        <td>{{ config('site.pay_repeats')[$p['repeat_kind']] }}@if ($p['repeat_kind'] === 'monthly') <span class="muted small">on day {{ (int) date('j', strtotime($p['due'])) }}</span>@endif</td>
        <td class="num">{{ $p['due'] }}</td>
        <td class="r num">{{ $p['amount'] !== null ? money((float) $p['amount']) : '—' }}</td>
        <td class="small">{{ (int) $p['remind_days'] }} days before</td>
        <td><x-site::delete-button call="money.payment.delete" :id="(int) $p['id']" what="payment date" /></td></tr>
    @endforeach</tbody>
  </table></div>
  @endif
</details>
@endif

<x-site::modal id="m-payment" title="Add a payment date">
  <x-site::form call="money.payment.store" class="stack">
    <div class="field"><label for="pt">What</label><input id="pt" name="title" required maxlength="100" placeholder="e.g. Uncle loan instalment, House rent"></div>
    <div class="row"><div class="field"><label for="pa">Amount (৳, optional)</label><input type="number" id="pa" name="amount" min="1" step="1" inputmode="decimal"></div>
    <div class="field"><label for="pd">Due date (first one)</label><input type="date" id="pd" name="due" value="{{ today_ymd() }}" required></div></div>
    <div class="row"><div class="field"><label for="pr">Repeats</label><select id="pr" name="repeat_kind">{{ select_options(config('site.pay_repeats'), 'monthly', true) }}</select></div>
    <div class="field"><label for="pm">Email me (days before)</label><input type="number" id="pm" name="remind_days" min="0" max="60" value="{{ $remindDefault }}" required></div></div>
    @if ($loans)
      <div class="field"><label for="pl">For a debt (optional)</label><select id="pl" name="loan_id"><option value="0">—</option>@foreach ($loans as $l)<option value="{{ (int) $l['id'] }}">{{ $l['lender'] }}</option>@endforeach</select></div>
    @endif
    <div class="field"><label for="pn">Note (optional)</label><input id="pn" name="note" maxlength="200" placeholder="e.g. pay by bKash to 01…"></div>
    <button class="btn primary">Add</button></x-site::form>
  <p class="muted small">Monthly on the 31st falls on the last day in shorter months. “0 days before” emails on the due date.</p>
</x-site::modal>
