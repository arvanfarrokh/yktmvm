/**
 * FOWNIX 501 Theme — Homepage Slider Admin Controller (`admin-slider.js`).
 *
 * Enqueued strictly on the `اسلایدر صفحه اصلی` wp-admin screen alongside `wp_enqueue_media()`.
 * Handles:
 *   - Adding new slides from `<template id="yktmvm-slide-item-template">`
 *   - Selecting & clearing Desktop and Mobile images via native WordPress Media Library (`wp.media`)
 *   - Accessible inline two-step slide deletion (zero `window.confirm`/`window.alert`)
 *   - Deterministic reordering via native HTML5 Drag-and-Drop and Up/Down buttons
 *   - Sequential input re-indexing (`yktmvm_slides[0][...]`) and client-side Desktop Image check
 */
(function () {
    'use strict';

    var cfg = window.YktmvmAdminSliderConfig || {};
    var i18n = cfg.i18n || {};

    function initAdminSlider() {
        var form = document.querySelector('[data-yktmvm-slider-form]');
        var list = document.querySelector('[data-yktmvm-slide-list]');
        var template = document.getElementById('yktmvm-slide-item-template');

        if (!form || !list || !template) {
            return;
        }

        var emptyBox = document.querySelector('[data-yktmvm-slider-empty]');
        var errorBox = document.querySelector('[data-yktmvm-slider-error]');
        var errorText = document.querySelector('[data-yktmvm-slider-error-text]');
        var addButtons = document.querySelectorAll('[data-yktmvm-add-slide]');

        var draggedItem = null;

        function clearError() {
            if (errorBox) {
                errorBox.hidden = true;
            }
            if (errorText) {
                errorText.textContent = '';
            }
        }

        function showError(message) {
            if (errorText) {
                errorText.textContent = message;
            }
            if (errorBox) {
                errorBox.hidden = false;
            }
        }

        function getSlideItems() {
            return Array.prototype.slice.call(list.querySelectorAll('[data-yktmvm-slide-item]'));
        }

        function syncSlides() {
            var items = getSlideItems();
            var total = items.length;

            if (emptyBox) {
                emptyBox.hidden = total > 0;
            }

            items.forEach(function (item, idx) {
                var badge = item.querySelector('[data-yktmvm-slide-badge]');
                if (badge) {
                    badge.textContent = (i18n.slidePrefix || 'اسلاید') + ' ' + String(idx + 1);
                }

                var namedFields = item.querySelectorAll('[data-yktmvm-field-name]');
                for (var f = 0; f < namedFields.length; f++) {
                    var fieldName = namedFields[f].getAttribute('data-yktmvm-field-name');
                    namedFields[f].setAttribute('name', 'yktmvm_slides[' + String(idx) + '][' + fieldName + ']');
                }

                var upBtn = item.querySelector('[data-yktmvm-move-up]');
                var downBtn = item.querySelector('[data-yktmvm-move-down]');
                if (upBtn) {
                    upBtn.disabled = idx === 0;
                }
                if (downBtn) {
                    downBtn.disabled = idx === total - 1;
                }
            });
        }

        function updateMediaField(fieldEl, attachmentId, imageUrl) {
            var kind = fieldEl.getAttribute('data-yktmvm-media-field');
            var input = fieldEl.querySelector('[data-yktmvm-media-input]');
            var preview = fieldEl.querySelector('[data-yktmvm-media-preview]');
            var selectBtn = fieldEl.querySelector('[data-yktmvm-media-select]');
            var clearBtn = fieldEl.querySelector('[data-yktmvm-media-clear]');

            var cleanId = parseInt(String(attachmentId || '0'), 10);
            if (isNaN(cleanId) || cleanId < 0) {
                cleanId = 0;
            }

            if (input) {
                input.value = String(cleanId);
            }

            if (preview) {
                while (preview.firstChild) {
                    preview.removeChild(preview.firstChild);
                }

                if (cleanId > 0 && imageUrl) {
                    var img = document.createElement('img');
                    img.src = String(imageUrl);
                    img.alt = '';
                    preview.appendChild(img);
                    preview.classList.add('has-image');
                } else {
                    var placeholder = document.createElement('span');
                    placeholder.className = 'yktmvm-slide-preview__placeholder';
                    placeholder.setAttribute('data-yktmvm-media-placeholder', '');
                    placeholder.textContent = kind === 'mobile'
                        ? (i18n.emptyMobileText || 'استفاده خودکار از تصویر دسکتاپ')
                        : (i18n.emptyDesktopText || 'تصویر دسکتاپ انتخاب نشده است');
                    preview.appendChild(placeholder);
                    preview.classList.remove('has-image');
                }
            }

            if (selectBtn) {
                if (kind === 'mobile') {
                    selectBtn.textContent = cleanId > 0
                        ? (i18n.changeMobile || 'تغییر تصویر موبایل')
                        : (i18n.selectMobile || 'انتخاب تصویر موبایل');
                } else {
                    selectBtn.textContent = cleanId > 0
                        ? (i18n.changeDesktop || 'تغییر تصویر دسکتاپ')
                        : (i18n.selectDesktop || 'انتخاب تصویر دسکتاپ');
                }
            }

            if (clearBtn) {
                clearBtn.hidden = cleanId <= 0;
            }

            if (kind === 'desktop' && cleanId > 0) {
                var card = fieldEl.closest('[data-yktmvm-slide-item]');
                if (card) {
                    card.classList.remove('is-invalid');
                }
                clearError();
            }
        }

        function openMediaPicker(fieldEl) {
            if (!window.wp || typeof window.wp.media !== 'function') {
                return;
            }

            var kind = fieldEl.getAttribute('data-yktmvm-media-field');
            var frameTitle = kind === 'mobile'
                ? (i18n.mobileFrameTitle || 'انتخاب تصویر موبایل اسلاید')
                : (i18n.desktopFrameTitle || 'انتخاب تصویر دسکتاپ اسلاید');

            var frame = window.wp.media({
                title: frameTitle,
                button: {
                    text: i18n.frameButton || 'انتخاب این تصویر'
                },
                library: {
                    type: 'image'
                },
                multiple: false
            });

            frame.on('select', function () {
                var selection = frame.state().get('selection');
                var first = selection && typeof selection.first === 'function' ? selection.first() : null;
                if (!first || typeof first.toJSON !== 'function') {
                    return;
                }
                var data = first.toJSON();
                var previewUrl = '';
                if (data.sizes && data.sizes.medium && data.sizes.medium.url) {
                    previewUrl = data.sizes.medium.url;
                } else if (data.sizes && data.sizes.large && data.sizes.large.url) {
                    previewUrl = data.sizes.large.url;
                } else if (data.url) {
                    previewUrl = data.url;
                }
                updateMediaField(fieldEl, data.id, previewUrl);
            });

            frame.open();
        }

        function addSlide() {
            var fragment = template.content.cloneNode(true);
            var newItem = fragment.querySelector('[data-yktmvm-slide-item]');
            if (!newItem) {
                return;
            }
            list.appendChild(newItem);
            syncSlides();
            clearError();

            var firstAction = newItem.querySelector('[data-yktmvm-media-select]');
            if (firstAction && typeof firstAction.focus === 'function') {
                firstAction.focus();
            }
        }

        function resetRemoveButton(btn) {
            if (!btn) {
                return;
            }
            btn.removeAttribute('data-confirming');
            btn.classList.remove('is-confirming');
            btn.textContent = i18n.removeLabel || 'حذف اسلاید';
        }

        for (var b = 0; b < addButtons.length; b++) {
            addButtons[b].addEventListener('click', addSlide);
        }

        // Delegated click handler for slide actions & media pickers
        list.addEventListener('click', function (event) {
            var target = event.target;
            if (!target || typeof target.closest !== 'function') {
                return;
            }

            var selectBtn = target.closest('[data-yktmvm-media-select]');
            if (selectBtn) {
                var selectField = selectBtn.closest('[data-yktmvm-media-field]');
                if (selectField) {
                    openMediaPicker(selectField);
                }
                return;
            }

            var clearBtn = target.closest('[data-yktmvm-media-clear]');
            if (clearBtn) {
                var clearField = clearBtn.closest('[data-yktmvm-media-field]');
                if (clearField) {
                    updateMediaField(clearField, 0, '');
                }
                return;
            }

            var upBtn = target.closest('[data-yktmvm-move-up]');
            if (upBtn) {
                var upCard = upBtn.closest('[data-yktmvm-slide-item]');
                if (upCard && upCard.previousElementSibling) {
                    list.insertBefore(upCard, upCard.previousElementSibling);
                    syncSlides();
                    upBtn.focus();
                }
                return;
            }

            var downBtn = target.closest('[data-yktmvm-move-down]');
            if (downBtn) {
                var downCard = downBtn.closest('[data-yktmvm-slide-item]');
                if (downCard && downCard.nextElementSibling) {
                    list.insertBefore(downCard.nextElementSibling, downCard);
                    syncSlides();
                    downBtn.focus();
                }
                return;
            }

            var removeBtn = target.closest('[data-yktmvm-remove-slide]');
            if (removeBtn) {
                var removeCard = removeBtn.closest('[data-yktmvm-slide-item]');
                if (!removeCard) {
                    return;
                }
                if (removeBtn.getAttribute('data-confirming') === '1') {
                    removeCard.parentNode.removeChild(removeCard);
                    syncSlides();
                    clearError();
                } else {
                    removeBtn.setAttribute('data-confirming', '1');
                    removeBtn.classList.add('is-confirming');
                    removeBtn.textContent = i18n.confirmRemoveLabel || 'تأیید حذف اسلاید';
                    window.setTimeout(function () {
                        if (document.body.contains(removeBtn)) {
                            resetRemoveButton(removeBtn);
                        }
                    }, 4000);
                }
            }
        });

        // Native HTML5 Drag-and-Drop Reordering
        list.addEventListener('dragstart', function (event) {
            var card = event.target && typeof event.target.closest === 'function'
                ? event.target.closest('[data-yktmvm-slide-item]')
                : null;
            if (!card) {
                return;
            }
            // Do not initiate drag when selecting text inside an input
            if (document.activeElement && document.activeElement.tagName === 'INPUT') {
                event.preventDefault();
                return;
            }
            draggedItem = card;
            card.classList.add('is-dragging');
            if (event.dataTransfer) {
                event.dataTransfer.effectAllowed = 'move';
                try {
                    event.dataTransfer.setData('text/plain', 'yktmvm-slide');
                } catch (err) {
                    // Ignore browser restrictions on setData
                }
            }
        });

        list.addEventListener('dragover', function (event) {
            if (!draggedItem) {
                return;
            }
            event.preventDefault();
            var targetCard = event.target && typeof event.target.closest === 'function'
                ? event.target.closest('[data-yktmvm-slide-item]')
                : null;

            var items = getSlideItems();
            for (var k = 0; k < items.length; k++) {
                items[k].classList.remove('is-drag-over');
            }

            if (targetCard && targetCard !== draggedItem) {
                targetCard.classList.add('is-drag-over');
            }
        });

        list.addEventListener('drop', function (event) {
            if (!draggedItem) {
                return;
            }
            event.preventDefault();
            var targetCard = event.target && typeof event.target.closest === 'function'
                ? event.target.closest('[data-yktmvm-slide-item]')
                : null;

            if (targetCard && targetCard !== draggedItem) {
                var rect = targetCard.getBoundingClientRect();
                var insertAfter = (event.clientY - rect.top) > (rect.height / 2);
                if (insertAfter) {
                    list.insertBefore(draggedItem, targetCard.nextElementSibling);
                } else {
                    list.insertBefore(draggedItem, targetCard);
                }
                syncSlides();
            }
        });

        list.addEventListener('dragend', function () {
            var items = getSlideItems();
            for (var k = 0; k < items.length; k++) {
                items[k].classList.remove('is-dragging', 'is-drag-over');
            }
            draggedItem = null;
        });

        // Validate every slide has a Desktop Image before submit
        form.addEventListener('submit', function (event) {
            clearError();
            var items = getSlideItems();
            var firstInvalid = null;

            for (var idx = 0; idx < items.length; idx++) {
                var item = items[idx];
                var desktopInput = item.querySelector('[data-yktmvm-field-name="desktop_image_id"]');
                var val = desktopInput ? parseInt(desktopInput.value || '0', 10) : 0;
                if (!val || val <= 0) {
                    item.classList.add('is-invalid');
                    if (!firstInvalid) {
                        firstInvalid = item;
                    }
                } else {
                    item.classList.remove('is-invalid');
                }
            }

            if (firstInvalid) {
                event.preventDefault();
                showError(
                    i18n.missingDesktopErr ||
                    'برای هر اسلاید انتخاب تصویر دسکتاپ الزامی است. لطفاً تصویر دسکتاپ اسلایدهای مشخص‌شده را انتخاب یا اسلاید خالی را حذف کنید.'
                );
                if (typeof firstInvalid.scrollIntoView === 'function') {
                    firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
                return;
            }

            syncSlides();
        });

        // Initial synchronization
        syncSlides();
    }

    window.YktmvmAdminSlider = {
        init: initAdminSlider
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAdminSlider);
    } else {
        initAdminSlider();
    }
})();
