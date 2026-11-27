@props(['t', 'editable' => false, 'toggle' => 'task_toggle'])
@php $id = (int) $t['id']; @endphp
<li class="task{{ $t['done'] ? ' done' : '' }}">
  <x-site::form :action="$toggle" class="toggle"><input type="hidden" name="id" value="{{ $id }}"><label><input type="checkbox" name="done" value="1" data-autosubmit @checked($t['done'])><span>{{ fx($t['text']) }}</span></label><noscript><button class="btn small">Save</button></noscript></x-site::form>
  @if ($editable)
    <details class="edit"><summary>Edit</summary>
      <x-site::form action="task_edit" class="inline"><input type="hidden" name="id" value="{{ $id }}"><label class="sr-only" for="te{{ $id }}">Task text</label><input id="te{{ $id }}" name="text" value="{{ $t['text'] }}" required maxlength="300"><button class="btn small">Save</button></x-site::form>
      <x-site::delete-button action="task_delete" :id="$id" what="task" />
    </details>
  @endif
</li>
