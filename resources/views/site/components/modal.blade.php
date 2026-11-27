{{-- A pop-up window, opened by <x-site::modal-button>. --}}
@props(['id', 'title', 'size' => ''])
<dialog class="modal {{ $size }}" id="{{ $id }}" aria-labelledby="{{ $id }}-t"><div class="modal-head"><h2 id="{{ $id }}-t">{{ $title }}</h2><button type="button" class="x" data-close aria-label="Close">×</button></div><div class="modal-body">{{ $slot }}</div></dialog>
