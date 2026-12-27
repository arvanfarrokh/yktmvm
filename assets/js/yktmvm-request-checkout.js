/**
 * FOWNIX 501 — Unified Cart & Request Checkout UI Controller (`yktmvm-request-checkout.js`).
 *
 * Strictly delegates cart updates and order creation to Layer B/A AJAX endpoints:
 * - `yktmvm_cart_update_qty`
 * - `yktmvm_cart_remove_item`
 * - `yktmvm_submit_request`
 *
 * Guarantees:
 * - Live Persian/Arabic-Indic digit normalization for National ID & Phone while keeping LTR left alignment.
 * - Client-side Mod-11 National ID checksum validation matching Layer A server validation.
 * - Double-click & concurrent submission prevention lock.
 * - Cart preserved intact on any error; fresh idempotency token synchronized from server.
 * - Confirmation box shown strictly after verified server WC_Order persistence.
 */
(function () {
    'use strict';

    var cfg = window.YktmvmConfig || {};
    var i18n = cfg.i18n || {};
    var utils = window.YktmvmUtils || {};

    function normalizeDigits(val) {
        return typeof utils.normalizeDigits === 'function' ? utils.normalizeDigits(val) : String(val || '');
    }

    function initRequestCheckout() {
        var shell = document.querySelector('[data-yktmvm-request-shell]');
        if (!shell) {
            return;
        }

        var flowWrap = shell.querySelector('[data-yktmvm-request-flow]');
        var form = shell.querySelector('[data-yktmvm-request-form]');
        var statusBox = shell.querySelector('[data-yktmvm-form-status]');
        var submitBtn = shell.querySelector('[data-yktmvm-submit-btn]');
        var submitLabelEl = submitBtn ? submitBtn.querySelector('[data-yktmvm-submit-label]') : null;
        var tokenInput = shell.querySelector('[data-yktmvm-submission-token]');
        var successBox = shell.querySelector('[data-yktmvm-success-box]');
        var successOrderEl = shell.querySelector('[data-yktmvm-success-order]');
        var successMsgEl = shell.querySelector('[data-yktmvm-success-message]');
        var cartTotalEl = shell.querySelector('[data-yktmvm-cart-total]');
        var cartSummaryEl = shell.querySelector('[data-yktmvm-cart-summary]');

        var isSubmitting = false;
        var isCartBusy = false;

        function setFormStatus(message, type) {
            if (!statusBox) {
                return;
            }
            statusBox.className = 'yktmvm-notice';
            if (!message) {
                statusBox.textContent = '';
                statusBox.hidden = true;
                return;
            }
            if (type === 'error') {
                statusBox.classList.add('yktmvm-notice--error');
            } else if (type === 'success') {
                statusBox.classList.add('yktmvm-notice--success');
            }
            statusBox.textContent = message;
            statusBox.hidden = false;
        }

        function setFieldValid(fieldKey, isValid) {
            if (!form) {
                return;
            }
            var inputs = form.querySelectorAll('[data-yktmvm-field="' + fieldKey + '"]');
            inputs.forEach(function (inp) {
                if (isValid) {
                    inp.classList.add('is-valid');
                } else {
                    inp.classList.remove('is-valid');
                }
            });
        }

        function setFieldError(fieldKey, errorText) {
            if (!form) {
                return;
            }
            var errEl = form.querySelector('[data-yktmvm-error="' + fieldKey + '"]');
            var inputs = form.querySelectorAll('[data-yktmvm-field="' + fieldKey + '"]');
            if (errEl) {
                var errTextEl = errEl.querySelector('[data-yktmvm-error-text]') || errEl;
                if (errorText) {
                    errTextEl.textContent = errorText;
                    errEl.hidden = false;
                } else {
                    errTextEl.textContent = '';
                    errEl.hidden = true;
                }
            }
            inputs.forEach(function (inp) {
                if (errorText) {
                    inp.setAttribute('aria-invalid', 'true');
                    inp.classList.add('is-invalid');
                    inp.classList.remove('is-valid');
                } else {
                    inp.removeAttribute('aria-invalid');
                    inp.classList.remove('is-invalid');
                }
            });
        }

        function clearAllFieldErrors() {
            ['yktmvm_full_name', 'yktmvm_phone', 'yktmvm_request_type', 'yktmvm_national_id'].forEach(function (k) {
                setFieldError(k, '');
            });
        }

        /* ------------------------------------------------------------------
           Real-Time Cart Quantity & Removal Sync
           ------------------------------------------------------------------ */
        function applyCartSnapshot(snapshot) {
            if (!snapshot) {
                return;
            }
            if (typeof utils.syncCartCount === 'function') {
                utils.syncCartCount(snapshot.item_count);
            }
            if (snapshot.is_empty) {
                window.location.reload();
                return;
            }

            if (cartTotalEl && snapshot.has_priced_items && snapshot.total_formatted) {
                cartTotalEl.textContent = String(snapshot.total_formatted);
                if (cartSummaryEl) {
                    cartSummaryEl.hidden = false;
                }
            } else if (cartSummaryEl && !snapshot.has_priced_items) {
                cartSummaryEl.hidden = true;
            }

            var itemMap = {};
            (snapshot.items || []).forEach(function (it) {
                itemMap[it.cart_item_key] = it;
            });

            var rows = shell.querySelectorAll('[data-yktmvm-cart-item]');
            rows.forEach(function (row) {
                var key = row.getAttribute('data-yktmvm-cart-item');
                if (!itemMap[key]) {
                    row.remove();
                    return;
                }
                var data = itemMap[key];
                var qtyInp = row.querySelector('[data-yktmvm-qty-input]');
                if (qtyInp) {
                    qtyInp.value = String(data.quantity);
                }
                var lineTotal = row.querySelector('[data-yktmvm-item-total]');
                if (lineTotal && data.line_total) {
                    lineTotal.textContent = String(data.line_total);
                }
            });
        }

        function sendCartAction(actionName, key, qty) {
            if (isCartBusy || !cfg.ajaxUrl) {
                return;
            }
            isCartBusy = true;

            var body = new FormData();
            body.append('action', actionName);
            body.append('nonce', String(cfg.cartNonce || ''));
            body.append('cart_item_key', key);
            if (typeof qty === 'number') {
                body.append('quantity', String(qty));
            }

            fetch(cfg.ajaxUrl, {
                method: 'POST',
                credentials: 'same-origin',
                body: body
            })
                .then(function (res) { return res.json(); })
                .then(function (payload) {
                    if (payload && payload.success && payload.data && payload.data.snapshot) {
                        applyCartSnapshot(payload.data.snapshot);
                    } else if (payload && payload.data && payload.data.message) {
                        setFormStatus(String(payload.data.message), 'error');
                    }
                })
                .catch(function () {
                    setFormStatus(i18n.networkError || 'خطا در برقراری ارتباط با سرور.', 'error');
                })
                .finally(function () {
                    isCartBusy = false;
                });
        }

        shell.addEventListener('click', function (ev) {
            var decBtn = ev.target.closest('[data-yktmvm-qty-dec]');
            if (decBtn) {
                var keyDec = decBtn.getAttribute('data-yktmvm-qty-dec');
                var inpDec = shell.querySelector('[data-yktmvm-qty-input="' + keyDec + '"]');
                var nextDec = Math.max(1, (parseInt(inpDec ? inpDec.value : '1', 10) || 1) - 1);
                sendCartAction('yktmvm_cart_update_qty', keyDec, nextDec);
                return;
            }

            var incBtn = ev.target.closest('[data-yktmvm-qty-inc]');
            if (incBtn) {
                var keyInc = incBtn.getAttribute('data-yktmvm-qty-inc');
                var inpInc = shell.querySelector('[data-yktmvm-qty-input="' + keyInc + '"]');
                var maxInc = parseInt(inpInc ? (inpInc.getAttribute('max') || '20') : '20', 10) || 20;
                var nextInc = Math.min(maxInc, (parseInt(inpInc ? inpInc.value : '1', 10) || 1) + 1);
                sendCartAction('yktmvm_cart_update_qty', keyInc, nextInc);
                return;
            }

            var rmBtn = ev.target.closest('[data-yktmvm-remove-item]');
            if (rmBtn) {
                var keyRm = rmBtn.getAttribute('data-yktmvm-remove-item');
                sendCartAction('yktmvm_cart_remove_item', keyRm);
            }
        });

        shell.addEventListener('change', function (ev) {
            var qtyInp = ev.target.closest('[data-yktmvm-qty-input]');
            if (qtyInp) {
                var key = qtyInp.getAttribute('data-yktmvm-qty-input');
                var val = Math.max(1, parseInt(normalizeDigits(qtyInp.value), 10) || 1);
                sendCartAction('yktmvm_cart_update_qty', key, val);
            }
        });

        /* ------------------------------------------------------------------
           National ID & Phone Input Normalization (LTR Left-Aligned Locked)
           ------------------------------------------------------------------ */
        if (!form) {
            return;
        }

        var fullNameInput = form.querySelector('#yktmvm-full-name');
        var phoneInput = form.querySelector('#yktmvm-phone');
        var nidInput = form.querySelector('[data-yktmvm-national-id]');

        if (nidInput) {
            nidInput.addEventListener('input', function () {
                var normalized = normalizeDigits(nidInput.value).replace(/[^0-9]/g, '').slice(0, 10);
                if (nidInput.value !== normalized) {
                    nidInput.value = normalized;
                }
                if (normalized.length === 10 && typeof utils.validateNationalId === 'function') {
                    var check = utils.validateNationalId(normalized);
                    setFieldError('yktmvm_national_id', check.valid ? '' : check.error);
                    setFieldValid('yktmvm_national_id', check.valid);
                } else {
                    setFieldError('yktmvm_national_id', '');
                    setFieldValid('yktmvm_national_id', false);
                }
            });

            nidInput.addEventListener('blur', function () {
                var trimmedNid = nidInput.value.trim();
                if (trimmedNid !== '' && typeof utils.validateNationalId === 'function') {
                    var check = utils.validateNationalId(trimmedNid);
                    setFieldError('yktmvm_national_id', check.valid ? '' : check.error);
                    setFieldValid('yktmvm_national_id', check.valid);
                } else {
                    setFieldValid('yktmvm_national_id', false);
                }
            });
        }

        if (phoneInput) {
            phoneInput.addEventListener('input', function () {
                var normalized = normalizeDigits(phoneInput.value).replace(/[^0-9]/g, '').slice(0, 11);
                if (phoneInput.value !== normalized) {
                    phoneInput.value = normalized;
                }
                if (normalized.length === 11 && typeof utils.validateIranianPhone === 'function') {
                    var pCheck = utils.validateIranianPhone(normalized);
                    setFieldError('yktmvm_phone', pCheck.valid ? '' : pCheck.error);
                    setFieldValid('yktmvm_phone', pCheck.valid);
                } else {
                    setFieldError('yktmvm_phone', '');
                    setFieldValid('yktmvm_phone', false);
                }
            });

            phoneInput.addEventListener('blur', function () {
                var trimmedPhone = phoneInput.value.trim();
                if (trimmedPhone !== '' && typeof utils.validateIranianPhone === 'function') {
                    var pCheck = utils.validateIranianPhone(trimmedPhone);
                    if (pCheck.valid) {
                        phoneInput.value = pCheck.normalized;
                    }
                    setFieldError('yktmvm_phone', pCheck.valid ? '' : pCheck.error);
                    setFieldValid('yktmvm_phone', pCheck.valid);
                } else {
                    setFieldValid('yktmvm_phone', false);
                }
            });
        }

        if (fullNameInput) {
            fullNameInput.addEventListener('input', function () {
                setFieldError('yktmvm_full_name', '');
                if (fullNameInput.value.trim().length < 2) {
                    setFieldValid('yktmvm_full_name', false);
                }
            });

            fullNameInput.addEventListener('blur', function () {
                var trimmedName = fullNameInput.value.trim();
                if (trimmedName.length >= 2) {
                    setFieldError('yktmvm_full_name', '');
                    setFieldValid('yktmvm_full_name', true);
                } else if (trimmedName.length > 0) {
                    setFieldError('yktmvm_full_name', i18n.fullNameRequired || 'لطفاً نام و نام خانوادگی خود را وارد کنید.');
                    setFieldValid('yktmvm_full_name', false);
                } else {
                    setFieldValid('yktmvm_full_name', false);
                }
            });
        }

        var requestTypeInputs = form.querySelectorAll('input[name="yktmvm_request_type"]');
        requestTypeInputs.forEach(function (radio) {
            radio.addEventListener('change', function () {
                if (radio.checked) {
                    setFieldError('yktmvm_request_type', '');
                }
            });
        });

        /* ------------------------------------------------------------------
           Client Validation + Transactional AJAX Order Submission
           ------------------------------------------------------------------ */
        function validateFormClientSide() {
            clearAllFieldErrors();
            var firstInvalid = null;

            var nameVal = fullNameInput ? fullNameInput.value.trim() : '';
            if (nameVal.length < 2) {
                setFieldError('yktmvm_full_name', i18n.fullNameRequired || 'لطفاً نام و نام خانوادگی خود را وارد کنید.');
                firstInvalid = firstInvalid || fullNameInput;
            } else {
                setFieldValid('yktmvm_full_name', true);
            }

            if (phoneInput && typeof utils.validateIranianPhone === 'function') {
                var pCheck = utils.validateIranianPhone(phoneInput.value);
                if (!pCheck.valid) {
                    setFieldError('yktmvm_phone', pCheck.error);
                    firstInvalid = firstInvalid || phoneInput;
                } else {
                    phoneInput.value = pCheck.normalized;
                    setFieldValid('yktmvm_phone', true);
                }
            }

            var selectedType = form.querySelector('input[name="yktmvm_request_type"]:checked');
            if (!selectedType) {
                setFieldError('yktmvm_request_type', 'لطفاً نوع درخواست خود را انتخاب کنید.');
                firstInvalid = firstInvalid || form.querySelector('input[name="yktmvm_request_type"]');
            }

            if (nidInput && typeof utils.validateNationalId === 'function') {
                var nCheck = utils.validateNationalId(nidInput.value);
                if (!nCheck.valid) {
                    setFieldError('yktmvm_national_id', nCheck.error);
                    firstInvalid = firstInvalid || nidInput;
                } else {
                    nidInput.value = nCheck.normalized;
                    setFieldValid('yktmvm_national_id', true);
                }
            }

            if (firstInvalid && typeof firstInvalid.focus === 'function') {
                firstInvalid.focus();
                return false;
            }
            return true;
        }

        form.addEventListener('submit', function (ev) {
            if (!cfg.ajaxUrl) {
                return;
            }
            ev.preventDefault();

            if (isSubmitting) {
                return;
            }

            setFormStatus('', '');
            if (!validateFormClientSide()) {
                return;
            }

            isSubmitting = true;
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.setAttribute('aria-busy', 'true');
                (submitLabelEl || submitBtn).textContent = i18n.submitting || 'در حال ثبت نهایی درخواست…';
            }

            var formData = new FormData(form);
            formData.set('action', 'yktmvm_submit_request');

            fetch(cfg.ajaxUrl, {
                method: 'POST',
                credentials: 'same-origin',
                body: formData
            })
                .then(function (res) { return res.json(); })
                .then(function (payload) {
                    var data = (payload && payload.data) ? payload.data : {};

                    if (payload && payload.success && data.order_id) {
                        if (typeof utils.syncCartCount === 'function') {
                            utils.syncCartCount(0);
                        }
                        if (flowWrap) {
                            flowWrap.hidden = true;
                        }
                        if (successOrderEl) {
                            successOrderEl.textContent = 'شماره پیگیری سفارش ووکامرس: #' + String(data.order_number || data.order_id);
                        }
                        if (successMsgEl) {
                            var extra = data.request_type_label ? ('نوع درخواست: ' + String(data.request_type_label) + ' — ') : '';
                            successMsgEl.textContent = extra + String(data.message || '');
                        }
                        if (successBox) {
                            successBox.hidden = false;
                            successBox.scrollIntoView({ behavior: 'smooth', block: 'start' });
                        }
                        return;
                    }

                    // Error path: preserve cart intact and sync fresh idempotency token for retry
                    if (tokenInput && data.next_token) {
                        tokenInput.value = String(data.next_token);
                    }
                    if (data.field_errors && typeof data.field_errors === 'object') {
                        Object.keys(data.field_errors).forEach(function (k) {
                            setFieldError(k, String(data.field_errors[k]));
                        });
                    }
                    setFormStatus(String(data.message || i18n.networkError || 'خطا در ثبت درخواست.'), 'error');
                })
                .catch(function () {
                    setFormStatus(i18n.networkError || 'خطا در برقراری ارتباط با سرور. سبد درخواست شما حفظ شده است.', 'error');
                })
                .finally(function () {
                    isSubmitting = false;
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.removeAttribute('aria-busy');
                        (submitLabelEl || submitBtn).textContent = i18n.submitDefault || 'ثبت نهایی درخواست';
                    }
                });
        });
    }

    document.addEventListener('DOMContentLoaded', initRequestCheckout);
})();
