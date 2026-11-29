{{-- Goals → Jobs: application tracker with a status funnel. --}}
@php $statuses = config('site.job_statuses'); @endphp
<p class="muted">Aim for 5 tailored applications every weekday (about 25 a week) until you have a steady contract. This week: <strong>{{ $week }}</strong> · this month: {{ $thisMonth }} · {{ $total ? round($reached / $total * 100).'% reached interview' : 'none yet' }}.</p>
<section class="card">
  <div class="card-head">
    <h3>Applications</h3>
    <span class="btns"><x-site::modal-button id="m-job" label="+ Application" class="btn small primary" /><a class="btn small" href="{{ route('site.export', 'jobs') }}">CSV</a></span>
  </div>
  <div class="filters">
    <a href="{{ route('site.goals') }}#jobs" @if ($status === '') aria-current="page" @endif>All <span class="num">{{ $total }}</span></a>
    @foreach ($statuses as $k => $lab)
      <a href="{{ route('site.goals', ['s' => $k]) }}" @if ($status === $k) aria-current="page" @endif>{{ $lab }} <span class="num">{{ (int) ($funnel[$k] ?? 0) }}</span></a>
    @endforeach
  </div>
  @if (! $jobs)<div class="empty"><p>No applications here yet.</p><x-site::modal-button id="m-job" label="+ Add an application" /></div>@else
  <div class="tablewrap"><table>
    <thead><tr><th>Date</th><th>Company</th><th>Role</th><th>Channel</th><th class="r">৳/mo</th><th>Status</th><th>Next step</th><th></th></tr></thead>
    <tbody>@foreach ($jobs as $j)
      <tr><td class="num">{{ $j['d'] }}</td><td>{{ $j['company'] }}</td><td>{{ $j['role'] }}</td><td>{{ $j['channel'] }}</td>
        <td class="r num">{{ $j['rate'] !== null ? money((float) $j['rate']) : '' }}</td>
        <td><x-site::form call="goals.job.status" class="inline"><input type="hidden" name="id" value="{{ (int) $j['id'] }}">
          <label class="sr-only" for="js{{ (int) $j['id'] }}">Status</label>
          <select id="js{{ (int) $j['id'] }}" name="status" data-autosubmit>{{ select_options($statuses, $j['status'], true) }}</select>
          <noscript><button class="btn small">Set</button></noscript></x-site::form></td>
        <td>{{ $j['next_step'] }}</td>
        <td><x-site::delete-button call="goals.job.delete" :id="(int) $j['id']" what="application" /></td></tr>
    @endforeach</tbody></table></div>
  @endif
</section>

<x-site::modal id="m-job" title="Add an application">
  <x-site::form call="goals.job.store" class="stack">
    <div class="row">
      <div class="field"><label for="jd">Date</label><input type="date" id="jd" name="d" value="{{ today_ymd() }}" required></div>
      <div class="field"><label for="jst">Status</label><select id="jst" name="status">{{ select_options($statuses, 'applied', true) }}</select></div>
    </div>
    <div class="field"><label for="jc">Company or client</label><input id="jc" name="company" required maxlength="120"></div>
    <div class="field"><label for="jr">Role</label><input id="jr" name="role" maxlength="120" placeholder="Full-stack developer (contract)"></div>
    <div class="row">
      <div class="field"><label for="jch">Channel</label><select id="jch" name="channel">{{ select_options(config('site.job_channels'), 'LinkedIn') }}</select></div>
      <div class="field"><label for="jrate">Pay (৳/month)</label><input type="number" id="jrate" name="rate" min="0" step="1"></div>
    </div>
    <div class="field"><label for="jn">Next step</label><input id="jn" name="next_step" maxlength="200" placeholder="Follow up on Thursday"></div>
    <button class="btn primary">Add application</button>
  </x-site::form>
</x-site::modal>
