{{-- A number tile. $value and $sub are trusted HTML (escape anything from the database before passing it). --}}
@props(['label', 'value', 'sub' => '', 'tone' => ''])
<div class="tile {{ $tone }}"><span class="eyebrow">{{ $label }}</span><span class="v num">{!! $value !!}</span>@if ((string) $sub !== '')<span class="sub">{!! $sub !!}</span>@endif</div>
