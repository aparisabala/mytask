{{-- Money → Balances: how much is in each place you keep money (bank, mobile wallet, cash), and in total. --}}
@php
  $kinds = config('site.account_kinds');
  $stale = fn (?string $d) => $d === null || days_between($d, today_ymd()) > 30;
@endphp
<section class="card">
  <div class="card-head">
    <h3>Your accounts</h3>
    <span class="btns"><x-site::modal-button id="m-account" label="+ Account" class="btn small primary" />@if (count($accts) >= 2)<x-site::modal-button id="m-transfer" label="Move money" class="btn small" />@endif</span>
  </div>
  @if (! $accts)
    <div class="empty"><p>No accounts yet. Add each place you keep money (BRAC Bank, bKash, cash…) with what it holds today.</p><x-site::modal-button id="m-account" label="+ Add your first account" /></div>
  @else
  <div class="tablewrap"><table class="sheet">
    <thead><tr><th>Account</th><th class="r">Balance now</th><th>Last checked</th><th>Correct it to what it really holds</th></tr></thead>
    <tbody>
    @foreach ($accts as $a)
      @php $id = (int) $a['id']; @endphp
      <tr @if ($id === $sel) class="cur" @endif>
        <td><a href="{{ route('site.money', ['a' => $id]) }}"><strong>{{ $a['name'] }}</strong></a> <span class="muted small">{{ $kinds[$a['kind']] }}</span></td>
        <td class="r num {{ $a['balance'] < 0 ? 'neg' : '' }}"><strong>{{ money($a['balance']) }}</strong></td>
        <td class="small {{ $stale($a['set_on']) ? 'neg' : 'muted' }}">{{ $a['set_on'] ? date('j M Y', strtotime($a['set_on'])).($stale($a['set_on']) ? ' · check it' : '') : 'never' }}</td>
        <td><x-site::form call="money.account.balance" class="inline setbal"><input type="hidden" name="id" value="{{ $id }}"><input type="hidden" name="d" value="{{ today_ymd() }}">
          <label class="sr-only" for="sb{{ $id }}">New balance for {{ $a['name'] }}</label><input type="number" id="sb{{ $id }}" name="amount" step="0.01" placeholder="{{ number_format($a['balance'], 0, '.', '') }}" required inputmode="decimal">
          <button class="btn small">Set</button></x-site::form></td>
      </tr>
    @endforeach
    </tbody>
    <tfoot><tr class="sum"><td>Total</td><td class="r num">{{ money($total) }}</td><td colspan="2"></td></tr></tfoot>
  </table></div>
  <p class="muted small">Balances move with the income, costs and debt payments you record against an account, and with money you move between accounts. “Set” corrects an account to what it really holds today. Click an account name to see its activity.</p>
  @endif
</section>

@if ($selAcct)
<details class="card fold">
  <summary><h3>{{ $selAcct['name'] }}: activity</h3><span class="num">{{ money($selAcct['balance']) }}</span></summary>
  @if (! $activity)<p class="empty">Nothing recorded for this account yet. Choose it as the account when you add income, costs or debt payments.</p>@else
  <div class="tablewrap"><table>
    <thead><tr><th>Date</th><th>What</th><th>Details</th><th class="r">Amount</th></tr></thead>
    <tbody>
    @foreach ($activity as $r)
      @php $sign = in_array($r['what'], ['income', 'in', 'borrow'], true) ? '+' : (in_array($r['what'], ['expense', 'loan', 'out', 'lent'], true) ? '−' : '='); @endphp
      <tr><td class="num">{{ $r['d'] }}</td><td>{{ $WHAT[$r['what']] ?? $r['what'] }}</td>
        <td>@if ($r['other']){{ ($r['what'] === 'out' ? 'to ' : 'from ').$r['other'].($r['note'] !== '' ? ' · ' : '') }}@endif{{ (string) $r['note'] }}</td>
        <td class="r num {{ $sign === '+' ? 'pos' : ($sign === '−' ? 'neg' : '') }}">{{ $sign === '=' ? '= ' : $sign }}{{ money((float) $r['amount']) }}</td></tr>
    @endforeach
    </tbody>
  </table></div>
  @endif
  @if ($transfers)
    <h3>Recent money moved between accounts</h3>
    <div class="tablewrap"><table>
      <thead><tr><th>Date</th><th>From</th><th>To</th><th class="r">Amount</th><th>Note</th><th></th></tr></thead>
      <tbody>@foreach ($transfers as $t)
        <tr><td class="num">{{ $t['d'] }}</td><td>{{ $t['from_name'] }}</td><td>{{ $t['to_name'] }}</td><td class="r num">{{ money((float) $t['amount']) }}</td><td>{{ $t['note'] }}</td><td><x-site::delete-button call="money.transfer.delete" :id="(int) $t['id']" what="transfer" /></td></tr>
      @endforeach</tbody>
    </table></div>
  @endif
  <div class="row wrap"><x-site::modal-button id="m-account-edit" :label="'Rename or remove '.$selAcct['name']" class="btn small" /></div>
</details>
<x-site::modal id="m-account-edit" :title="'Rename or remove '.$selAcct['name']">
  <x-site::form call="money.account.update" class="stack"><input type="hidden" name="id" value="{{ (int) $selAcct['id'] }}">
    <div class="row"><div class="field"><label for="un">Name</label><input id="un" name="name" value="{{ $selAcct['name'] }}" required maxlength="60"></div>
    <div class="field"><label for="uk">Type</label><select id="uk" name="kind">{{ select_options($kinds, $selAcct['kind'], true) }}</select></div></div>
    <button class="btn primary">Save</button></x-site::form>
  <hr><x-site::delete-button call="money.account.delete" :id="(int) $selAcct['id']" what="account" />
  <p class="muted small">Removing an account keeps your income, costs and debt payments; they just no longer count toward an account.</p>
</x-site::modal>
@endif

<x-site::modal id="m-account" title="Add an account">
  <x-site::form call="money.account.store" class="stack">
    <div class="field"><label for="an">Name</label><input id="an" name="name" required maxlength="60" list="acct-names" placeholder="e.g. BRAC Bank, bKash, Cash"></div>
    <datalist id="acct-names">@foreach (config('site.account_suggestions') as $s)<option value="{{ $s }}">@endforeach</datalist>
    <div class="row"><div class="field"><label for="ak">Type</label><select id="ak" name="kind">{{ select_options($kinds, 'bank', true) }}</select></div>
    <div class="field"><label for="aa">Has now (৳)</label><input type="number" id="aa" name="amount" step="0.01" inputmode="decimal" placeholder="0"></div></div>
    <input type="hidden" name="d" value="{{ today_ymd() }}"><button class="btn primary">Add account</button></x-site::form>
</x-site::modal>
@if (count($accts) >= 2)
<x-site::modal id="m-transfer" title="Move money between accounts">
  <x-site::form call="money.transfer.store" class="stack">
    <div class="row"><div class="field"><label for="tf">From</label><select id="tf" name="from_id" required>{{ \App\Services\Site\Accounts::options(null, 'Choose') }}</select></div>
    <div class="field"><label for="tt">To</label><select id="tt" name="to_id" required>{{ \App\Services\Site\Accounts::options(null, 'Choose') }}</select></div></div>
    <div class="row"><div class="field"><label for="ta">Amount (৳)</label><input type="number" id="ta" name="amount" min="0.01" step="0.01" required inputmode="decimal"></div>
    <div class="field"><label for="td">Date</label><input type="date" id="td" name="d" value="{{ today_ymd() }}" required></div></div>
    <div class="field"><label for="tn">Note (optional)</label><input id="tn" name="note" maxlength="200" placeholder="e.g. ATM withdrawal, cash-in"></div>
    <button class="btn primary">Move money</button></x-site::form>
  <p class="muted small">For example: cash taken out of BRAC Bank, or money sent from the bank to bKash. Fees: record them as a cost from that account.</p>
</x-site::modal>
@endif
