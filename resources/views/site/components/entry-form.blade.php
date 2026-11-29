{{-- Add income or a cost. The type list has the built-in types, your own, and "+ New … type" to add one here. --}}
@php use App\Services\Site\Categories; @endphp
<x-site::form call="money.entry.store" class="stack">
  <div class="row">
    <div class="field"><label for="e_d">Date</label><input type="date" id="e_d" name="d" value="{{ today_ymd() }}" required></div>
    <div class="field"><label for="e_amt">Amount (৳)</label><input type="number" id="e_amt" name="amount" min="0.01" step="0.01" required inputmode="decimal"></div>
  </div>
  <div class="field"><label for="e_cat">Type</label><select id="e_cat" name="cat" required data-newcat="e_new">
    <optgroup label="Income">@foreach (Categories::all('income') as $c)<option value="income|{{ $c }}">{{ $c }}</option>@endforeach<option value="income|__new">+ New income type…</option></optgroup>
    <optgroup label="Cost">@foreach (Categories::all('expense') as $c)<option value="expense|{{ $c }}">{{ $c }}</option>@endforeach<option value="expense|__new">+ New cost type…</option></optgroup>
  </select></div>
  <div class="field newcat" id="e_new"><label for="e_newn">Name of the new type</label><input id="e_newn" name="new_cat" maxlength="60" placeholder="e.g. Rent received, School fees"><span class="muted small">It’s saved, so you can pick it next time too.</span></div>
  @if (\App\Services\Site\Accounts::activeCount())
    <div class="field"><label for="e_acc">Account (into / out of)</label><select id="e_acc" name="account_id">{{ \App\Services\Site\Accounts::options(null, '— not tracked') }}</select></div>
  @endif
  <div class="field"><label for="e_note">Note (optional)</label><input id="e_note" name="note" maxlength="200" placeholder="e.g. Client invoice #4"></div>
  <button class="btn primary">Add entry</button>
</x-site::form>
