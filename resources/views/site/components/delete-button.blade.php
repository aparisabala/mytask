{{-- Delete behind a disclosure, so it takes two deliberate clicks. --}}
@props(['action', 'id', 'what'])
<details class="del"><summary aria-label="Delete {{ $what }}">Delete</summary><x-site::form :action="$action"><input type="hidden" name="id" value="{{ $id }}"><button class="btn danger small">Delete {{ $what }}</button></x-site::form></details>
