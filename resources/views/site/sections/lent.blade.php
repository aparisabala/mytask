{{-- Debts → Lent out: money you lent to others, what should come back and when. Open ones count in the debt-free date. --}}
@php
  $expected = array_sum(array_column($open, 'expected'));
  $when = fn (int $d) => $d < 0 ? plural_days(abs($d)).' late' : ($d === 0 ? 'today' : 'in '.plural_days($d));
@endphp
<section class="card">
  <div class="card-head">
    <h3>Others owe you{{ $open ? ': '.money($expected) : '' }}</h3>
    <x-site::modal-button id="m-lend" label="+ Money I lent" class="btn small primary" />
  </div>
  @if (! $open)
    <div class="empty"><p>Nothing lent out. When you lend money, add it with the return date and any interest. What you expect back then counts toward paying your own debts.</p><x-site::modal-button id="m-lend" label="+ Money I lent" class="btn" /></div>
  @else
  <div class="tablewrap"><table class="pay">
    <thead><tr><th>Who</th><th class="r">Lent</th><th>Interest</th><th class="r">Comes back</th><th>Return date</th><th></th></tr></thead>
    <tbody>@foreach ($open as $l)
      @php $id = (int) $l['id']; @endphp
      <tr><td><strong>{{ $l['borrower'] }}</strong>@if ($l['note'] !== '')<br><span class="muted small">{{ $l['note'] }}</span>@endif</td>
        <td class="r num">{{ money((float) $l['amount']) }}<br><span class="muted small">{{ date('j M Y', strtotime($l['lent_on'])) }}{{ $l['account'] ? ' · from '.$l['account'] : '' }}</span></td>
        <td class="small">{{ (float) $l['rate'] > 0 ? rate_pct($l['rate']).' a month' : 'none' }}</td>
        <td class="r num"><strong>{{ money($l['expected']) }}</strong></td>
        <td>{{ date('j M Y', strtotime($l['due'])) }}<br><span class="pill {{ $l['days'] < 0 ? 'bad' : ($l['days'] <= 10 ? 'warn' : '') }}">{{ $when($l['days']) }}</span></td>
        <td class="r"><span class="btns"><x-site::modal-button :id="'m-back-'.$id" label="Got it back" class="btn small primary" /><x-site::delete-button call="debts.lent.delete" :id="$id" what="entry" /></span></td></tr>
    @endforeach</tbody>
  </table></div>
  <p class="muted small">Interest is simple: amount × monthly rate × months until the return date. Until you mark it returned, “Comes back” counts as possible income in the return month (the Slow scenario assumes it’s 2 months late and 25% less).</p>
  @endif
  @if ($done)
    <details class="edit"><summary>Returned ({{ count($done) }})</summary>
      <div class="tablewrap"><table><tbody>@foreach ($done as $l)
        <tr><td>{{ $l['borrower'] }}</td><td class="r num">{{ money((float) $l['amount']) }} lent</td><td class="r num">{{ money((float) $l['returned_amount']) }} back</td><td class="small muted">{{ date('j M Y', strtotime($l['returned_on'])) }}</td><td><x-site::delete-button call="debts.lent.delete" :id="(int) $l['id']" what="entry" /></td></tr>
      @endforeach</tbody></table></div>
    </details>
  @endif
</section>

@foreach ($open as $l)
  @php $id = (int) $l['id']; @endphp
  <x-site::modal :id="'m-back-'.$id" :title="$l['borrower'].' paid you back'">
    <x-site::form call="debts.lent.returned" class="stack"><input type="hidden" name="id" value="{{ $id }}">
      <div class="row"><div class="field"><label for="ba{{ $id }}">Amount you got (৳)</label><input type="number" id="ba{{ $id }}" name="amount" min="0.01" step="0.01" value="{{ number_format($l['expected'], 2, '.', '') }}" required></div>
      <div class="field"><label for="bd{{ $id }}">Date</label><input type="date" id="bd{{ $id }}" name="d" value="{{ today_ymd() }}" required></div></div>
      @if ($hasAccounts)<div class="field"><label for="bc{{ $id }}">Into account</label><select id="bc{{ $id }}" name="account_id">{{ \App\Services\Site\Accounts::options(null, '— not tracked') }}</select></div>@endif
      <button class="btn primary">Save</button></x-site::form>
    <p class="muted small">It’s added to this month’s income as “Money returned to me”.</p><hr>
    <h3>Not yet? Change the return date</h3>
    <x-site::form call="debts.lent.due" class="inline"><input type="hidden" name="id" value="{{ $id }}">
      <label class="sr-only" for="bn{{ $id }}">New return date</label><input type="date" id="bn{{ $id }}" name="due" value="{{ $l['due'] }}" min="{{ $l['lent_on'] }}" required>
      <button class="btn">Change date</button></x-site::form>
  </x-site::modal>
@endforeach
<x-site::modal id="m-lend" title="Money I lent">
  <x-site::form call="debts.lent.store" class="stack">
    <div class="row"><div class="field"><label for="lb">To whom</label><input id="lb" name="borrower" required maxlength="100" placeholder="Name"></div>
    <div class="field"><label for="la">Amount (৳)</label><input type="number" id="la" name="amount" min="1" step="0.01" required inputmode="decimal"></div></div>
    <div class="row"><div class="field"><label for="lr">Interest (% per month, optional)</label><input type="number" id="lr" name="rate" min="0" max="100" step="0.01" placeholder="0"></div>
    @if ($hasAccounts)<div class="field"><label for="lc">From account</label><select id="lc" name="account_id">{{ \App\Services\Site\Accounts::options(null, '— not tracked') }}</select></div>@endif</div>
    <div class="row"><div class="field"><label for="lo">Lent on</label><input type="date" id="lo" name="lent_on" value="{{ today_ymd() }}" required></div>
    <div class="field"><label for="ld2">Agreed return date</label><input type="date" id="ld2" name="due" required></div></div>
    <div class="field"><label for="ln2">Note (optional)</label><input id="ln2" name="note" maxlength="200" placeholder="e.g. for hospital bill"></div>
    <button class="btn primary">Save</button></x-site::form>
  <p class="muted small">What comes back is added to your plan in the return month, so it moves your debt-free date.</p>
</x-site::modal>
