{{-- One task: tick it; with :editable="true" also change its text or delete it.
     Plan tasks use the plan.task.* calls; Learn tasks pass toggle="goals.lang-task.toggle" edit="goals.lang-task.update"
     delete="goals.lang-task.delete". --}}
@props(['t', 'editable' => false, 'toggle' => 'plan.task.toggle', 'edit' => 'plan.task.update', 'delete' => 'plan.task.delete'])
@php $id = (int) $t['id']; $field = 'te'.str_replace('.', '', $edit).$id; @endphp
<li class="task{{ $t['done'] ? ' done' : '' }}">
  <x-site::form :call="$toggle" class="toggle"><input type="hidden" name="id" value="{{ $id }}"><label><input type="checkbox" name="done" value="1" data-autosubmit @checked($t['done'])><span>{{ fx($t['text']) }}</span></label><noscript><button type="submit" class="btn small">Save</button></noscript></x-site::form>
  @if ($editable)
    <details class="edit"><summary>Edit</summary>
      <x-site::form :call="$edit" class="inline"><input type="hidden" name="id" value="{{ $id }}"><label class="sr-only" for="{{ $field }}">Task text</label><input id="{{ $field }}" name="text" value="{{ $t['text'] }}" required maxlength="300"><button type="submit" class="btn small">Save</button></x-site::form>
      <x-site::delete-button :call="$delete" :id="$id" what="task" />
    </details>
  @endif
</li>
