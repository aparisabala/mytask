{{-- One due date in the payments table. Uses $o (a due date from Payments::schedule), $paid, $when, $mailOn, $remindDefault. --}}
@php
  $p = $o['payment'];
  $tone = $paid ? '' : ($o['days'] < 0 ? 'bad' : ($o['days'] <= 3 ? 'bad' : ($o['days'] <= $remindDefault ? 'warn' : '')));
  $reminder = $paid ? '' : ($o['reminded'] ? 'Reminder sent'
      : ($o['days'] > (int) $p['remind_days'] ? 'Email on '.date('j M', strtotime($o['due'].' -'.(int) $p['remind_days'].' days'))
      : ($o['days'] < 0 ? '' : ($mailOn ? 'Sending today' : 'Email off'))));
@endphp
<tr><td class="num">{{ date('D j M Y', strtotime($o['due'])) }}</td>
  <td>{{ $p['title'] }}@if ($p['lender']) <span class="muted small">· debt: {{ $p['lender'] }}</span>@endif @if ($p['note'] !== '')<br><span class="muted small">{{ $p['note'] }}</span>@endif</td>
  <td class="r num">{{ $p['amount'] !== null ? money((float) $p['amount']) : '—' }}</td>
  <td>@if ($paid)<span class="pill ok">Paid</span>@else<span class="pill {{ $tone }}">{{ $when($o['days']) }}</span>@endif</td>
  <td class="small muted">{{ $reminder }}</td>
  <td class="r"><x-site::form call="money.payment.paid" class="inline"><input type="hidden" name="id" value="{{ (int) $p['id'] }}"><input type="hidden" name="due" value="{{ $o['due'] }}">@if ($paid)<input type="hidden" name="undo" value="1"><button class="btn small">Undo</button>@else<button class="btn small primary">Mark paid</button>@endif</x-site::form></td></tr>
