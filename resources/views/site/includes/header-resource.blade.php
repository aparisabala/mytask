{{-- Site panel <head> resources: the CSRF token the PX helper sends with every call, and the panel's styles
     (config/pxcommands.php → panels.site.styles, fed in by PxCommandServiceProvider). --}}
<meta name="_token" content="{{ csrf_token() }}">
{!! $appStyles ?? '' !!}
