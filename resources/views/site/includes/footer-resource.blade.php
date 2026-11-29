{{-- Site panel end-of-body resources: the language packs PX reads for its messages, the boxes it shows results
     and errors in, then the panel's scripts (config/pxcommands.php → panels.site.scripts: jQuery, PX, app.js and
     every public/js/site/<group>/calls/*.js). --}}
<input type="hidden" id="language-pack" value="{{ json_encode(array_merge(Lang::get('common'), Lang::get('validation'))) }}">
<input type="hidden" id="digits" value="{{ json_encode(Lang::get('digits')) }}">
<input type="hidden" id="attributes" value="{{ json_encode(Lang::get('validation.attributes')) }}">
<input type="hidden" id="locale" value="{{ app()->getLocale() }}">
<div id="inflate" class="px-inflate" role="status" aria-live="polite"></div>
<div id="theGlobalLoader" class="theGlobalLoader" aria-hidden="true"></div>
<div id="errorBase" class="errorBase" role="alert">
  <div id="errorHeader"><button type="button" class="x" id="closeError" aria-label="{{ pxLang('site.layout', 'close') }}">×</button></div>
  <div id="showErros" class="showErros"></div>
</div>
{!! $appScripts ?? '' !!}
