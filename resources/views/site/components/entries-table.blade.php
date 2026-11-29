@props(['rows', 'withDelete' => true])
@if (! $rows)
  <div class="empty"><p>No income or costs recorded yet.</p><x-site::modal-button id="m-entry" label="+ Add income or a cost" /></div>
@else
  <div class="tablewrap"><table><thead><tr><th>Date</th><th>Type</th><th>Note</th><th class="r">Amount</th>@if ($withDelete)<th></th>@endif</tr></thead><tbody>
  @foreach ($rows as $r)
    <tr><td class="num">{{ $r['d'] }}</td><td><span class="pill {{ $r['kind'] === 'income' ? 'in' : 'out' }}">{{ $r['category'] }}</span></td><td>{{ $r['note'] }}@if (! empty($r['account'])) <span class="muted small">· {{ $r['account'] }}</span>@endif</td><td class="r num">{{ $r['kind'] === 'income' ? '' : '−' }}{{ money((float) $r['amount']) }}</td>@if ($withDelete)<td><x-site::delete-button call="money.entry.delete" :id="(int) $r['id']" what="entry" /></td>@endif</tr>
  @endforeach
  </tbody></table></div>
@endif
