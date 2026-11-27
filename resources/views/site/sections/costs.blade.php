{{-- Money → This month: income and costs for one month, by source and type, and the list of entries. --}}
<section class="card">
  <div class="card-head">
    <form method="get" action="{{ route('site.money') }}" class="inline">
      <label for="mm" class="sr-only">Month</label>
      <select id="mm" name="m" data-autosubmit>
        @for ($i = 1; $i <= 36; $i++)<option value="{{ $i }}" @selected($i === $m)>Month {{ $i }} · {{ month_label($i) }}</option>@endfor
      </select>
      <noscript><button class="btn small">Show</button></noscript>
    </form>
    <x-site::modal-button id="m-entry" label="+ Income or cost" class="btn small primary" />
  </div>
  <div class="tiles three">
    <x-site::tile label="Came in" :value="money($act['income'])" />
    <x-site::tile label="Living costs" :value="money($act['expense'])" />
    <x-site::tile label="Debt payments" :value="money($act['paid'])" />
  </div>
  <div class="split">
    <div><h3>Income by source</h3><x-site::breakdown :rows="$inc" :total="$act['income']" /></div>
    <div><h3>Costs by type</h3><x-site::breakdown :rows="$exp" :total="$act['expense']" /></div>
  </div>
  <h3>Entries in {{ month_label($m) }}{{ $m === 1 ? ' and earlier' : '' }}</h3>
  <x-site::entries-table :rows="$rows" />
  <p class="muted small">Debt payments are recorded under Debts, so interest and principal stay separate. <a href="{{ route('site.export', 'entries') }}">Download all entries as CSV</a></p>
</section>
