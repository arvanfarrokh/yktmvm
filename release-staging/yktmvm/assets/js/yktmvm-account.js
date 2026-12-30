/**
 * FOWNIX 501 — Branded Customer Account Profile Controller (`yktmvm-account.js`).
 *
 * Delegates authenticated profile updates cleanly to `yktmvm_account_update_profile` AJAX.
 */
(function () {
    'use strict';

    var cfg = window.YktmvmConfig || {};
    var i18n = cfg.i18n || {};
    var utils = window.YktmvmUtils || {};

    function initAccountProfile() {
        var form = document.querySelector('[data-yktmvm-account-profile-form]');
        if (!form || !cfg.ajaxUrl) {
            return;
        }

        var statusBox = form.querySelector('[data-yktmvm-account-status]');
        var submitBtn = form.querySelector('[data-yktmvm-account-submit]');
        var phoneInput = form.querySelector('[data-yktmvm-account-field="phone"]');
        var isSaving = false;

        function setStatus(message, type) {
            if (!statusBox) {
                return;
            }
            statusBox.className = 'yktmvm-notice';
            if (!message) {
                statusBox.textContent = '';
                statusBox.hidden = true;
                return;
            }
            if (type === 'success') {
                statusBox.classList.add('yktmvm-notice--success');
            } else if (type === 'error') {
                statusBox.classList.add('yktmvm-notice--error');
            }
            statusBox.textContent = message;
            statusBox.hidden = false;
        }

        function setFieldError(key, msg) {
            var errEl = form.querySelector('[data-yktmvm-account-error="' + key + '"]');
            var inp = form.querySelector('[data-yktmvm-account-field="' + key + '"]');
            if (errEl) {
                errEl.textContent = msg || '';
                errEl.hidden = !msg;
            }
            if (inp) {
                if (msg) {
                    inp.setAttribute('aria-invalid', 'true');
                } else {
                    inp.removeAttribute('aria-invalid');
                }
            }
        }

        if (phoneInput && typeof utils.normalizeDigits === 'function') {
            phoneInput.addEventListener('input', function () {
                var clean = utils.normalizeDigits(phoneInput.value).replace(/[^0-9]/g, '').slice(0, 11);
                if (phoneInput.value !== clean) {
                    phoneInput.value = clean;
                }
                setFieldError('phone', '');
            });
        }

        form.addEventListener('submit', function (ev) {
            ev.preventDefault();
            if (isSaving) {
                return;
            }

            ['first_name', 'last_name', 'phone'].forEach(function (k) { setFieldError(k, ''); });
            setStatus('', '');

            isSaving = true;
            var defaultLabel = submitBtn ? submitBtn.textContent : '';
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.setAttribute('aria-busy', 'true');
            }

            var body = new FormData(form);
            body.append('action', 'yktmvm_account_update_profile');
            body.append('nonce', String(cfg.accountNonce || ''));

            fetch(cfg.ajaxUrl, {
                method: 'POST',
                credentials: 'same-origin',
                body: body
            })
                .then(function (res) { return res.json(); })
                .then(function (payload) {
                    var data = (payload && payload.data) ? payload.data : {};
                    if (payload && payload.success) {
                        setStatus(String(data.message || 'اطلاعات ذخیره شد.'), 'success');
                        return;
                    }
                    if (data.field_errors && typeof data.field_errors === 'object') {
                        Object.keys(data.field_errors).forEach(function (k) {
                            setFieldError(k, String(data.field_errors[k]));
                        });
                    }
                    setStatus(String(data.message || i18n.networkError || 'خطا در ذخیره اطلاعات.'), 'error');
                })
                .catch(function () {
                    setStatus(i18n.networkError || 'خطا در برقراری ارتباط با سرور.', 'error');
                })
                .finally(function () {
                    isSaving = false;
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.removeAttribute('aria-busy');
                        submitBtn.textContent = defaultLabel;
                    }
                });
        });
    }

    document.addEventListener('DOMContentLoaded', initAccountProfile);
})();
