{{-- The logo: the anchor mark and the product name (config/site.php → brand). --}}
@props(['href'])
<a class="brand" href="{{ $href }}" aria-label="{{ brand() }}, home"><img src="{{ asset(brand('mark')) }}" alt="" width="26" height="26"><span>{{ brand() }}</span></a>
