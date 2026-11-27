{{-- Tabs for sections of this page. $tabs: [id => label].
     Default: links that jump to the sections further down. With :switch="true" the sections become real tabs:
     one shows at a time, the rest stay hidden until their tab is chosen (all show without JavaScript). --}}
@props(['tabs', 'switch' => false])
<nav class="sections{{ $switch ? ' switch' : '' }}" aria-label="Sections on this page" @if ($switch) data-tabs @endif>@foreach ($tabs as $id => $label)<a href="#{{ $id }}" data-tab="{{ $id }}">{{ $label }}</a>@endforeach</nav>
