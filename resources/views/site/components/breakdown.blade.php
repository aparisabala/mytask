@props(['rows', 'total'])
@if (! $rows)
  <p class="empty">Nothing recorded.</p>
@else
  <ul class="breakdown">@foreach ($rows as $r)<li><span>{{ $r['category'] }}</span><span class="num">{{ money((float) $r['total']) }}</span><div class="bar"><i style="width:{{ round($total > 0 ? $r['total'] / $total * 100 : 0) }}%"></i></div></li>@endforeach</ul>
@endif
