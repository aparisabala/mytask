<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>{{ $title }} · {{ brand() }}</title>
@include('site.layouts.head')
@include('site.includes.header-resource')
</head>
<body>
@php
  $me = auth('web')->user();
  // Main sections: [label, icon path (24×24, stroked)]
  $nav = [
    'home' => ['Home', 'M3 11l9-7 9 7v9a1 1 0 0 1-1 1h-5v-6h-6v6H4a1 1 0 0 1-1-1z'],
    'money' => ['Money', 'M3 7h18v12H3zM3 11h18M7 15h3'],
    'debts' => ['Debts', 'M12 3v18M7 7.5C7 5.6 9.2 4.5 12 4.5s5 1.1 5 3-2.2 2.9-5 3.5-5 1.6-5 3.5 2.2 3 5 3 5-1.1 5-3'],
    'goals' => ['Goals', 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18zM12 16a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM12 12h.01'],
    'settings' => ['Settings', 'M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-2.9 1.2V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-2.9-1.2l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1A1.7 1.7 0 0 0 3 15H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.2-2.9l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1A1.7 1.7 0 0 0 9 4.6V4.5a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 2.9 1.2l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0 1.2 2.9h.1a2 2 0 1 1 0 4z'],
  ];
  // "+ Add" menu: [label, page, form to open there]
  $add = [
    ['Income or cost', 'money', 'm-entry'],
    ['Payment date', 'money', 'm-payment'],
    ['Debt', 'debts', 'm-debt'],
    ['Debt payment', 'debts', 'm-pay'],
    ['Money I lent', 'debts', 'm-lend'],
    ['Job application', 'goals', 'm-job'],
    ['Study time', 'goals', 'm-study'],
    ['Account', 'money', 'm-account'],
    ['Planned income', 'money', 'm-income'],
  ];
@endphp
<a class="skip" href="#content">Skip to content</a>
<header class="top">
  <div class="wrap">
    <x-site::brand :href="route('site.home')" />
    <nav class="main" aria-label="Main">
      @foreach (array_slice($nav, 0, 4, true) as $k => [$label])
        <a href="{{ route('site.'.$k) }}"@if ($k === $page) aria-current="page"@endif>{{ $label }}</a>
      @endforeach
    </nav>
    <div class="account">
      <details class="menu add-menu">
        <summary class="btn small primary" aria-label="Add something">+ Add</summary>
        <div class="menu-list" role="menu">
          <p class="menu-label">Add…</p>
          @foreach ($add as [$label, $on, $form])
            <a class="menu-item" role="menuitem" href="{{ route('site.'.$on) }}#{{ $form }}">{{ $label }}</a>
          @endforeach
        </div>
      </details>
      <a href="{{ route('site.settings') }}" class="settings-link"@if ($page === 'settings') aria-current="page"@endif title="Settings, email reminders, downloads">Settings</a>
      <form method="post" action="{{ route('site.logout') }}" class="signout">@csrf<button class="btn small" title="Signed in as {{ $me->email }}">Log out<span class="sr-only"> {{ $me->name }}</span></button></form>
    </div>
  </div>
</header>
<nav class="tabbar" aria-label="Main">
  @foreach ($nav as $k => [$label, $icon])
    <a href="{{ route('site.'.$k) }}"@if ($k === $page) aria-current="page"@endif><svg viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $icon }}"/></svg><span>{{ $label }}</span></a>
  @endforeach
</nav>
@if ($f = session('flash'))
  <div class="toast {{ $f[1] }}" role="{{ $f[1] === 'err' ? 'alert' : 'status' }}"><span>{{ $f[0] }}</span><button type="button" class="x" data-dismiss aria-label="Dismiss">×</button></div>
@endif
<main class="wrap" id="content">
  @yield('content')
</main>
<footer class="wrap">Projections are a model, not a promise. Your plan is private to your account.</footer>
@include('site.includes.footer-resource')
</body>
</html>
