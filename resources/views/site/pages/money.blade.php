{{-- Money: what you have (balances), this month in and out, payments coming up, and the income you plan.
     Wide screens, left to right: numbers and quick actions | one section at a time. --}}
@extends('site.layouts.main-layout', ['title' => 'Money', 'page' => 'money'])
@section('content')
<section class="page-top">
  <div>
    <p class="eyebrow">Money · {{ month_label($cm) }}</p>
    <h1>Money</h1>
    <p class="muted small">What you have, what came in and went out, what you must pay soon, and what you expect to earn.</p>
  </div>
</section>

<div class="page-cols">
<aside class="page-side" aria-label="Your numbers and quick actions">
  <div class="tiles compact">
    <x-site::tile label="You have" :value="$hasAccounts ? money($have) : '—'" :sub="$hasAccounts ? 'all accounts' : 'add your accounts'" :tone="$hasAccounts ? ($have < 0 ? 'bad' : 'good') : ''" />
    <x-site::tile label="Came in" :value="money($act['income'])" :sub="e(month_label($cm)).($planned > 0 ? ' · plan '.money($planned) : '')" />
    <x-site::tile label="Went out" :value="money($act['expense'] + $act['paid'])" sub="costs + debt payments" />
    <x-site::tile label="Next payment" :value="$next ? e(date('j M', strtotime($next['due']))) : '—'" :tone="$late ? 'bad' : ''">
      <x-slot:sub>@if ($late)<span class="neg">{{ $late }} late</span>@elseif ($next){{ $next['payment']['title'] }}@else none in 30 days @endif</x-slot:sub>
    </x-site::tile>
  </div>
  <section class="card side-actions">
    <h2>Add</h2>
    <x-site::modal-button id="m-entry" label="+ Income or cost" class="btn small primary" />
    <x-site::modal-button id="m-payment" label="+ Payment date" class="btn small" />
    <x-site::modal-button id="m-account" label="+ Account" class="btn small" />
    @if ($accountCount >= 2)<x-site::modal-button id="m-transfer" label="Move money between accounts" class="btn small" />@endif
    <x-site::modal-button id="m-income" label="+ Planned income" class="btn small" />
  </section>
</aside>

<div class="page-main">
  <x-site::section-tabs :switch="true" :tabs="['balances' => 'Balances', 'month' => 'This month', 'upcoming' => 'Payments due', 'plan' => 'Income plan']" />

  <section class="part" id="balances"><h2 class="part-title">Balances</h2>@include('site.sections.balances', $balances)</section>
  <section class="part" id="month"><h2 class="part-title">This month</h2>@include('site.sections.costs', $costs)</section>
  <section class="part" id="upcoming"><h2 class="part-title">Payments due</h2>@include('site.sections.payments', $payments)</section>
  <section class="part" id="plan"><h2 class="part-title">Income plan</h2>@include('site.sections.income', $income)</section>
</div>
</div>

<x-site::modal id="m-entry" title="Add income or cost"><x-site::entry-form /></x-site::modal>
@endsection
