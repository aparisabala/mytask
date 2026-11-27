{{-- Add a language (used in the Learn pop-ups). --}}
<x-site::form action="lang_add" class="stack">
  <div class="row"><div class="field"><label for="nt">Course</label><select id="nt" name="template"><option value="generic">Any language (A1 → B2 levels)</option><option value="chinese">Chinese (HSK)</option></select></div>
  <div class="field"><label for="nn">Language</label><input id="nn" name="name" maxlength="60" placeholder="e.g. Arabic, Japanese, German"></div></div>
  <div class="row"><div class="field"><label for="ns">Start month</label><input type="month" id="ns" name="start" value="{{ date('Y-m') }}" required></div>
  <div class="field"><label for="nd">Minutes a day</label><input type="number" id="nd" name="daily_min" min="5" max="600" value="20" required></div></div>
  <button class="btn{{ $first ? ' primary' : '' }}">Add language</button>
</x-site::form>
