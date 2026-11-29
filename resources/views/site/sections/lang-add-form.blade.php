{{-- Add something to learn (used in the Learn pop-ups): your own plan, or a ready-made language course. --}}
@php $f = $first ? 'a' : 'b'; @endphp
<x-site::form call="goals.language.store" class="stack learn-add">
  <div class="field"><label for="{{ $f }}nn">What do you want to learn?</label><input id="{{ $f }}nn" name="name" maxlength="60" placeholder="e.g. Python, IELTS, Arabic, guitar"></div>
  <fieldset class="seg">
    <legend>Start from</legend>
    @foreach (\App\Services\Site\Languages::STARTS as $k => $label)
      <label><input type="radio" name="template" value="{{ $k }}" data-start @checked($k === 'own')><span>{{ $label }}</span></label>
    @endforeach
  </fieldset>
  <div class="row own-only">
    <div class="field"><label for="{{ $f }}nm">How long (months)</label><input type="number" id="{{ $f }}nm" name="months" min="1" max="36" value="12" required></div>
    <div class="field"><label for="{{ $f }}nu">Count progress in</label><input id="{{ $f }}nu" name="unit" maxlength="30" value="lessons" list="learn-units"></div>
  </div>
  <datalist id="learn-units"><option value="lessons"><option value="chapters"><option value="words"><option value="hours"><option value="problems"><option value="projects"><option value="videos"><option value="pages"></datalist>
  <div class="row">
    <div class="field"><label for="{{ $f }}ns">Start month</label><input type="month" id="{{ $f }}ns" name="start" value="{{ date('Y-m') }}" required></div>
    <div class="field"><label for="{{ $f }}nd">Minutes a day</label><input type="number" id="{{ $f }}nd" name="daily_min" min="5" max="600" value="20" required></div>
  </div>
  <p class="muted small own-only">You get a simple 3-stage curve (Basics → Practice → Confident). Rename the stages, change their months, set targets and checkpoints any time under “Learning curve”.</p>
  <p class="muted small course-only" hidden>A 36-month language course with stages, word targets, exams and monthly tasks. You can change all of it afterwards. Leave the name empty for Chinese.</p>
  <button class="btn{{ $first ? ' primary' : '' }}">Add</button>
</x-site::form>
