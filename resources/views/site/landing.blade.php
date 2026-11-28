{{-- The public front page: what this is, and Log in / Sign up. --}}
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ brand() }} · {{ rtrim(brand('tagline'), '.') }}</title>
<meta name="description" content="A 36-month plan to get out of high-interest debt and build a steady income. Track money, debts and goals in one place.">
<meta property="og:type" content="website">
<meta property="og:site_name" content="{{ brand() }}">
<meta property="og:title" content="{{ brand() }} · {{ rtrim(brand('tagline'), '.') }}">
<meta property="og:description" content="A 36-month plan to get out of high-interest debt and build a steady income.">
<meta property="og:url" content="{{ url('/') }}">
<meta property="og:image" content="{{ asset('images/brand/anchor-plan-mark-512.png') }}">
@include('site.layouts.head')
</head>
<body class="landing">
<header class="top">
  <div class="wrap">
    <x-site::brand :href="url('/')" />
    <div class="land-actions">
      <a class="btn small" href="{{ route('site.login') }}">Log in</a>
      <a class="btn small primary" href="{{ route('site.register') }}">Sign up</a>
    </div>
  </div>
</header>

<main class="wrap">
  <section class="hero">
    <p class="eyebrow">{{ brand() }} · {{ rtrim(brand('tagline'), '.') }}</p>
    <h1>Get out of debt.<br>Build income you can count on.</h1>
    <p class="lede muted">{{ brand() }} turns a hard money situation into one plan: what you have, what you owe, what comes in, and the next task that moves it forward. Month by month, for three years.</p>
    <div class="hero-cta">
      <a class="btn primary" href="{{ route('site.register') }}">Create your free account</a>
      <a class="btn" href="{{ route('site.login') }}">I already have one</a>
    </div>
  </section>

  <section class="land-points" aria-label="What you get">
    <div class="card">
      <span class="eyebrow">Money</span>
      <h2>See where it goes</h2>
      <p class="muted">Balances in every bank and wallet, income and costs each month, and reminders before a payment is due.</p>
    </div>
    <div class="card">
      <span class="eyebrow">Debts</span>
      <h2>Know your debt-free date</h2>
      <p class="muted">Every loan with its interest, a month-by-month sheet, and a simulator that shows when you’ll be clear.</p>
    </div>
    <div class="card">
      <span class="eyebrow">Goals</span>
      <h2>Do the next right thing</h2>
      <p class="muted">A task list for each of the 36 months, job applications you’re tracking, and anything you’re learning.</p>
    </div>
  </section>
</main>

<footer class="wrap">Your plan is private to your account. Projections are a model, not a promise.</footer>
</body>
</html>
