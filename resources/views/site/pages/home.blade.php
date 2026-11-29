{{-- Home, made to fit the screen. Wide screens, left to right: numbers and get started | the month and phase, what needs doing, this month’s tasks,
     then one tab at a time: recent money, how it's going, over time. --}}
@extends('site.layouts.main-layout', ['title' => 'Home', 'page' => 'home'])
@section('content')
@php
  $attention = $overview['attention'];
  $nextStep = $setup ? collect($setup['steps'])->search(fn ($s) => ! $s[3]) : null; // the first step not done yet
  $tasks = $dashboard['tasks'];
@endphp
<div class="home">
<h1 class="sr-only">Home</h1>

<div class="page-cols">
<aside class="page-side" aria-label="Your numbers and getting started">
<div class="tiles compact">
  <x-site::tile label="You have" :value="$hasAccounts ? money($have) : '—'" :tone="$hasAccounts ? ($have < 0 ? 'bad' : 'good') : ''">
    <x-slot:sub>@if ($hasAccounts)all accounts @else<a href="{{ route('site.money') }}#m-account">add accounts</a>@endif <button type="button" class="tile-add" data-open="m-entry" title="Add income or a cost">+ Income / cost</button></x-slot:sub>
  </x-site::tile>
  <x-site::tile label="You owe" :value="money($owed)" :tone="$owed > 0 ? 'debt' : ''"><x-slot:sub><a href="{{ route('site.debts') }}">see debts</a></x-slot:sub></x-site::tile>
  <x-site::tile label="Income this month" :value="money($act['income'])" :tone="$target > 0 && $act['income'] >= $target * .95 ? 'good' : ''">
    <x-slot:sub>@if ($target > 0)plan {{ money($target) }}@else<a href="{{ route('site.money') }}#m-income">no plan yet</a>@endif</x-slot:sub>
  </x-site::tile>
  <x-site::tile label="Left over" :value="money($act['net'], true)" sub="after costs and debts" :tone="$act['net'] < 0 ? 'bad' : ''" />
  <x-site::tile label="Next payment" :value="$next ? e(date('j M', strtotime($next['due']))) : '—'" :tone="$late ? 'bad' : ''">
    <x-slot:sub>@if ($late)<span class="neg">{{ $late }} late</span>@elseif ($next){{ $next['payment']['title'] }}@else<a href="{{ route('site.money') }}#m-payment">add dates</a>@endif</x-slot:sub>
  </x-site::tile>
</div>

@if ($setup)
<details class="card setup" open>
  <summary class="card-head">
    <h2>Get started <span class="muted small">· a few minutes makes every number yours</span></h2>
    <span class="setup-count"><span class="num">{{ $setup['done'] }}/{{ $setup['total'] }}</span> done</span>
  </summary>
  <ol class="steps">
    @foreach ($setup['steps'] as [$key, $title, $why, $isDone, $btn, $link])
      <li class="{{ $isDone ? 'done' : '' }}" title="{{ $why }}">
        <span class="tick" aria-hidden="true">{{ $isDone ? '✓' : $loop->iteration }}</span>
        <span class="step-t">{{ $title }}@if ($isDone)<span class="sr-only"> (done)</span>@endif</span>
        @unless ($isDone)
          <span class="btns">
            <a class="btn small{{ $loop->index === $nextStep ? ' primary' : '' }}" href="{{ $link }}">{{ $btn }}</a>
            @if ($key === 'debts')<x-site::form call="home.setup.update" class="inline"><input type="hidden" name="step" value="no_debts"><button class="btn small link">None</button></x-site::form>@endif
          </span>
        @endunless
      </li>
    @endforeach
  </ol>
  <x-site::form call="home.setup.update" class="inline end"><button class="btn small link">Hide this checklist</button></x-site::form>
</details>
@endif
</aside>

<div class="page-main">

<div class="month-line">
  <p class="eyebrow">Month {{ $cm }} of 36 · {{ month_label($cm) }} · {{ fx($phase['name']) }}</p>
</div>

<div class="grid2 home-now">
  <section class="card" aria-labelledby="att-t">
    <div class="card-head"><h2 id="att-t">Needs attention</h2>@if ($attention)<span class="pill {{ $attention[0][1] }}">{{ count($attention) }}</span>@endif</div>
    @if ($attention)
      <ul class="todo scroll">
        @foreach ($attention as $r)
          <li class="{{ $r[1] }}"><span>{{ $r[4] }}</span><a href="{{ $r[5] }}">{{ $r[6] }} →</a></li>
        @endforeach
      </ul>
    @else
      <p class="muted">Nothing right now. You’re on track.</p>
    @endif
  </section>
  <section class="card">
    <div class="card-head"><h2>This month’s tasks</h2><span class="num muted small">{{ $dashboard['doneN'] }}/{{ count($tasks) }}</span></div>
    @if ($tasks)
      <x-site::progress :done="$dashboard['doneN']" :total="count($tasks)" />
      <ul class="tasks scroll">@foreach ($tasks as $t)<x-site::task-row :t="$t" />@endforeach</ul>
      <a class="small" href="{{ route('site.goals', ['m' => $cm]) }}#plan">All of month {{ $cm }} in Goals →</a>
    @else
      <div class="empty"><p>No tasks for this month yet. Write down the few things that move your plan forward.</p><a class="btn small primary" href="{{ route('site.goals', ['m' => $cm]) }}#plan">+ Add tasks</a></div>
    @endif
  </section>
</div>

<x-site::section-tabs :switch="true" :tabs="['recent' => 'Recent money', 'status' => 'How it’s going', 'progress' => 'Over time']" />

<section class="part" id="recent">
  <h2 class="part-title">Recent money</h2>
  <section class="card">
    <div class="card-head"><h2>Recent income and costs</h2><a class="small" href="{{ route('site.money') }}#month">All of this month in Money →</a></div>
    <x-site::entries-table :rows="$dashboard['recent']" :with-delete="false" />
    <div class="milestone small"><b>This month’s milestone:</b> {{ fx($month['milestone']) }}</div>
  </section>
</section>
<section class="part" id="status"><h2 class="part-title">How it’s going</h2>@include('site.sections.overview', $overview)</section>
<section class="part" id="progress"><h2 class="part-title">Over time</h2>@include('site.sections.report', $report)</section>
</div>{{-- .page-main --}}
</div>{{-- .page-cols --}}
</div>

<x-site::modal id="m-entry" title="Add income or cost"><x-site::entry-form /></x-site::modal>
@endsection
