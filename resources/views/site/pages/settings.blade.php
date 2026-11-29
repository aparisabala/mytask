{{-- Settings: plan start and money rules, email reminders, your account, downloads of your data.
     Wide screens, left to right: a summary and downloads | one section at a time. --}}
@extends('site.layouts.main-layout', ['title' => 'Settings', 'page' => 'settings'])
@section('content')
@php $min = config('site.password_min'); $me = auth('web')->user(); @endphp
<section class="page-top">
  <div>
    <p class="eyebrow">Settings</p>
    <h1>Settings and backup</h1>
    <p class="muted small">Signed in as {{ $me->name }} · {{ $me->email }}</p>
  </div>
</section>

<div class="page-cols">
<aside class="page-side" aria-label="Summary and downloads">
  <div class="tiles compact">
    <x-site::tile label="Plan starts" :value="e(month_label(1))" :sub="'month '.current_month().' of 36 now'" />
    <x-site::tile label="Email reminders" :value="$mailReady ? 'On' : 'Off'" :sub="$mailReady ? e($sc['to']) : ($siteMail ? 'turned off' : 'not set up on this site')" :tone="$mailErr !== '' ? 'bad' : ($mailReady ? 'good' : '')" />
    <x-site::tile label="Exchange rate" :value="'৳'.rtrim(rtrim(number_format(usd_rate(), 2), '0'), '.')" sub="per US dollar" />
  </div>
  <section class="card side-actions">
    <h2>Download</h2>
    <a class="btn small primary" href="{{ route('site.backup') }}">My data (.sql)</a>
    <a class="btn small" href="{{ route('site.export', 'entries') }}">Money CSV</a>
    <a class="btn small" href="{{ route('site.export', 'loans') }}">Loan payments CSV</a>
  </section>
</aside>

<div class="page-main">
<x-site::section-tabs :switch="true" :tabs="['plan' => 'Plan', 'email' => 'Email reminders', 'types' => 'Income & cost types', 'account' => 'Account', 'data' => 'Your data']" />

<section class="part" id="plan"><h2 class="part-title">Plan</h2>
  <section class="card">
    <h2>Plan</h2>
    <form id="frmSettingPlanUpdate" class="stack" autocomplete="off">
      <div class="field"><label for="st">Plan starts <span id="start_error"></span></label><input type="month" id="st" name="start" value="{{ setting('start') }}" required></div>
      <p class="muted small">Month 1 of your 36. Pick the month you start working the plan; everything else is fine to leave as it is.</p>
      <div class="row">
        <div class="field"><label for="bs">Buffer share of surplus (%) <span id="buffer_share_error"></span></label><input type="number" id="bs" name="buffer_share" min="0" max="100" step="1" value="{{ round((float) setting('buffer_share') * 100) }}" required></div>
        <div class="field"><label for="as">Peace allowance (%) <span id="allowance_share_error"></span></label><input type="number" id="as" name="allowance_share" min="0" max="100" step="1" value="{{ round((float) setting('allowance_share') * 100) }}" required></div>
      </div>
      <div class="field"><label for="at">Peace allowance starts above (৳/month income) <span id="allowance_threshold_error"></span></label><input type="number" id="at" name="allowance_threshold" min="0" step="500" value="{{ setting('allowance_threshold') }}" required></div>
      <div class="field"><label for="ur">Exchange rate (৳ per 1 US dollar) <span id="usd_rate_error"></span></label><input type="number" id="ur" name="usd_rate" min="1" max="1000" step="0.01" value="{{ usd_rate() }}" required></div>
      <p class="muted small">The built-in plan was written in dollars. Its monthly income targets and the amounts in tasks and milestones are shown in taka at this rate, so changing it updates them everywhere. Your own entries are always in taka.</p>
      <button class="btn primary" type="submit">Save settings</button>
    </form>
  </section>
</section>

<section class="part" id="email"><h2 class="part-title">Email reminders</h2>
  <section class="card">
    <h2>Email reminders</h2>
    @if (! $siteMail)
      <p class="flash err">Email isn’t set up on this site yet, so no reminders can be sent. The site admin sets the mail server in the <span class="num">.env</span> file (MAIL_MAILER, MAIL_HOST, MAIL_PORT, MAIL_USERNAME, MAIL_PASSWORD, MAIL_FROM_ADDRESS).</p>
    @else
      <p class="muted small">One email a few days before each payment you add under Money → Payments due. Emails come from <span class="num">{{ $sc['from'] }}</span>.</p>
      @if ($mailErr !== '')<p class="flash err">Last send failed: {{ $mailErr }}</p>@endif
      <form id="frmSettingEmailUpdate" class="stack" autocomplete="off">
        <label class="check"><input type="checkbox" name="reminders_on" value="1" @checked($sc['on'])> Email me before payments are due</label>
        <div class="field"><label for="mt">Send reminders to <span id="remind_to_error"></span></label><input type="email" id="mt" name="remind_to" maxlength="190" value="{{ setting('remind_to', '') }}" placeholder="{{ $me->email }}"></div>
        <p class="muted small">Leave it empty to use your account’s email ({{ $me->email }}).</p>
        <button class="btn primary" type="submit">Save</button>
      </form>
      @if ($mailReady)
      <div class="row wrap">
        <form id="frmSettingEmailTest" class="inline"><button class="btn small" type="submit">Send test email</button></form>
        <form id="frmSettingEmailSend" class="inline"><button class="btn small" type="submit">Send due reminders now</button></form>
      </div>
      @endif
      <p class="muted small">Due reminders are checked once a day when you open the app, and daily by the server when it runs <span class="num">php artisan reminders:send</span>.</p>
    @endif
  </section>
</section>

<section class="part" id="account"><h2 class="part-title">Account</h2>
  <section class="card">
    <h2>Your account</h2>
    <p class="muted small">Signed in as {{ $me->name }} · {{ $me->email }}</p>
    <form id="frmUserPasswordUpdate" class="stack" autocomplete="off">
      <div class="field"><label for="pc">Current password <span id="current_error"></span></label><input type="password" id="pc" name="current" required autocomplete="current-password"></div>
      <div class="row">
        <div class="field"><label for="pn">New password <span id="new_error"></span></label><input type="password" id="pn" name="new" required minlength="{{ $min }}" autocomplete="new-password"></div>
        <div class="field"><label for="pn2">New password again <span id="new2_error"></span></label><input type="password" id="pn2" name="new2" required minlength="{{ $min }}" autocomplete="new-password"></div>
      </div>
      <button class="btn" type="submit">Change password</button>
    </form>
    <p class="muted small">Your plan is private: other accounts can’t see or change it.</p>
  </section>
</section>

<section class="part" id="types"><h2 class="part-title">Income &amp; cost types</h2>
  @php use App\Services\Site\Categories; @endphp
  <div class="grid2">
    @foreach (Categories::KINDS as $kind => $label)
      <section class="card">
        <h2>{{ $label }} types</h2>
        <ul class="type-list">
          @foreach (Categories::builtIn($kind) as $c)<li><span>{{ $c }}</span><span class="muted small">built in</span></li>@endforeach
          @foreach (Categories::custom($kind) as $c)
            <li><span><strong>{{ $c }}</strong></span>
              <details class="del"><summary aria-label="Remove {{ $c }}">Remove</summary><form id="frmSettingCategoryDelete{{ $kind }}{{ $loop->index }}" class="frm-category-delete"><input type="hidden" name="kind" value="{{ $kind }}"><input type="hidden" name="name" value="{{ $c }}"><button class="btn danger small" type="submit">Remove “{{ $c }}”</button></form></details>
            </li>
          @endforeach
        </ul>
        <form id="frmSettingCategoryStore{{ $kind }}" class="inline frm-category-store" autocomplete="off">
          <input type="hidden" name="kind" value="{{ $kind }}">
          <label class="sr-only" for="nt{{ $kind }}">New {{ strtolower($label) }} type</label>
          <input id="nt{{ $kind }}" name="name" maxlength="60" required placeholder="{{ $kind === 'income' ? 'e.g. Rent received' : 'e.g. School fees' }}">
          <button class="btn small" type="submit">+ Add type</button>
        </form>
      </section>
    @endforeach
  </div>
  <p class="muted small">You can also add a new type straight from “Add income or cost”. Removing a type you added keeps the entries that already use it.</p>
</section>

<section class="part" id="data"><h2 class="part-title">Your data</h2>
  <section class="card">
    <h2>Your data</h2>
    <p class="muted">Download a copy of everything you entered now and then, and keep it in Google Drive or on a USB stick.</p>
    <div class="row wrap"><a class="btn primary" href="{{ route('site.backup') }}">Download my data (.sql)</a></div>
    <h3>Spreadsheets</h3>
    <div class="row wrap">
      <a class="btn small" href="{{ route('site.export', 'entries') }}">Money CSV</a>
      <a class="btn small" href="{{ route('site.export', 'loans') }}">Loan payments CSV</a>
      <a class="btn small" href="{{ route('site.export', 'jobs') }}">Applications CSV</a>
      <a class="btn small" href="{{ route('site.export', 'tasks') }}">Tasks CSV</a>
    </div>
    <h3>Reset</h3>
    <details class="del"><summary>Clear all plan tasks…</summary>
      <p class="muted small">Removes every month’s tasks and their ticks, so you can write your task list from scratch. Money, debts, jobs, learning and reviews are kept.</p>
      <form id="frmTaskDataUpdate"><button class="btn danger" type="submit">Clear all tasks</button></form>
    </details>
  </section>
</section>
</div>{{-- .page-main --}}
</div>{{-- .page-cols --}}
@endsection
