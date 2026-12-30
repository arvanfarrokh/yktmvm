/**
 * FOWNIX 501 — Core Frontend Controller (`yktmvm-app.js`).
 *
 * Responsibilities:
 * - Shared Persian/Arabic-Indic digit normalizer & Iranian National ID Mod-11 validator (`window.YktmvmUtils`).
 * - Sticky header scroll state.
 * - RTL Mobile Drawer with keyboard Escape & focus restoration.
 * - Mobile Bottom Navigation Bar virtual-keyboard awareness (auto-hides when typing).
 * - Live Automotive Search Overlay powered by Layer A `SearchEngine` (`yktmvm_live_search`)
 *   with debounce, `AbortController` race-condition protection, and 100% XSS-safe DOM creation.
 */
(function () {
    'use strict';

    var cfg = window.YktmvmConfig || {};
    var i18n = cfg.i18n || {};

    /* ======================================================================
       Shared Utilities (`window.YktmvmUtils`)
       ====================================================================== */
    function normalizeDigits(value) {
        if (typeof value !== 'string') {
            return '';
        }
        var fa = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        var ar = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
        var out = value;
        for (var i = 0; i < 10; i++) {
            out = out.split(fa[i]).join(String(i));
            out = out.split(ar[i]).join(String(i));
        }
        return out;
    }

    /**
     * Official Iranian 10-digit National ID Mod-11 checksum validation.
     * Mirrors Layer A `NationalIdValidator` on the client side.
     */
    function validateNationalId(rawValue) {
        var trimmed = normalizeDigits(String(rawValue || '')).replace(/\s+/g, '');
        if (trimmed === '') {
            return { valid: false, normalized: '', error: i18n.nationalIdRequired || 'لطفاً کد ملی ۱۰ رقمی خود را وارد کنید.' };
        }
        if (/[^0-9]/.test(trimmed)) {
            return { valid: false, normalized: trimmed, error: i18n.nationalIdNumeric || 'کد ملی فقط باید شامل ارقام باشد.' };
        }
        if (trimmed.length !== 10) {
            return { valid: false, normalized: trimmed, error: i18n.nationalIdLength || 'کد ملی باید دقیقاً ۱۰ رقم باشد.' };
        }
        if (/^(\d)\1{9}$/.test(trimmed)) {
            return { valid: false, normalized: trimmed, error: i18n.nationalIdInvalid || 'کد ملی واردشده معتبر نیست.' };
        }

        var sum = 0;
        for (var i = 0; i < 9; i++) {
            sum += parseInt(trimmed.charAt(i), 10) * (10 - i);
        }
        var remainder = sum % 11;
        var checkDigit = parseInt(trimmed.charAt(9), 10);
        var expected = remainder < 2 ? remainder : 11 - remainder;

        if (checkDigit !== expected) {
            return { valid: false, normalized: trimmed, error: i18n.nationalIdInvalid || 'کد ملی واردشده معتبر نیست.' };
        }

        return { valid: true, normalized: trimmed, error: '' };
    }

    function validateIranianPhone(rawValue) {
        var digits = normalizeDigits(String(rawValue || '')).replace(/[\s\-()]/g, '');
        if (digits.indexOf('+98') === 0) {
            digits = '0' + digits.slice(3);
        } else if (digits.indexOf('0098') === 0) {
            digits = '0' + digits.slice(4);
        } else if (digits.length === 10 && digits.charAt(0) === '9') {
            digits = '0' + digits;
        }
        var valid = /^09\d{9}$/.test(digits);
        return {
            valid: valid,
            normalized: digits,
            error: valid ? '' : (i18n.phoneRequired || 'لطفاً شماره تلفن همراه معتبر ایران وارد کنید.')
        };
    }

    function syncCartCount(count) {
        var num = Math.max(0, parseInt(String(count || 0), 10) || 0);
        var badges = document.querySelectorAll('[data-yktmvm-cart-count]');
        badges.forEach(function (el) {
            el.textContent = String(num);
            if (num === 0) {
                el.classList.add('is-zero');
                if (el.classList.contains('yktmvm-header__count')) {
                    el.hidden = true;
                }
            } else {
                el.classList.remove('is-zero');
                el.hidden = false;
            }
        });
        var summaryCount = document.querySelector('[data-yktmvm-summary-count]');
        if (summaryCount) {
            summaryCount.textContent = String(num);
        }
    }

    window.YktmvmUtils = {
        normalizeDigits: normalizeDigits,
        validateNationalId: validateNationalId,
        validateIranianPhone: validateIranianPhone,
        syncCartCount: syncCartCount
    };

    /* ======================================================================
       Sticky Header State
       ====================================================================== */
    function initStickyHeader() {
        var header = document.querySelector('[data-yktmvm-header]');
        if (!header) {
            return;
        }
        var onScroll = function () {
            if (window.scrollY > 12) {
                header.classList.add('is-scrolled');
            } else {
                header.classList.remove('is-scrolled');
            }
        };
        window.addEventListener('scroll', onScroll, { passive: true });
        onScroll();
    }

    /* ======================================================================
       RTL Mobile Drawer
       ====================================================================== */
    function initMobileDrawer() {
        var drawer = document.querySelector('[data-yktmvm-drawer]');
        var backdrop = document.querySelector('[data-yktmvm-drawer-backdrop]');
        var openBtns = document.querySelectorAll('[data-yktmvm-drawer-open]');
        var closeBtns = document.querySelectorAll('[data-yktmvm-drawer-close]');
        if (!drawer || !backdrop) {
            return;
        }

        var lastTrigger = null;

        function openDrawer(trigger) {
            lastTrigger = trigger || null;
            drawer.hidden = false;
            drawer.setAttribute('aria-hidden', 'false');
            backdrop.hidden = false;
            document.body.classList.add('yktmvm-overlay-open');
            openBtns.forEach(function (b) { b.setAttribute('aria-expanded', 'true'); });
            var firstClose = drawer.querySelector('[data-yktmvm-drawer-close]');
            if (firstClose) {
                firstClose.focus();
            }
        }

        function closeDrawer() {
            if (drawer.hidden) {
                return;
            }
            drawer.hidden = true;
            drawer.setAttribute('aria-hidden', 'true');
            backdrop.hidden = true;
            document.body.classList.remove('yktmvm-overlay-open');
            openBtns.forEach(function (b) { b.setAttribute('aria-expanded', 'false'); });
            if (lastTrigger && typeof lastTrigger.focus === 'function') {
                lastTrigger.focus();
            }
        }

        openBtns.forEach(function (btn) {
            btn.addEventListener('click', function () { openDrawer(btn); });
        });
        closeBtns.forEach(function (btn) {
            btn.addEventListener('click', closeDrawer);
        });
        backdrop.addEventListener('click', closeDrawer);
        document.addEventListener('keydown', function (ev) {
            if (ev.key === 'Escape' && !drawer.hidden) {
                closeDrawer();
            }
        });
    }

    /* ======================================================================
       Mobile Bottom Navigation Bar — Virtual Keyboard Awareness
       ====================================================================== */
    function initBottomBarKeyboardGuard() {
        var bar = document.querySelector('[data-yktmvm-bottom-bar]');
        if (!bar) {
            return;
        }

        var isEditable = function (el) {
            if (!el || !el.tagName) {
                return false;
            }
            var tag = el.tagName.toLowerCase();
            if (tag === 'textarea' || tag === 'select') {
                return true;
            }
            if (tag === 'input') {
                var t = (el.getAttribute('type') || 'text').toLowerCase();
                return ['checkbox', 'radio', 'button', 'submit', 'reset', 'hidden'].indexOf(t) === -1;
            }
            return el.isContentEditable === true;
        };

        document.addEventListener('focusin', function (ev) {
            if (window.innerWidth <= 1024 && isEditable(ev.target)) {
                bar.classList.add('is-keyboard-open');
            }
        });

        document.addEventListener('focusout', function () {
            window.setTimeout(function () {
                if (!isEditable(document.activeElement)) {
                    bar.classList.remove('is-keyboard-open');
                }
            }, 120);
        });

        if (window.visualViewport) {
            var baseHeight = window.innerHeight;
            window.addEventListener('orientationchange', function () {
                window.setTimeout(function () {
                    baseHeight = window.innerHeight;
                }, 250);
            });
            window.visualViewport.addEventListener('resize', function () {
                if (window.innerWidth > 1024) {
                    bar.classList.remove('is-keyboard-open');
                    return;
                }
                var shrink = baseHeight - window.visualViewport.height;
                if (shrink > 150) {
                    bar.classList.add('is-keyboard-open');
                } else if (!isEditable(document.activeElement)) {
                    bar.classList.remove('is-keyboard-open');
                }
            });
        }
    }

    /* ======================================================================
       Live Automotive Search Overlay (XSS-Safe DOM Nodes + AbortController)
       ====================================================================== */
    function initLiveSearch() {
        var overlay = document.querySelector('[data-yktmvm-search-overlay]');
        if (!overlay) {
            return;
        }

        var openTriggers = document.querySelectorAll('[data-yktmvm-search-open]');
        var closeBtn = overlay.querySelector('[data-yktmvm-search-close]');
        var input = overlay.querySelector('[data-yktmvm-search-input]');
        var statusEl = overlay.querySelector('[data-yktmvm-search-status]');
        var resultsEl = overlay.querySelector('[data-yktmvm-search-results]');
        var catBtns = overlay.querySelectorAll('[data-yktmvm-search-cat]');

        var activeCategory = '';
        var debounceTimer = null;
        var activeController = null;
        var lastTrigger = null;
        var minChars = Math.max(1, parseInt(String(cfg.searchMinChars || 2), 10) || 2);
        var debounceMs = Math.max(120, parseInt(String(cfg.searchDebounce || 260), 10) || 260);

        function clearResults() {
            while (resultsEl && resultsEl.firstChild) {
                resultsEl.removeChild(resultsEl.firstChild);
            }
        }

        function setStatus(text) {
            if (!statusEl) {
                return;
            }
            if (!text) {
                statusEl.textContent = '';
                statusEl.hidden = true;
            } else {
                statusEl.textContent = text;
                statusEl.hidden = false;
            }
        }

        function openOverlay(trigger) {
            lastTrigger = trigger || null;
            overlay.hidden = false;
            document.body.classList.add('yktmvm-overlay-open');
            openTriggers.forEach(function (b) { b.setAttribute('aria-expanded', 'true'); });
            if (input) {
                window.setTimeout(function () { input.focus(); }, 40);
            }
        }

        function closeOverlay() {
            if (overlay.hidden) {
                return;
            }
            if (activeController) {
                activeController.abort();
                activeController = null;
            }
            overlay.hidden = true;
            document.body.classList.remove('yktmvm-overlay-open');
            openTriggers.forEach(function (b) { b.setAttribute('aria-expanded', 'false'); });
            if (lastTrigger && typeof lastTrigger.focus === 'function') {
                lastTrigger.focus();
            }
        }

        function buildHitNode(item) {
            var row = document.createElement('div');
            row.className = 'yktmvm-search-hit';

            var mainLink = document.createElement('a');
            mainLink.className = 'yktmvm-search-hit__main';
            mainLink.href = String(item.permalink || '#');

            if (item.image_url) {
                var img = document.createElement('img');
                img.className = 'yktmvm-search-hit__thumb';
                img.src = String(item.image_url);
                img.alt = String(item.title || '');
                img.loading = 'lazy';
                img.setAttribute('referrerpolicy', 'no-referrer');
                mainLink.appendChild(img);
            }

            var textWrap = document.createElement('div');
            textWrap.className = 'yktmvm-search-hit__text';

            var titleEl = document.createElement('span');
            titleEl.className = 'yktmvm-search-hit__title';
            titleEl.textContent = String(item.title || '');
            textWrap.appendChild(titleEl);

            var metaParts = [];
            if (item.category) {
                metaParts.push(String(item.category));
            }
            if (item.has_price && item.price_text) {
                metaParts.push(String(item.price_text));
            }
            if (metaParts.length > 0) {
                var metaEl = document.createElement('span');
                metaEl.className = 'yktmvm-search-hit__meta';
                metaEl.textContent = metaParts.join(' · ');
                textWrap.appendChild(metaEl);
            }

            mainLink.appendChild(textWrap);
            row.appendChild(mainLink);

            var actionLink = document.createElement('a');
            actionLink.className = 'yktmvm-btn yktmvm-btn--primary yktmvm-btn--sm';
            actionLink.href = String(item.request_url || item.permalink || '#');
            actionLink.textContent = i18n.requestAction || 'درخواست';
            row.appendChild(actionLink);

            return row;
        }

        function runSearch() {
            if (!input || !cfg.ajaxUrl) {
                return;
            }
            var q = input.value.trim();
            if (q.length < minChars && activeCategory === '') {
                clearResults();
                setStatus('');
                return;
            }

            if (activeController) {
                activeController.abort();
            }
            activeController = new AbortController();

            setStatus(i18n.searching || 'در حال جستجو…');

            var url = new URL(cfg.ajaxUrl, window.location.origin);
            url.searchParams.set('action', 'yktmvm_live_search');
            url.searchParams.set('nonce', String(cfg.searchNonce || ''));
            url.searchParams.set('q', q);
            url.searchParams.set('category', activeCategory);
            url.searchParams.set('limit', '6');

            fetch(url.toString(), {
                method: 'GET',
                credentials: 'same-origin',
                signal: activeController.signal
            })
                .then(function (res) { return res.json(); })
                .then(function (payload) {
                    clearResults();
                    if (!payload || !payload.success || !payload.data) {
                        setStatus(i18n.searchError || 'خطا در دریافت نتایج جستجو.');
                        return;
                    }
                    var items = Array.isArray(payload.data.items) ? payload.data.items : [];
                    if (items.length === 0) {
                        setStatus(i18n.noResults || 'نتیجه‌ای یافت نشد.');
                        return;
                    }

                    setStatus('');
                    var frag = document.createDocumentFragment();
                    items.forEach(function (item) {
                        frag.appendChild(buildHitNode(item));
                    });

                    if (payload.data.total > items.length && cfg.searchUrl) {
                        var foot = document.createElement('div');
                        foot.className = 'yktmvm-search-overlay__foot';
                        var more = document.createElement('a');
                        more.className = 'yktmvm-link-inline';
                        var fullUrl = new URL(cfg.searchUrl, window.location.origin);
                        fullUrl.searchParams.set('s', q);
                        fullUrl.searchParams.set('post_type', 'product');
                        if (activeCategory) {
                            fullUrl.searchParams.set('yktmvm_cat', activeCategory);
                        }
                        more.href = fullUrl.toString();
                        more.textContent = (i18n.viewAllResults || 'مشاهده همه نتایج') + ' (' + String(payload.data.total) + ')';
                        foot.appendChild(more);
                        frag.appendChild(foot);
                    }

                    resultsEl.appendChild(frag);
                })
                .catch(function (err) {
                    if (err && err.name === 'AbortError') {
                        return;
                    }
                    clearResults();
                    setStatus(i18n.searchError || 'خطا در برقراری ارتباط.');
                });
        }

        openTriggers.forEach(function (btn) {
            btn.addEventListener('click', function () { openOverlay(btn); });
        });
        if (closeBtn) {
            closeBtn.addEventListener('click', closeOverlay);
        }
        overlay.addEventListener('click', function (ev) {
            if (ev.target === overlay) {
                closeOverlay();
            }
        });
        document.addEventListener('keydown', function (ev) {
            if (ev.key === 'Escape' && !overlay.hidden) {
                closeOverlay();
            }
        });

        if (input) {
            input.addEventListener('input', function () {
                if (debounceTimer) {
                    window.clearTimeout(debounceTimer);
                }
                debounceTimer = window.setTimeout(runSearch, debounceMs);
            });
        }

        catBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                activeCategory = btn.getAttribute('data-yktmvm-search-cat') || '';
                catBtns.forEach(function (b) { b.classList.remove('is-active'); });
                btn.classList.add('is-active');
                runSearch();
            });
        });
    }

    function initAutoSubmitSelects() {
        var selects = document.querySelectorAll('[data-yktmvm-auto-submit]');
        selects.forEach(function (sel) {
            sel.addEventListener('change', function () {
                if (sel.form) {
                    sel.form.submit();
                }
            });
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        initStickyHeader();
        initMobileDrawer();
        initBottomBarKeyboardGuard();
        initLiveSearch();
        initAutoSubmitSelects();
    });
})();
