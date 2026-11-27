<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no, minimum-scale=1.0, maximum-scale=1.0" />
<meta name="description" content="" />
<meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
<meta name="_token" content="{{ csrf_token() }}">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<title> {!! $tabTitle ?? 'Site Title' !!} </title>
<link rel="shortcut icon" href="{{ config('i.favicon') }}" />
<link rel="preconnect" href="https://fonts.googleapis.com" />
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
{!! $appStyles ?? '' !!}
@include('admin.includes.theme')
@include('admin.includes.theme-override')
@include('admin.includes.theme-presets')