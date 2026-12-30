/**
 * FOWNIX 501 Theme — Reusable Vanilla JS Slider Engine (`yktmvm-slider.js`).
 *
 * Lightweight, zero-dependency, multi-instance slider controller.
 * Loaded conditionally ONLY on pages where a multi-slide slider renders.
 *
 * Features:
 *   - Supports multiple independent slider instances (`[data-yktmvm-slider]`)
 *   - Previous/Next navigation + pagination indicator dots + Play/Pause toggle
 *   - RTL-aware keyboard navigation (ArrowLeft, ArrowRight, Home, End)
 *   - RTL-aware touch / pointer swipe without hijacking vertical scroll
 *   - Restrained autoplay that pauses on hover, focus, pointer interaction, hidden tab,
 *     manual pause toggle, and `prefers-reduced-motion: reduce`
 *   - Polite `aria-live` announcements strictly on manual user navigation
 */
(function () {
    'use strict';

    var SWIPE_THRESHOLD = 42;
    var DEFAULT_AUTOPLAY_MS = 6000;

    function getReducedMotionQuery() {
        if (typeof window.matchMedia === 'function') {
            return window.matchMedia('(prefers-reduced-motion: reduce)');
        }
        return null;
    }

    function isElementRtl(el) {
        if (typeof window.getComputedStyle === 'function') {
            var dir = window.getComputedStyle(el).direction;
            if (dir === 'rtl' || dir === 'ltr') {
                return dir === 'rtl';
            }
        }
        var docDir = document.documentElement ? document.documentElement.getAttribute('dir') : '';
        return docDir !== 'ltr';
    }

    function formatSlideAnnouncement(template, currentNum, total) {
        var tpl = template || 'اسلاید %1$d از %2$d';
        return tpl
            .replace('%1$d', String(currentNum))
            .replace('%2$d', String(total));
    }

    function initSlider(root) {
        if (!root || root.getAttribute('data-yktmvm-slider-ready') === '1') {
            return null;
        }

        var slides = Array.prototype.slice.call(root.querySelectorAll('[data-yktmvm-slide]'));
        var total = slides.length;
        if (total <= 1) {
            return null;
        }

        root.setAttribute('data-yktmvm-slider-ready', '1');

        var viewport = root.querySelector('[data-yktmvm-slider-viewport]') || root;
        var prevBtn = root.querySelector('[data-yktmvm-slider-prev]');
        var nextBtn = root.querySelector('[data-yktmvm-slider-next]');
        var dots = Array.prototype.slice.call(root.querySelectorAll('[data-yktmvm-slider-dot]'));
        var toggleBtn = root.querySelector('[data-yktmvm-slider-toggle]');
        var pauseIcon = toggleBtn ? toggleBtn.querySelector('.yktmvm-slider__toggle-icon--pause') : null;
        var playIcon = toggleBtn ? toggleBtn.querySelector('.yktmvm-slider__toggle-icon--play') : null;
        var statusEl = root.querySelector('[data-yktmvm-slider-status]');

        var rawAutoplay = parseInt(root.getAttribute('data-autoplay-ms') || '', 10);
        var autoplayMs = !isNaN(rawAutoplay) && rawAutoplay >= 3000 ? rawAutoplay : DEFAULT_AUTOPLAY_MS;
        var slideOfTpl = root.getAttribute('data-i18n-slide-of') || 'اسلاید %1$d از %2$d';
        var pauseLabel = root.getAttribute('data-i18n-pause') || 'توقف پخش خودکار اسلایدر';
        var playLabel = root.getAttribute('data-i18n-play') || 'شروع پخش خودکار اسلایدر';

        var reducedMotionQuery = getReducedMotionQuery();
        var isReducedMotion = reducedMotionQuery ? reducedMotionQuery.matches : false;

        var currentIndex = 0;
        for (var i = 0; i < total; i++) {
            if (slides[i].classList.contains('is-active')) {
                currentIndex = i;
                break;
            }
        }

        var timerId = null;
        var isHovered = false;
        var isFocused = false;
        var isInteracting = false;
        var isUserPaused = isReducedMotion;
        var suppressNextClick = false;

        function syncToggleButton() {
            if (!toggleBtn) {
                return;
            }
            var paused = isUserPaused || isReducedMotion;
            toggleBtn.setAttribute('aria-pressed', paused ? 'true' : 'false');
            toggleBtn.setAttribute('aria-label', paused ? playLabel : pauseLabel);
            if (pauseIcon) {
                pauseIcon.hidden = paused;
            }
            if (playIcon) {
                playIcon.hidden = !paused;
            }
        }

        function stopTimer() {
            if (timerId !== null) {
                window.clearInterval(timerId);
                timerId = null;
            }
        }

        function canAutoplay() {
            return (
                !isReducedMotion &&
                !isUserPaused &&
                !isHovered &&
                !isFocused &&
                !isInteracting &&
                (!document.hidden)
            );
        }

        function startTimer() {
            stopTimer();
            if (!canAutoplay()) {
                return;
            }
            timerId = window.setInterval(function () {
                goTo(currentIndex + 1, false);
            }, autoplayMs);
        }

        function goTo(targetIndex, isManual) {
            var nextIndex = ((targetIndex % total) + total) % total;
            if (nextIndex === currentIndex && !isManual) {
                return;
            }

            currentIndex = nextIndex;

            for (var idx = 0; idx < total; idx++) {
                var slide = slides[idx];
                var active = idx === currentIndex;
                slide.classList.toggle('is-active', active);
                slide.setAttribute('aria-hidden', active ? 'false' : 'true');

                var link = slide.querySelector('a');
                if (link) {
                    if (active) {
                        link.removeAttribute('tabindex');
                    } else {
                        link.setAttribute('tabindex', '-1');
                    }
                }
            }

            for (var d = 0; d < dots.length; d++) {
                var dotActive = d === currentIndex;
                dots[d].classList.toggle('is-active', dotActive);
                dots[d].setAttribute('aria-current', dotActive ? 'true' : 'false');
            }

            if (isManual) {
                if (statusEl) {
                    statusEl.textContent = formatSlideAnnouncement(slideOfTpl, currentIndex + 1, total);
                }
                startTimer();
            }
        }

        function stepNext(isManual) {
            goTo(currentIndex + 1, isManual);
        }

        function stepPrev(isManual) {
            goTo(currentIndex - 1, isManual);
        }

        if (prevBtn) {
            prevBtn.addEventListener('click', function () {
                stepPrev(true);
            });
        }

        if (nextBtn) {
            nextBtn.addEventListener('click', function () {
                stepNext(true);
            });
        }

        dots.forEach(function (dot, dotIndex) {
            dot.addEventListener('click', function () {
                goTo(dotIndex, true);
            });
        });

        if (toggleBtn) {
            toggleBtn.addEventListener('click', function () {
                if (isReducedMotion) {
                    isUserPaused = !isUserPaused;
                    if (!isUserPaused) {
                        // Explicit user request to play overrides initial reduced-motion default pause
                        isReducedMotion = false;
                    }
                } else {
                    isUserPaused = !isUserPaused;
                }
                syncToggleButton();
                if (isUserPaused) {
                    stopTimer();
                } else {
                    startTimer();
                }
            });
        }

        // Keyboard navigation (RTL-aware)
        root.addEventListener('keydown', function (event) {
            if (event.altKey || event.ctrlKey || event.metaKey) {
                return;
            }
            var rtl = isElementRtl(root);
            if (event.key === 'ArrowLeft') {
                event.preventDefault();
                if (rtl) {
                    stepNext(true);
                } else {
                    stepPrev(true);
                }
            } else if (event.key === 'ArrowRight') {
                event.preventDefault();
                if (rtl) {
                    stepPrev(true);
                } else {
                    stepNext(true);
                }
            } else if (event.key === 'Home') {
                event.preventDefault();
                goTo(0, true);
            } else if (event.key === 'End') {
                event.preventDefault();
                goTo(total - 1, true);
            }
        });

        // Pause on hover & keyboard focus
        root.addEventListener('mouseenter', function () {
            isHovered = true;
            stopTimer();
        });

        root.addEventListener('mouseleave', function () {
            isHovered = false;
            startTimer();
        });

        root.addEventListener('focusin', function () {
            isFocused = true;
            stopTimer();
        });

        root.addEventListener('focusout', function (event) {
            if (!event.relatedTarget || !root.contains(event.relatedTarget)) {
                isFocused = false;
                startTimer();
            }
        });

        // Pause when browser tab is hidden
        document.addEventListener('visibilitychange', function () {
            if (document.hidden) {
                stopTimer();
            } else {
                startTimer();
            }
        });

        // React to OS reduced-motion preference changes dynamically
        if (reducedMotionQuery && typeof reducedMotionQuery.addEventListener === 'function') {
            reducedMotionQuery.addEventListener('change', function (e) {
                isReducedMotion = !!e.matches;
                if (isReducedMotion) {
                    isUserPaused = true;
                    stopTimer();
                }
                syncToggleButton();
            });
        }

        // Prevent accidental link activation right after a swipe gesture
        viewport.addEventListener('click', function (event) {
            if (suppressNextClick) {
                event.preventDefault();
                event.stopPropagation();
                suppressNextClick = false;
            }
        }, true);

        // Touch & Pointer swipe handling (never hijacks vertical scroll)
        var startX = 0;
        var startY = 0;
        var activePointerId = null;
        var isTrackingSwipe = false;

        function isControlTarget(target) {
            return !!(target && typeof target.closest === 'function' && target.closest('button'));
        }

        function handleSwipeStart(x, y) {
            startX = x;
            startY = y;
            isTrackingSwipe = true;
            isInteracting = true;
            stopTimer();
        }

        function handleSwipeEnd(endX, endY) {
            if (!isTrackingSwipe) {
                return;
            }
            isTrackingSwipe = false;
            isInteracting = false;

            var dx = endX - startX;
            var dy = endY - startY;

            if (Math.abs(dx) >= SWIPE_THRESHOLD && Math.abs(dx) > Math.abs(dy)) {
                suppressNextClick = true;
                window.setTimeout(function () {
                    suppressNextClick = false;
                }, 320);

                var rtl = isElementRtl(root);
                if (rtl) {
                    if (dx > 0) {
                        stepNext(true);
                    } else {
                        stepPrev(true);
                    }
                } else {
                    if (dx < 0) {
                        stepNext(true);
                    } else {
                        stepPrev(true);
                    }
                }
            } else {
                startTimer();
            }
        }

        if (typeof window.PointerEvent === 'function') {
            viewport.addEventListener('pointerdown', function (event) {
                if (event.pointerType === 'mouse' && event.button !== 0) {
                    return;
                }
                if (isControlTarget(event.target)) {
                    return;
                }
                activePointerId = event.pointerId;
                handleSwipeStart(event.clientX, event.clientY);
            });

            viewport.addEventListener('pointerup', function (event) {
                if (activePointerId === null || event.pointerId !== activePointerId) {
                    return;
                }
                activePointerId = null;
                handleSwipeEnd(event.clientX, event.clientY);
            });

            viewport.addEventListener('pointercancel', function () {
                activePointerId = null;
                isTrackingSwipe = false;
                isInteracting = false;
                startTimer();
            });
        } else {
            viewport.addEventListener('touchstart', function (event) {
                if (!event.touches || event.touches.length !== 1 || isControlTarget(event.target)) {
                    return;
                }
                handleSwipeStart(event.touches[0].clientX, event.touches[0].clientY);
            }, { passive: true });

            viewport.addEventListener('touchend', function (event) {
                if (!event.changedTouches || event.changedTouches.length === 0) {
                    return;
                }
                handleSwipeEnd(event.changedTouches[0].clientX, event.changedTouches[0].clientY);
            }, { passive: true });

            viewport.addEventListener('touchcancel', function () {
                isTrackingSwipe = false;
                isInteracting = false;
                startTimer();
            }, { passive: true });
        }

        // Initial state sync & autoplay start
        syncToggleButton();
        startTimer();

        return {
            goTo: goTo,
            next: function () { stepNext(true); },
            prev: function () { stepPrev(true); },
            pause: function () {
                isUserPaused = true;
                syncToggleButton();
                stopTimer();
            },
            play: function () {
                isUserPaused = false;
                syncToggleButton();
                startTimer();
            },
            getIndex: function () { return currentIndex; }
        };
    }

    function initAll() {
        var nodes = document.querySelectorAll('[data-yktmvm-slider]');
        var instances = [];
        for (var i = 0; i < nodes.length; i++) {
            var inst = initSlider(nodes[i]);
            if (inst) {
                instances.push(inst);
            }
        }
        return instances;
    }

    window.YktmvmSlider = {
        init: initAll,
        initInstance: initSlider
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAll);
    } else {
        initAll();
    }
})();
