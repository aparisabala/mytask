/*
 * Admin panel shell behaviour: sidebar collapse, sub-menu accordion,
 * active link highlighting and Bootstrap tooltip/popover initialisation.
 */
(function () {
    'use strict';

    var DESKTOP_MIN = 992;
    var body = document.body;
    var menu = document.getElementById('sidebar-menu');

    function isDesktop() {
        return window.innerWidth >= DESKTOP_MIN;
    }

    // Sidebar toggle: collapse to icons on desktop, slide in/out on mobile.
    document.querySelectorAll('.vertical-menu-btn').forEach(function (btn) {
        btn.setAttribute('aria-label', 'Toggle menu');
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            if (isDesktop()) {
                var collapsed = body.getAttribute('data-sidebar-size') === 'sm';
                body.setAttribute('data-sidebar-size', collapsed ? 'lg' : 'sm');
            } else {
                body.classList.toggle('sidebar-enable');
            }
        });
    });

    // Close the mobile sidebar when clicking outside it.
    document.addEventListener('click', function (e) {
        if (body.classList.contains('sidebar-enable') && !e.target.closest('.vertical-menu')) {
            body.classList.remove('sidebar-enable');
        }
    });

    window.addEventListener('resize', function () {
        if (isDesktop()) {
            body.classList.remove('sidebar-enable');
        }
    });

    // Start collapsed on small laptop screens.
    if (window.innerWidth >= 1024 && window.innerWidth <= 1366) {
        body.setAttribute('data-sidebar-size', 'sm');
    }

    if (menu) {
        // Highlight the link that matches the current page and open its parents.
        var current = window.location.href.split(/[?#]/)[0];
        menu.querySelectorAll('a').forEach(function (link) {
            if (link.href !== current) {
                return;
            }
            link.classList.add('active');
            var li = link.closest('li');
            while (li && menu.contains(li)) {
                li.classList.add('mm-active');
                li = li.parentElement.closest('li');
            }
        });

        var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        var SLIDE_MS = 280;

        // Open/close a menu item, sliding its sub-menu's height instead of snapping.
        function setOpen(item, open) {
            var sub = item.querySelector(':scope > ul.sub-menu');
            var trigger = item.querySelector(':scope > a.has-arrow');
            if (trigger) {
                trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
            }
            // The collapsed desktop sidebar shows top-level sub-menus as hover fly-outs; don't animate those.
            var flyout = isDesktop() && body.getAttribute('data-sidebar-size') === 'sm' && item.parentElement === menu.firstElementChild;
            if (!sub || reduceMotion || flyout) {
                item.classList.toggle('mm-active', open);
                return;
            }
            if (open === item.classList.contains('mm-active') && !sub.style.height) {
                return;
            }
            clearTimeout(sub._pxSlide);
            var from = sub.getBoundingClientRect().height;
            item.classList.toggle('mm-active', open);
            sub.style.transition = 'none';
            sub.style.display = 'block';
            sub.style.overflow = 'hidden';
            sub.style.height = 'auto';
            var to = open ? sub.scrollHeight : 0;
            sub.style.height = from + 'px';
            sub.style.opacity = open && from === 0 ? '0' : sub.style.opacity || '1';
            void sub.offsetHeight;
            sub.style.transition = 'height ' + SLIDE_MS + 'ms cubic-bezier(.4, 0, .2, 1), opacity ' + SLIDE_MS + 'ms ease';
            sub.style.height = to + 'px';
            sub.style.opacity = open ? '1' : '0';
            sub._pxSlide = setTimeout(function () {
                ['transition', 'display', 'overflow', 'height', 'opacity'].forEach(function (prop) {
                    sub.style[prop] = '';
                });
            }, SLIDE_MS + 20);
        }

        // Accordion behaviour for items with sub-menus.
        menu.addEventListener('click', function (e) {
            var trigger = e.target.closest('a.has-arrow');
            if (!trigger || !menu.contains(trigger)) {
                return;
            }
            e.preventDefault();
            var item = trigger.parentElement;
            var opening = !item.classList.contains('mm-active');

            Array.prototype.forEach.call(item.parentElement.children, function (sibling) {
                if (sibling !== item && sibling.classList.contains('mm-active')) {
                    setOpen(sibling, false);
                }
            });
            setOpen(item, opening);
        });

        menu.querySelectorAll('a.has-arrow').forEach(function (trigger) {
            var open = trigger.parentElement.classList.contains('mm-active');
            trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
        });

        // Keep the active item in view inside a long sidebar.
        var active = menu.querySelector('a.active');
        var scroller = document.querySelector('.sidebar-menu-scroll');
        if (active && scroller && active.offsetTop > 300) {
            scroller.scrollTop = active.offsetTop - 300;
        }
    }

    // Parameter-X theme switcher; the saved choice is applied early in theme-presets.blade.php.
    var THEME_KEY = 'px-admin-theme';
    var themeOptions = document.querySelectorAll('[data-px-theme-option]');
    function markTheme(theme) {
        themeOptions.forEach(function (option) {
            option.setAttribute('aria-checked', option.getAttribute('data-px-theme-option') === theme ? 'true' : 'false');
        });
    }
    markTheme(document.documentElement.getAttribute('data-px-theme') || 'indigo');
    themeOptions.forEach(function (option) {
        option.addEventListener('click', function () {
            var theme = option.getAttribute('data-px-theme-option');
            if (theme === 'indigo') {
                document.documentElement.removeAttribute('data-px-theme');
            } else {
                document.documentElement.setAttribute('data-px-theme', theme);
            }
            try {
                localStorage.setItem(THEME_KEY, theme);
            } catch (e) {}
            markTheme(theme);
        });
    });

    if (window.bootstrap) {
        document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (el) {
            new bootstrap.Tooltip(el);
        });
        document.querySelectorAll('[data-bs-toggle="popover"]').forEach(function (el) {
            new bootstrap.Popover(el);
        });
    }
})();
