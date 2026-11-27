{{-- Add income or a cost. --}}
<x-site::form action="entry_add" class="stack">
  <div class="row">
    <div class="field"><label for="e_d">Date</label><input type="date" id="e_d" name="d" value="{{ today_ymd() }}" required></div>
    <div class="field"><label for="e_amt">Amount (৳)</label><input type="number" id="e_amt" name="amount" min="0.01" step="0.01" required inputmode="decimal"></div>
  </div>
  <div class="field"><label for="e_cat">Type</label><select id="e_cat" name="cat" required>
    <optgroup label="Income">@foreach (config('site.income_categories') as $c)<option value="income|{{ $c }}">{{ $c }}</option>@endforeach</optgroup><optgroup label="Expense">@foreach (config('site.expense_categories') as $c)<option value="expense|{{ $c }}">{{ $c }}</option>@endforeach</optgroup></select></div>
  @if (\App\Services\Site\Accounts::activeCount())
    <div class="field"><label for="e_acc">Account (into / out of)</label><select id="e_acc" name="account_id">{{ \App\Services\Site\Accounts::options(null, '— not tracked') }}</select></div>
  @endif
  <div class="field"><label for="e_note">Note (optional)</label><input id="e_note" name="note" maxlength="200" placeholder="e.g. Client invoice #4"></div>
  <button class="btn primary">Add entry</button>
</x-site::form>
