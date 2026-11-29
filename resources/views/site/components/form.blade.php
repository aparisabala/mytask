{{-- A form saved through PX: call="money.entry.store" is posted to route site.money.entry.store by the call's
     JS file (public/js/site/money/calls/), which finds it by its class. See App\Support\Site\PxForm. --}}
@props(['call', 'class' => ''])
@php use App\Support\Site\PxForm; @endphp
<form id="{{ PxForm::id($call) }}" class="{{ trim(PxForm::cssClass($call).' '.$class) }}">{{ $slot }}</form>
