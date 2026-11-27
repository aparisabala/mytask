@php
// [key, label, topbar, sidebar, button] - keep keys in sync with theme-presets.blade.php
$pxThemes = [
    ['indigo', 'Indigo', '#354887', '#203568', '#3957b8'],
    ['ocean', 'Ocean', '#0e4d6b', '#0b2f4a', '#0d6e8f'],
    ['emerald', 'Emerald', '#11523b', '#0c3326', '#13805a'],
    ['magenta', 'Magenta', '#5e1f5c', '#3a1740', '#a3326d'],
    ['graphite', 'Graphite', '#222830', '#15191f', '#fbbf24'],
    ['daylight', 'Daylight', '#ffffff', '#eef1f6', '#3157d0'],
];
@endphp
<div class="dropdown d-inline-block">
    <button type="button" class="btn header-item" id="page-header-theme-dropdown" aria-label="{{pxLang('admin.header','theme')}}" title="{{pxLang('admin.header','theme')}}" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-haspopup="true" aria-expanded="false">
        <i class="bx bx-palette"></i>
    </button>
    <div class="dropdown-menu dropdown-menu-end px-theme-menu" aria-labelledby="page-header-theme-dropdown">
        <div class="px-theme-menu-title">{{pxLang('admin.header','choose_theme')}}</div>
        <div class="px-theme-grid" role="radiogroup" aria-label="{{pxLang('admin.header','theme')}}">
            @foreach ($pxThemes as [$key, $label, $top, $side, $btn])
            <button type="button" class="px-theme-option" role="radio" aria-checked="{{ $key === 'indigo' ? 'true' : 'false' }}" data-px-theme-option="{{$key}}">
                <span class="px-theme-preview" aria-hidden="true">
                    <span class="pv-top" style="background: {{$top}}"></span>
                    <span style="background: {{$side}}"></span>
                    <span class="pv-body"><span class="pv-btn" style="background: {{$btn}}"></span></span>
                </span>
                <span class="px-theme-label">{{$label}} <i class="bx bx-check-circle"></i></span>
            </button>
            @endforeach
        </div>
    </div>
</div>
