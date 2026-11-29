{{-- Delete behind a disclosure, so it takes two deliberate clicks. call is the PX call, e.g. "money.entry.delete". --}}
@props(['call', 'id', 'what'])
<details class="del"><summary aria-label="Delete {{ $what }}">Delete</summary><x-site::form :call="$call"><input type="hidden" name="id" value="{{ $id }}"><button type="submit" class="btn danger small">Delete {{ $what }}</button></x-site::form></details>
