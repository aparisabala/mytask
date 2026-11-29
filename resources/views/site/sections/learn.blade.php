{{-- Goals → Learn: anything you learn, each with its own timeline and learning curve (stages you set: months, goal,
     target, checkpoint), monthly tasks you can change, and a study log. --}}
@if (! $lang)
<section class="card"><div class="empty"><p>Nothing to learn yet. Add anything — a language, Python, IELTS, guitar — and shape its learning curve: the stages, how long each takes, and what you want to reach.</p><x-site::modal-button id="m-lang-add" label="+ Something to learn" /></div></section>
<x-site::modal id="m-lang-add" title="Something to learn">@include('site.sections.lang-add-form', ['first' => true])</x-site::modal>
@else
@php
  $base = fn (array $q = []) => route('site.goals', ['l' => $id] + $q);
  $u = $unit !== '' ? $unit : 'units';
@endphp
<div class="card-head lang-head">
  <h3>{{ $lang['name'] }}@if ($lang['native'] !== '') <span class="native" lang="zh">{{ $lang['native'] }}</span>@endif <span class="muted small">· month {{ $cur }} of {{ $LM }}</span></h3>
  <span class="btns"><x-site::modal-button id="m-study" label="+ Log study" class="btn small primary" /><x-site::modal-button id="m-curve" label="Learning curve" class="btn small" /><x-site::modal-button id="m-lang" label="Settings" class="btn small" /><x-site::modal-button id="m-lang-add" label="+ Something to learn" class="btn small" /></span>
</div>
<p class="muted">{{ $raw < 1 ? 'The timeline starts in '.$monthLabels[1].'. You can log study from today; it all counts.' : ($curStage ? 'Now: '.$curStage['name'].'. '.$curStage['goal'] : '') }} This week: <strong>{{ $p['week'] }} of {{ $p['weekTarget'] }} min</strong>{{ $p['streak'] ? ' · '.$p['streak'].'-day streak' : '' }} · {{ $p['words'] }} {{ $u }}.</p>

@if (count($langs) > 1)
<nav class="filters" aria-label="What you learn">
  @foreach ($langs as $x)<a href="{{ route('site.goals', ['l' => (int) $x['id']]) }}" @if ((int) $x['id'] === $id) aria-current="page" @endif>{{ $x['name'] }}</a>@endforeach
</nav>
@endif

<section class="card">
  <div class="card-head"><h2>Learning curve</h2><span class="btns"><span class="muted small">{{ $LM }} months · {{ (int) $lang['daily_min'] }} min a day ≈ {{ round($lang['daily_min'] * 30.4 / 60) }} h a month</span><x-site::modal-button id="m-curve" label="Edit curve" class="btn small" /></span></div>
  <div class="strip" style="grid-template-columns:repeat({{ $LM }},1fr)" role="img" aria-label="{{ $LM }}-month timeline, month {{ $cur }} now">
    @foreach ($stages as $s)
      <div class="seg" style="grid-column:{{ (int) $s['from_m'] }} / {{ min($LM, (int) $s['to_m']) + 1 }}" title="{{ $s['name'] }}: {{ $s['goal'] }}"><span>{{ $s['name'] }}</span></div>
    @endforeach
    @for ($i = 1; $i <= $LM; $i++)
      @php
        [$n, $d] = $taskCounts[$i] ?? [0, 0];
        $state = $i === $cur && $raw >= 1 ? 'now' : ($raw >= 1 && $i < $cur && $n ? ($d === $n ? 'ok' : ($d > 0 ? 'warn' : 'bad')) : 'future');
      @endphp
      <a class="cell {{ $state }}{{ $i === $m ? ' sel' : '' }}{{ isset($exams[$i]) ? ' exam' : '' }}" style="grid-column:{{ $i }}" href="{{ $base(['lm' => $i]) }}" title="Month {{ $i }} · {{ $monthLabels[$i] }}{{ isset($exams[$i]) ? ' · '.$exams[$i] : '' }} · {{ $d }}/{{ $n }} tasks"></a>
    @endfor
  </div>
  <div class="legend"><span><i class="sw bar" style="--c:var(--good)"></i>All tasks done</span><span><i class="sw bar" style="--c:var(--warn)"></i>Some done</span><span><i class="sw bar" style="--c:var(--bad)"></i>None done</span><span><i class="sw bar" style="--c:var(--accent)"></i>Now</span><span><i class="examdot"></i>Checkpoint</span></div>
  @if ($stages)
  <div class="phases">
    @foreach ($stages as $s)
      <a class="phase{{ $curStage && (int) $s['id'] === (int) $curStage['id'] && $raw >= 1 ? ' current' : '' }}" href="{{ $base(['lm' => (int) $s['from_m']]) }}">
        <span class="range num">Months {{ (int) $s['from_m'] }}–{{ (int) $s['to_m'] }} · {{ $monthLabels[(int) $s['from_m']] ?? '' }}</span>
        <strong>{{ $s['name'] }}</strong>
        @if ($s['goal'] !== '')<span class="small">{{ $s['goal'] }}</span>@endif
        <span class="muted small">{{ (int) $s['words'] ? number_format((int) $s['words']).' '.$u : 'no target yet' }}{{ $s['exam'] !== '' ? ' · '.$s['exam'].' in '.($monthLabels[(int) $s['to_m']] ?? '') : '' }}</span>
      </a>
    @endforeach
  </div>
  @else
    <div class="empty"><p>No stages yet. Split your {{ $LM }} months into stages, each with a goal and a target.</p><x-site::modal-button id="m-curve" label="+ Add a stage" /></div>
  @endif
</section>

<div class="grid2">
  <section class="card">
    <div class="card-head">
      <div>@if ($stage)<p class="tag">{{ $stage['name'] }}</p>@endif<h2>Month {{ $m }} · {{ $monthLabels[$m] }}</h2></div>
      <span class="pager">@if ($m > 1)<a class="btn small" href="{{ $base(['lm' => $m - 1]) }}" aria-label="Previous month">←</a>@endif @if ($m < $LM)<a class="btn small" href="{{ $base(['lm' => $m + 1]) }}" aria-label="Next month">→</a>@endif</span>
    </div>
    <x-site::progress :done="$doneN" :total="count($tasks)" />
    @if ($tasks)
      <ul class="tasks">@foreach ($tasks as $t)<x-site::task-row :t="$t" :editable="true" toggle="goals.lang-task.toggle" edit="goals.lang-task.update" delete="goals.lang-task.delete" />@endforeach</ul>
    @else
      <p class="muted small">No tasks for this month yet.</p>
    @endif
    <details class="edit"><summary>+ Add a task</summary>
      <x-site::form call="goals.lang-task.store" class="stack">
        <input type="hidden" name="lang_id" value="{{ $id }}"><input type="hidden" name="m" value="{{ $m }}">
        <div class="field"><label for="ltt">Task</label><input id="ltt" name="text" maxlength="300" required placeholder="e.g. Finish chapter 3, 20 practice problems"></div>
        <div class="seg">
          <label><input type="radio" name="scope" value="month" checked><span>Only month {{ $m }}</span></label>
          @if ($stage)<label><input type="radio" name="scope" value="stage"><span>Every month of “{{ $stage['name'] }}” ({{ (int) $stage['from_m'] }}–{{ (int) $stage['to_m'] }})</span></label>@endif
        </div>
        <button class="btn small primary">Add task</button>
      </x-site::form>
    </details>
    @isset($exams[$m])<div class="milestone"><b>Checkpoint this month:</b> {{ $exams[$m] }}. Plan for it a few weeks ahead.</div>@endisset
    @if ($m !== $cur && $raw >= 1)<a href="{{ $base() }}">Back to this month →</a>@endif
  </section>

  <section class="card">
    <div class="card-head"><h3>Study log</h3><x-site::modal-button id="m-study" label="+ Log study" class="btn small primary" /></div>
    @if ($log)
    <div class="tablewrap"><table>
      <thead><tr><th>Date</th><th>What</th><th class="r">Min</th><th class="r">{{ ucfirst($u) }}</th><th>Note</th><th></th></tr></thead>
      <tbody>@foreach ($log as $r)
        <tr><td class="num">{{ $r['d'] }}</td><td>{{ $r['skill'] }}</td><td class="r num">{{ (int) $r['minutes'] }}</td><td class="r num">{{ (int) $r['words'] ?: '' }}</td><td>{{ $r['note'] }}</td><td><x-site::delete-button call="goals.study.delete" :id="(int) $r['id']" what="entry" /></td></tr>
      @endforeach</tbody>
    </table></div>
    @else<p class="empty">Nothing logged yet. Even 10 minutes counts; log it.</p>@endif
  </section>
</div>

<x-site::modal id="m-study" :title="'Log study: '.$lang['name']">
  <x-site::form call="goals.study.store" class="stack"><input type="hidden" name="lang_id" value="{{ $id }}">
    <div class="row"><div class="field"><label for="sd">Date</label><input type="date" id="sd" name="d" value="{{ today_ymd() }}" required></div>
    <div class="field"><label for="smin">Minutes</label><input type="number" id="smin" name="minutes" min="1" max="1440" value="{{ (int) $lang['daily_min'] }}" required></div>
    <div class="field"><label for="sw">{{ ucfirst($u) }} done</label><input type="number" id="sw" name="words" min="0" max="100000" placeholder="0"></div></div>
    <div class="row"><div class="field"><label for="ssk">What</label><input id="ssk" name="skill" maxlength="30" list="study-kinds" placeholder="e.g. Practice"></div>
    <div class="field"><label for="sno">Note (optional)</label><input id="sno" name="note" maxlength="200" placeholder="e.g. lesson 3"></div></div>
    <datalist id="study-kinds">@foreach (array_unique([...config('site.study_skills'), 'Practice', 'Course / video', 'Project', 'Review', 'Exercises']) as $k)<option value="{{ $k }}">@endforeach</datalist>
    <button class="btn primary">Log it</button></x-site::form>
</x-site::modal>

<x-site::modal id="m-curve" :title="'Learning curve: '.$lang['name']" size="wide">
  <p class="muted small">Split your {{ $LM }} months into stages. Each stage has months, a goal, a target in {{ $u }} by its end, and an optional checkpoint (an exam, a project, a test you set yourself).</p>
  @foreach ($stages as $s)
    @php $sid = (int) $s['id']; @endphp
    <x-site::form call="goals.stage.update" class="stage-row">
      <input type="hidden" name="id" value="{{ $sid }}">
      <div class="field grow"><label for="sn{{ $sid }}">Stage</label><input id="sn{{ $sid }}" name="name" maxlength="60" value="{{ $s['name'] }}" required></div>
      <div class="field num-f"><label for="sf{{ $sid }}">From month</label><input type="number" id="sf{{ $sid }}" name="from_m" min="1" max="{{ $LM }}" value="{{ (int) $s['from_m'] }}" required></div>
      <div class="field num-f"><label for="st{{ $sid }}">To month</label><input type="number" id="st{{ $sid }}" name="to_m" min="1" max="{{ $LM }}" value="{{ min($LM, (int) $s['to_m']) }}" required></div>
      <div class="field num-f"><label for="sg{{ $sid }}">Target ({{ $u }})</label><input type="number" id="sg{{ $sid }}" name="target" min="0" value="{{ (int) $s['words'] ?: '' }}" placeholder="0"></div>
      <div class="field"><label for="se{{ $sid }}">Checkpoint</label><input id="se{{ $sid }}" name="exam" maxlength="60" value="{{ $s['exam'] }}" placeholder="optional"></div>
      <div class="field wide"><label for="so{{ $sid }}">Goal</label><input id="so{{ $sid }}" name="goal" maxlength="500" value="{{ $s['goal'] }}" placeholder="What you can do by the end"></div>
      <span class="btns"><button class="btn small">Save</button></span>
    </x-site::form>
    <div class="stage-del"><x-site::delete-button call="goals.stage.delete" :id="$sid" :what="'stage “'.$s['name'].'”'" /></div>
  @endforeach
  @php $next = $stages ? min($LM, (int) end($stages)['to_m'] + 1) : 1; @endphp
  <h3>Add a stage</h3>
  <x-site::form call="goals.stage.store" class="stage-row add">
    <input type="hidden" name="lang_id" value="{{ $id }}">
    <div class="field grow"><label for="nsn">Stage</label><input id="nsn" name="name" maxlength="60" required placeholder="e.g. Advanced"></div>
    <div class="field num-f"><label for="nsf">From month</label><input type="number" id="nsf" name="from_m" min="1" max="{{ $LM }}" value="{{ $next }}" required></div>
    <div class="field num-f"><label for="nst">To month</label><input type="number" id="nst" name="to_m" min="1" max="{{ $LM }}" value="{{ $LM }}" required></div>
    <div class="field num-f"><label for="nsg">Target ({{ $u }})</label><input type="number" id="nsg" name="target" min="0" placeholder="0"></div>
    <div class="field"><label for="nse">Checkpoint</label><input id="nse" name="exam" maxlength="60" placeholder="optional"></div>
    <div class="field wide"><label for="nso">Goal</label><input id="nso" name="goal" maxlength="500" placeholder="What you can do by the end"></div>
    <span class="btns"><button class="btn small primary">Add stage</button></span>
  </x-site::form>
  <p class="muted small">Need more or fewer months? Change the length in Settings.</p>
</x-site::modal>

<x-site::modal id="m-lang" :title="'Settings for '.$lang['name']">
  <x-site::form call="goals.language.update" class="stack"><input type="hidden" name="id" value="{{ $id }}">
    <div class="field"><label for="ln">Name</label><input id="ln" name="name" maxlength="60" value="{{ $lang['name'] }}" required></div>
    <div class="row"><div class="field"><label for="ls">Timeline starts</label><input type="month" id="ls" name="start" value="{{ $lang['start'] }}" required></div>
    <div class="field"><label for="lm">Length (months)</label><input type="number" id="lm" name="months" min="1" max="36" value="{{ $LM }}" required></div></div>
    <div class="row"><div class="field"><label for="ld">Minutes a day</label><input type="number" id="ld" name="daily_min" min="5" max="600" value="{{ (int) $lang['daily_min'] }}" required></div>
    <div class="field"><label for="lu">Count progress in</label><input id="lu" name="unit" maxlength="30" value="{{ $unit }}" list="learn-units-edit"></div></div>
    <datalist id="learn-units-edit"><option value="lessons"><option value="chapters"><option value="words"><option value="hours"><option value="problems"><option value="projects"><option value="videos"><option value="pages"></datalist>
    <button class="btn primary">Save</button></x-site::form>
  <p class="muted small">Moving the start month shifts the whole timeline. Making it shorter removes the tasks of the months that drop off and trims the stages.</p><hr>
  <x-site::delete-button call="goals.language.delete" :id="$id" :what="$lang['name'].' and its log'" />
</x-site::modal>
<x-site::modal id="m-lang-add" title="Something to learn">
  @include('site.sections.lang-add-form', ['first' => false])
  <p class="muted small">Tip: focus on one or two things at a time. Two beginner subjects at once usually slow both down.</p>
</x-site::modal>
@endif
