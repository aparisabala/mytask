{{-- Log in ($mode = 'login') or sign up ($mode = 'register'). --}}
@php $register = $mode === 'register'; $min = config('site.password_min'); @endphp
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>{{ $register ? 'Sign up' : 'Log in' }} · {{ brand() }}</title>
@include('site.layouts.head')
@include('site.includes.header-resource')
</head>
<body class="auth">
<main>
  <section class="card auth-card">
    <x-site::brand :href="url('/')" />
    <h1>{{ $register ? 'Create your account' : 'Log in' }}</h1>
    @if ($register)<p class="muted small">Your own 36-month plan, private to you. Free.</p>@endif
    @if ($error)<p class="flash err" role="alert">{{ $error }}</p>@endif
    <form method="post" action="{{ route($register ? 'site.register.store' : 'site.login.store') }}" class="stack">
      @csrf
      @if ($register)
        <div class="field"><label for="an">Name</label><input id="an" name="name" required maxlength="80" autocomplete="name" value="{{ $name }}" autofocus></div>
      @endif
      <div class="field"><label for="ae">Email</label><input type="email" id="ae" name="email" required maxlength="190" autocomplete="{{ $register ? 'email' : 'username' }}" value="{{ $email }}"@unless ($register) autofocus @endunless></div>
      <div class="field"><label for="ap">Password</label><input type="password" id="ap" name="password" required minlength="{{ $register ? $min : 1 }}" autocomplete="{{ $register ? 'new-password' : 'current-password' }}"></div>
      @if ($register)
        <div class="field"><label for="ap2">Password again</label><input type="password" id="ap2" name="password2" required minlength="{{ $min }}" autocomplete="new-password"></div>
        <p class="muted small">At least {{ $min }} characters.</p>
      @endif
      <button class="btn primary">{{ $register ? 'Sign up' : 'Log in' }}</button>
    </form>
    <p class="muted small switch">
      @if ($register)
        Already have an account? <a href="{{ route('site.login') }}">Log in</a>
      @else
        New here? <a href="{{ route('site.register') }}">Create an account</a>
      @endif
    </p>
  </section>
</main>
@include('site.includes.footer-resource')
</body>
</html>
