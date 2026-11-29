{{-- Debts: the money you owe (list, payments, history, month grid), money lent out, and when you'll be debt-free.
     Wide screens, left to right: numbers and quick actions | one section at a time. --}}
@extends('site.layouts.main-layout', ['title' => 'Debts', 'page' => 'debts'])
@section('content')
<section class="page-top">
  <div>
    <p class="eyebrow">Debts</p>
    <h1>Debts</h1>
    <p class="muted small">Everything you owe, money others owe you, and when you’ll be debt-free.</p>
  </div>
</section>

<div class="page-cols">
<aside class="page-side" aria-label="Your numbers and quick actions">
  <div class="tiles compact">
    <x-site::tile label="You owe" :value="money($total)" :sub="count($open).' open debt'.(count($open) === 1 ? '' : 's')" :tone="$total > 0 ? 'debt' : ''" />
    <x-site::tile label="Since you started" :value="$startTotal > 0 ? money($total - $startTotal, true) : '—'" :sub="$startTotal <= 0 ? 'add your debts' : ($total <= $startTotal ? 'paid down' : 'more than at start')" :tone="$startTotal > 0 && $total < $startTotal ? 'good' : ''" />
    <x-site::tile label="Interest per month" :value="money($intMonth)" :sub="$total > 0 ? 'average '.number_format($intMonth / $total * 100, 2).'%' : 'at current rates'" />
    <x-site::tile label="Debt-free" :value="$p['debt'] <= 0 ? 'No debt' : ($sum['free'] ? e(month_label($sum['free'])) : 'Not in 36 mo')" :sub="$p['debt'] > 0 ? 'if things go as planned' : ''" :tone="$p['debt'] > 0 ? ($sum['free'] ? 'good' : 'bad') : ''" />
  </div>
  <section class="card side-actions">
    <h2>Add</h2>
    @if ($open)<x-site::modal-button id="m-pay" label="Record payments" class="btn small primary" />@endif
    <x-site::modal-button id="m-debt" label="+ Debt" class="btn small{{ $open ? '' : ' primary' }}" />
    <x-site::modal-button id="m-lend" label="+ Money I lent" class="btn small" />
    <x-site::modal-button id="m-sim" label="Change debt-free assumptions" class="btn small" />
  </section>
</aside>

<div class="page-main">
  <x-site::section-tabs :switch="true" :tabs="['debts' => 'Debts', 'history' => 'History', 'grid' => 'By month', 'lent' => 'Lent out', 'debtfree' => 'Debt-free?']" />

  @include('site.sections.sheet', $sheet)

  <section class="part" id="lent"><h2 class="part-title">Money you lent</h2>@include('site.sections.lent', $lent)</section>

  <section class="part" id="debtfree"><h2 class="part-title">When will I be debt-free?</h2>@include('site.sections.simulator', $sim)</section>
</div>
</div>
@endsection
