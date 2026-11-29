{{-- Goals: the 36-month plan (tasks per month), job and client applications, and what you're learning.
     Wide screens, left to right: numbers and quick actions | one section at a time. --}}
@extends('site.layouts.main-layout', ['title' => 'Goals', 'page' => 'goals'])
@section('content')
<section class="page-top">
  <div>
    <p class="eyebrow">Goals · {{ month_label($cm) }}</p>
    <h1>Goals</h1>
    <p class="muted small">Your 36-month plan month by month, the jobs and clients you apply to, and what you’re learning.</p>
  </div>
</section>

<div class="page-cols">
<aside class="page-side" aria-label="Your numbers and quick actions">
  <div class="tiles compact">
    <x-site::tile label="Tasks this month" :value="$td.' / '.$tn" :sub="e(month_label($cm))" :tone="$tn && $td === $tn ? 'good' : ''" />
    <x-site::tile label="Applications" :value="(string) $week" sub="this week · goal 25" :tone="$week >= 25 ? 'good' : ''" />
    @if ($lg)
      <x-site::tile :label="$lg['name']" :value="$lp['week'].' min'" :sub="'this week · goal '.$lp['weekTarget']" :tone="$lp['weekTarget'] && $lp['week'] >= $lp['weekTarget'] * .8 ? 'good' : ''" />
      <x-site::tile label="Next checkpoint" :value="$nextExam ? e($nextExam[0]) : '—'" :sub="$nextExam ? e($nextExam[1]) : ''" />
    @endif
  </div>
  <section class="card side-actions">
    <h2>Add</h2>
    <x-site::modal-button id="m-job" label="+ Application" class="btn small primary" />
    @if ($lg)<x-site::modal-button id="m-study" label="+ Log study" class="btn small" />@endif
    <x-site::modal-button id="m-lang-add" label="+ Learn something" class="btn small" />
  </section>
</aside>

<div class="page-main">
  <x-site::section-tabs :switch="true" :tabs="['plan' => 'Plan', 'jobs' => 'Jobs', 'learn' => 'Learn']" />

  <section class="part" id="plan"><h2 class="part-title">Plan</h2>@include('site.sections.plan', $plan)</section>
  <section class="part" id="jobs"><h2 class="part-title">Jobs and clients</h2>@include('site.sections.jobs', $jobs)</section>
  <section class="part" id="learn"><h2 class="part-title">Learn</h2>@include('site.sections.learn', $learn)</section>
</div>
</div>
@endsection
