/**
 * Site app page behaviour (every signed-in page, plus the log-in / sign-up page): pop-up forms, tabs, the
 * + Add menu, toasts, keeping the scroll position across saves, password Show / Hide, and small form helpers.
 * Saving goes through PX (public/js/site/<group>/calls/*.js). The forms that post the classic way (method="post":
 * log in, sign up, log out) get a "Saving…" state here.
 */
$(document).ready(function () {
    /** Keys in sessionStorage. */
    const SCROLL_KEY = 'sg-scroll:';
    const TAB_KEY = 'sg-tab:';

    /**
     * Reads sessionStorage without failing where it is blocked (private windows, previews).
     * @param {string} key
     * @returns {string|null}
     */
    const readStore = function (key) {
        try {
            return sessionStorage.getItem(key);
        } catch (e) {
            return null;
        }
    };

    /**
     * @param {string} key
     * @param {string|null} value null removes the key
     * @returns {void}
     */
    const writeStore = function (key, value) {
        try {
            if (value === null) {
                sessionStorage.removeItem(key);
            } else {
                sessionStorage.setItem(key, value);
            }
        } catch (e) {
            // storage unavailable: the page just opens at the top
        }
    };

    /**
     * The element with this id, or null.
     * @param {string} id
     * @returns {HTMLElement|null}
     */
    const byId = function (id) {
        return id === '' ? null : ($('#' + $.escapeSelector(id)).get(0) ?? null);
    };

    /**
     * The part of a URL that identifies a page for the scroll memory (path and query, no #hash).
     * @param {string} url
     * @returns {string}
     */
    const keyOf = function (url) {
        const u = new URL(url, window.location.href);
        return u.pathname + u.search;
    };

    /**
     * Remembers the current scroll position for when $url opens next.
     * @param {string} url
     * @returns {void}
     */
    const rememberScroll = function (url) {
        writeStore(SCROLL_KEY + keyOf(url), String(window.scrollY));
    };

    /**
     * Opens a pop-up form and puts the cursor in its first field.
     * @param {HTMLDialogElement} dialog
     * @returns {void}
     */
    const openDialog = function (dialog) {
        $('details.menu[open]').removeAttr('open');
        if (typeof dialog?.showModal === 'function' && !dialog.open) {
            dialog.showModal();
            $(dialog).find('input:not([type=hidden]),select,textarea').first().trigger('focus');
        }
    };

    // Pop-up forms are written next to the section they belong to; move them to the page itself, so a button
    // anywhere (the left column, the + Add menu) can open one even while its section's tab is hidden.
    $('dialog.modal').appendTo('body');

    // Submit small forms (task ticks, status changes, month pickers) as soon as they change.
    $(document).on('change', '[data-autosubmit]', function () {
        const form = this.form;
        if (!form) {
            return;
        }
        $(this).closest('.task').toggleClass('done', $(this).is(':checked'));
        rememberScroll(window.location.href);
        $(form).trigger('submit');
    });

    // Keep your place: after a save the page reopens at the same scroll position, and so does a link that
    // only changes something on the same page (another month, another year).
    // A month or year picker (method="get") opens this page with other figures.
    $(document).on('submit', 'form[method=get]', function () {
        const u = new URL(this.action);
        u.search = $(this).serialize();
        rememberScroll(u.href);
    });
    // A PX form saves and then opens the same page again. jquery-validation stops its submit event before it
    // gets here, so remember the place when its button is used (pressing Enter in a field clicks it too).
    $(document).on('click', 'form:not([method]) :submit', function () {
        rememberScroll(window.location.href);
    });
    $(document).on('click', 'a[href]', function () {
        if (String($(this).attr('href')).includes('#')) {
            return;
        }
        const u = new URL(this.href);
        if (u.origin === window.location.origin && u.pathname === window.location.pathname) {
            rememberScroll(u.href);
        }
    });
    const here = window.location.pathname + window.location.search;
    const savedY = readStore(SCROLL_KEY + here);
    if (savedY !== null && !window.location.hash) {
        writeStore(SCROLL_KEY + here, null);
        window.scrollTo(0, Number(savedY));
    }

    // Pop-ups: [data-open="id"] opens <dialog id>, [data-close] or a click outside closes it.
    $(document).on('click', function (e) {
        const $target = $(e.target);
        const $opener = $target.closest('[data-open]');
        if ($opener.length > 0) {
            const dialog = byId(String($opener.data('open')));
            if (typeof dialog?.showModal === 'function') {
                e.preventDefault();
                $opener.closest('details.menu').removeAttr('open');
                openDialog(dialog);
            }
            return;
        }
        if ($target.closest('[data-close]').length > 0) {
            $target.closest('dialog').get(0)?.close();
            return;
        }
        if ($target.is('dialog')) {
            const r = e.target.getBoundingClientRect();
            if (e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom) {
                e.target.close();
            }
        }
        // Close an open "More" menu when clicking elsewhere.
        $('details.menu[open]').each(function () {
            if (!$.contains(this, e.target)) {
                $(this).removeAttr('open');
            }
        });
    });

    // Sticky section tabs sit under the header: tell CSS how tall the header is, and highlight the section in view.
    const $header = $('header.top');
    const setHeaderHeight = function () {
        document.documentElement.style.setProperty('--head-h', ($header.outerHeight() ?? 0) + 'px');
    };
    setHeaderHeight();
    $(window).on('resize', setHeaderHeight);
    const $scrollTabs = $('nav.sections:not([data-tabs]) a');
    if ($scrollTabs.length > 0 && 'IntersectionObserver' in window) {
        const tabs = new Map($scrollTabs.toArray().map((a) => [a.hash.slice(1), a]));
        const seen = new Map();
        const observer = new IntersectionObserver(function (entries) {
            entries.forEach((en) => seen.set(en.target.id, en.isIntersecting ? en.intersectionRatio : 0));
            let best = null;
            let bestTop = Infinity;
            tabs.forEach((a, id) => {
                const el = byId(id);
                if (!el || !(seen.get(id) > 0)) {
                    return;
                }
                const top = Math.abs(el.getBoundingClientRect().top);
                if (top < bestTop) {
                    bestTop = top;
                    best = a;
                }
            });
            if (best !== null) {
                $scrollTabs.each(function () {
                    $(this).attr('aria-current', this === best ? 'true' : null);
                });
            }
        }, { rootMargin: '-120px 0px -50% 0px', threshold: [0, 0.01, 0.5, 1] });
        tabs.forEach((_, id) => {
            const el = byId(id);
            if (el) {
                observer.observe(el);
            }
        });
    }

    // Messages after saving float at the top; "done" messages fade away, errors stay until closed.
    $('.toast').each(function () {
        const $toast = $(this);
        $toast.find('[data-dismiss]').on('click', () => $toast.remove());
        if (!$toast.hasClass('err')) {
            setTimeout(() => $toast.addClass('gone'), 3500);
        }
    });

    // A link to "page#m-form" (the + Add menu, the Get started checklist, empty states) opens that form's pop-up
    // when the page loads, or straight away when it's already this page. Closing it takes the #m-… off the address.
    const openFromHash = function () {
        const id = decodeURIComponent(window.location.hash.slice(1));
        if (!id.startsWith('m-')) {
            return;
        }
        const dialog = byId(id);
        $('details.menu[open]').removeAttr('open');
        if (dialog) {
            openDialog(dialog);
        } else {
            history.replaceState(null, '', window.location.pathname + window.location.search);
        }
    };
    $('dialog.modal').on('close', function () {
        if (window.location.hash === '#' + this.id) {
            history.replaceState(null, '', window.location.pathname + window.location.search);
        }
    });
    $(window).on('hashchange', openFromHash);
    openFromHash();

    // While a classic form (method="post") is being saved: show it on the button, and don't send it twice.
    $(document).on('submit', 'form[method=post]', function (e) {
        const $form = $(this);
        if (e.isDefaultPrevented()) {
            return;
        }
        const submitter = e.originalEvent?.submitter ?? $form.find('button:not([type=button])').get(0);
        if (!submitter) {
            return;
        }
        if ($form.attr('data-sending')) {
            e.preventDefault();
            return;
        }
        $form.attr('data-sending', '1');
        setTimeout(function () {
            const $b = $(submitter);
            $b.attr('aria-busy', 'true');
            if ($b.closest('.toggle').length === 0 && $b.text().trim().length < 40) {
                $b.attr('data-label', $b.text()).text('Saving…');
            }
        }, 0);
    });
    // Coming back with the browser's Back button: forms are ready again.
    $(window).on('pageshow', function () {
        $('form[data-sending]').each(function () {
            $(this).removeAttr('data-sending');
            $(this).find('[aria-busy]').each(function () {
                const $b = $(this);
                $b.removeAttr('aria-busy');
                if ($b.attr('data-label')) {
                    $b.text(String($b.attr('data-label')));
                }
            });
        });
    });

    // Password fields get a Show / Hide button.
    $('input[type=password]').each(function () {
        const $input = $(this);
        const $toggle = $('<button type="button" class="btn small link" aria-label="Show password">Show</button>');
        $input.wrap('<div class="pw"></div>').after($toggle);
        $toggle.on('click', function () {
            const show = $input.attr('type') === 'password';
            $input.attr('type', show ? 'text' : 'password');
            $toggle.text(show ? 'Hide' : 'Show').attr('aria-label', (show ? 'Hide' : 'Show') + ' password');
            $input.trigger('focus');
        });
    });

    // Real tabs (<x-site::section-tabs :switch="true">): one section shows at a time. The open tab is kept in the
    // address (#status) and in sessionStorage, so a reload or a save from inside it comes back to the same tab.
    $('nav.sections[data-tabs]').each(function () {
        const $nav = $(this);
        // a tab whose section isn't on the page (e.g. History before any debt exists) is left out
        $nav.find('a[data-tab]').each(function () {
            if (!byId(String($(this).data('tab')))) {
                $(this).remove();
            }
        });
        const $links = $nav.find('a[data-tab]');
        const panels = $links.toArray().map((a) => byId(String($(a).data('tab'))));

        /**
         * @param {string|null} wanted the section id to show (the first one when it isn't a tab here)
         * @param {boolean} focus move the keyboard focus to the tab
         * @returns {void}
         */
        const show = function (wanted, focus = false) {
            const id = panels.some((p) => p?.id === wanted) ? wanted : (panels[0]?.id ?? null);
            panels.forEach((p) => {
                if (p) {
                    p.hidden = p.id !== id;
                }
            });
            $links.each(function () {
                const on = String($(this).data('tab')) === id;
                $(this).attr({ role: 'tab', 'aria-selected': on ? 'true' : 'false', 'aria-current': on ? 'true' : null });
            });
            if (focus) {
                $nav.find('[aria-selected=true]').trigger('focus');
            }
        };
        $nav.attr('role', 'tablist').addClass('on');
        $links.each(function (i) {
            const $a = $(this);
            $a.on('click', function (e) {
                e.preventDefault();
                const id = String($a.data('tab'));
                show(id);
                history.replaceState(null, '', '#' + id);
                writeStore(TAB_KEY + window.location.pathname, id);
            });
            $a.on('keydown', function (e) {
                const step = e.key === 'ArrowRight' ? 1 : (e.key === 'ArrowLeft' ? -1 : 0);
                if (step !== 0) {
                    e.preventDefault();
                    const $to = $links.eq((i + step + $links.length) % $links.length);
                    $to.trigger('click').trigger('focus');
                }
            });
        });
        show(window.location.hash.slice(1) || readStore(TAB_KEY + window.location.pathname));
        // a link to one of these sections (e.g. "#upcoming" in a message) opens its tab
        $(window).on('hashchange', function () {
            const id = window.location.hash.slice(1);
            if (panels.some((p) => p?.id === id)) {
                show(id);
                window.scrollTo({ top: 0 });
            }
        });
    });

    // "Something to learn": the length and unit fields are for your own plan; the language courses are 36 months in words.
    $('form.learn-add').each(function () {
        const $form = $(this);
        const sync = function () {
            const own = String($form.find('[data-start]:checked').val() ?? 'own') === 'own';
            $form.find('.own-only').prop('hidden', !own);
            $form.find('.course-only').prop('hidden', own);
        };
        $form.on('change', '[data-start]', sync);
        sync();
    });

    // Type lists (income / cost): choosing "+ New … type" shows the name field for it (and makes it required).
    $('select[data-newcat]').each(function () {
        const $select = $(this);
        const $box = $('#' + String($select.data('newcat')));
        if ($box.length === 0) {
            return;
        }
        const $input = $box.find('input').first();
        const sync = function () {
            const isNew = /(^|\|)__new$/.test(String($select.val() ?? ''));
            $box.prop('hidden', !isNew);
            $input.prop('required', isNew);
            if (isNew) {
                $input.trigger('focus');
            }
        };
        $select.on('change', sync);
        $box.prop('hidden', true);
        if (/(^|\|)__new$/.test(String($select.val() ?? ''))) {
            sync();
        }
    });
});
