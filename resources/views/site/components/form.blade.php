{{-- A form that posts to a site action route (action="entry_add" → route('site.entry_add')) and comes back to this page afterwards. --}}
@props(['action', 'class' => ''])
<form method="post" action="{{ route('site.'.$action) }}" class="{{ $class }}">@csrf<input type="hidden" name="back" value="{{ request()->fullUrl() }}">{{ $slot }}</form>
