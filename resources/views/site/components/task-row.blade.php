{{-- One task: tick it; with :editable="true" also change its text or delete it.
     Plan tasks use task_*; Learn tasks pass toggle="ltask_toggle" edit="ltask_edit" delete="ltask_delete". --}}
@props(['t', 'editable' => false, 'toggle' => 'task_toggle', 'edit' => 'task_edit', 'delete' => 'task_delete'])
@php $id = (int) $t['id']; @endphp
<li class="task{{ $t['done'] ? ' done' : '' }}">
  <x-site::form :action="$toggle" class="toggle"><input type="hidden" name="id" value="{{ $id }}"><label><input type="checkbox" name="done" value="1" data-autosubmit @checked($t['done'])><span>{{ fx($t['text']) }}</span></label><noscript><button class="btn small">Save</button></noscript></x-site::form>
  @if ($editable)
    <details class="edit"><summary>Edit</summary>
      <x-site::form :action="$edit" class="inline"><input type="hidden" name="id" value="{{ $id }}"><label class="sr-only" for="te{{ $edit }}{{ $id }}">Task text</label><input id="te{{ $edit }}{{ $id }}" name="text" value="{{ $t['text'] }}" required maxlength="300"><button class="btn small">Save</button></x-site::form>
      <x-site::delete-button :action="$delete" :id="$id" what="task" />
    </details>
  @endif
</li>
