{{-- Parameter-X designs. Each preset only swaps the colour tokens declared in theme-override.blade.php;
     "indigo" is the default and uses those values unchanged. Selected via <html data-px-theme="...">. --}}
<script>
    (function () {
        try {
            var theme = localStorage.getItem('px-admin-theme');
            if (/^(indigo|ocean|emerald|magenta|graphite|daylight)$/.test(theme || '')) {
                document.documentElement.setAttribute('data-px-theme', theme);
            }
        } catch (e) {}
    })();
</script>
<style>
html[data-px-theme="ocean"] {
    --md-primary: #0d6e8f;
    --md-primary-hover: #0a5671;
    --md-primary-soft: #e3f3f8;
    --md-gradient: linear-gradient(125deg, #0d6e8f 0%, #1593a0 100%);
    --bs-primary-rgb: 13, 110, 143;
    --px-topbar-bg: linear-gradient(115deg, #0b2f4a 0%, #0e4d6b 52%, #127081 100%);
    --px-topbar-shadow: 0 4px 20px rgba(11, 47, 74, .2);
    --px-sidebar-bg: linear-gradient(165deg, #0b2f4a 0%, #0f425e 55%, #135468 100%);
    --px-brand-bg: #0b2f4a;
    --px-flyout-bg: #11475f;
    --px-nav-text: #dcf0f6;
    --px-nav-icon: #a8d9e6;
    --px-nav-title: #9fcbd8;
    --px-nav-sub-text: #effafd;
    --px-nav-active-bg: linear-gradient(110deg, rgba(94, 214, 230, .25), rgba(62, 160, 214, .2));
    --px-nav-active-bar: #7fe0ec;
    --px-focus-ring: #a6ecf5;
    --px-canvas-glow: #dff1f6;
    --px-soft-gradient: linear-gradient(110deg, #e2f3f8, #e7f1fb);
    --px-soft-text: #0b5570;
    --px-header-tint: linear-gradient(110deg, #f6fbfd, #f5f9fd);
    --px-auth-bg: linear-gradient(145deg, #0b2f4a 0%, #0e5a78 58%, #1593a0 100%);
}
html[data-px-theme="emerald"] {
    --md-primary: #13805a;
    --md-primary-hover: #0e6647;
    --md-primary-soft: #e4f5ed;
    --md-gradient: linear-gradient(125deg, #13805a 0%, #2a9b6b 100%);
    --bs-primary-rgb: 19, 128, 90;
    --px-topbar-bg: linear-gradient(115deg, #0c3326 0%, #11523b 52%, #1a6b4a 100%);
    --px-topbar-shadow: 0 4px 20px rgba(12, 51, 38, .2);
    --px-sidebar-bg: linear-gradient(165deg, #0c3326 0%, #104532 55%, #165a40 100%);
    --px-brand-bg: #0c3326;
    --px-flyout-bg: #124a36;
    --px-nav-text: #ddf3e8;
    --px-nav-icon: #a7dcc2;
    --px-nav-title: #9ccdb5;
    --px-nav-sub-text: #f0fbf5;
    --px-nav-active-bg: linear-gradient(110deg, rgba(110, 231, 170, .22), rgba(64, 196, 150, .18));
    --px-nav-active-bar: #86efac;
    --px-focus-ring: #b7f5d0;
    --px-canvas-glow: #e0f3e9;
    --px-soft-gradient: linear-gradient(110deg, #e3f5ec, #e9f6f1);
    --px-soft-text: #0e6043;
    --px-header-tint: linear-gradient(110deg, #f6fcf9, #f7fbf9);
    --px-auth-bg: linear-gradient(145deg, #0c3326 0%, #13684a 58%, #2a9b6b 100%);
}
html[data-px-theme="magenta"] {
    --md-primary: #a3326d;
    --md-primary-hover: #852656;
    --md-primary-soft: #fae8f1;
    --md-gradient: linear-gradient(125deg, #8a3a8f 0%, #c73a74 100%);
    --bs-primary-rgb: 163, 50, 109;
    --px-topbar-bg: linear-gradient(115deg, #3a1740 0%, #5e1f5c 52%, #8e2862 100%);
    --px-topbar-shadow: 0 4px 20px rgba(58, 23, 64, .22);
    --px-sidebar-bg: linear-gradient(165deg, #3a1740 0%, #4f1c51 55%, #682059 100%);
    --px-brand-bg: #3a1740;
    --px-flyout-bg: #55205a;
    --px-nav-text: #f6e2f0;
    --px-nav-icon: #e2b4d4;
    --px-nav-title: #d5a6c7;
    --px-nav-sub-text: #fdf3fa;
    --px-nav-active-bg: linear-gradient(110deg, rgba(240, 132, 190, .25), rgba(190, 120, 230, .2));
    --px-nav-active-bar: #f9a8d4;
    --px-focus-ring: #fbcfe8;
    --px-canvas-glow: #f6e4ef;
    --px-soft-gradient: linear-gradient(110deg, #fbe8f2, #f3e8f8);
    --px-soft-text: #7d2253;
    --px-header-tint: linear-gradient(110deg, #fdf7fa, #faf6fc);
    --px-auth-bg: linear-gradient(145deg, #3a1740 0%, #7a2160 58%, #c73a74 100%);
}
html[data-px-theme="graphite"] {
    --md-primary: #3d4a5c;
    --md-primary-hover: #2c3746;
    --md-primary-soft: #eceff3;
    --md-gradient: linear-gradient(125deg, #3d4a5c 0%, #566275 100%);
    --bs-primary-rgb: 61, 74, 92;
    --px-topbar-bg: linear-gradient(115deg, #15191f 0%, #222830 52%, #2f3640 100%);
    --px-topbar-shadow: 0 4px 20px rgba(15, 18, 24, .25);
    --px-sidebar-bg: linear-gradient(165deg, #15191f 0%, #1d2229 55%, #262c35 100%);
    --px-brand-bg: #15191f;
    --px-flyout-bg: #262c35;
    --px-nav-text: #e3e7ec;
    --px-nav-icon: #aab3bf;
    --px-nav-title: #9aa3ae;
    --px-nav-sub-text: #f3f5f7;
    --px-nav-active-bg: linear-gradient(110deg, rgba(251, 191, 36, .16), rgba(255, 255, 255, .06));
    --px-nav-active-bar: #fbbf24;
    --px-focus-ring: #fde68a;
    --px-canvas-glow: #e8ebef;
    --px-soft-gradient: linear-gradient(110deg, #eceff3, #f1f2f4);
    --px-soft-text: #2c3746;
    --px-header-tint: linear-gradient(110deg, #f8f9fa, #f9f9fa);
    --px-auth-bg: linear-gradient(145deg, #15191f 0%, #2a313b 58%, #4a5566 100%);
}
html[data-px-theme="daylight"] {
    --md-primary: #3157d0;
    --md-primary-hover: #2443ab;
    --md-primary-soft: #e9efff;
    --md-gradient: linear-gradient(125deg, #3157d0 0%, #4f6fe0 100%);
    --bs-primary-rgb: 49, 87, 208;
    --px-topbar-bg: #ffffff;
    --px-topbar-text: #4a5873;
    --px-topbar-hover: #eef2fb;
    --px-topbar-border: #e3e8f1;
    --px-topbar-shadow: 0 2px 12px rgba(29, 43, 76, .05);
    --px-sidebar-bg: #ffffff;
    --px-sidebar-border: #e3e8f1;
    --px-brand-bg: #ffffff;
    --px-flyout-bg: #ffffff;
    --px-nav-text: #46536c;
    --px-nav-icon: #7b88a1;
    --px-nav-title: #8a96ab;
    --px-nav-sub-text: #55627a;
    --px-nav-hover: #f2f5fc;
    --px-nav-hover-text: #3157d0;
    --px-nav-active-bg: #e9efff;
    --px-nav-active-text: #3157d0;
    --px-nav-active-bar: #3157d0;
    --px-focus-ring: #9db2f0;
    --px-canvas-glow: #e8eeff;
    --px-soft-gradient: linear-gradient(110deg, #edf2ff, #f2f5fc);
    --px-soft-text: #2a4bb0;
    --px-header-tint: #fbfcfe;
    --px-auth-bg: linear-gradient(145deg, #2443ab 0%, #3157d0 58%, #5b7ae6 100%);
}
html[data-px-theme="daylight"] #page-topbar::after { display: none; }
html[data-px-theme="daylight"] #page-topbar .header-profile-user { border-color: #dfe5f0; box-shadow: none; }
html[data-px-theme="daylight"] .vertical-menu .navbar-brand-box img,
html[data-px-theme="daylight"] #page-topbar .navbar-brand-box img { padding: 0; }
html[data-px-theme="daylight"] body[data-sidebar-size="sm"] .vertical-menu #sidebar-menu > ul > li:hover > ul { box-shadow: 0 12px 30px rgba(29, 43, 76, .14); border: 1px solid #e3e8f1; }
</style>
