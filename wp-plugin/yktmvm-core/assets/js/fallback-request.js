/**
 * FOWNIX 501 Core — Fallback National ID & Phone Persian Digit Normalizer (`fallback-request.js`).
 */
(function () {
    'use strict';

    function toAsciiDigits(value) {
        var fa = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        var ar = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
        var out = String(value || '');
        for (var i = 0; i < 10; i++) {
            out = out.split(fa[i]).join(String(i));
            out = out.split(ar[i]).join(String(i));
        }
        return out;
    }

    document.addEventListener('DOMContentLoaded', function () {
        var nid = document.querySelector('[data-yktmvm-fb-nid]');
        if (nid) {
            nid.addEventListener('input', function () {
                var clean = toAsciiDigits(nid.value).replace(/[^0-9]/g, '').slice(0, 10);
                if (nid.value !== clean) {
                    nid.value = clean;
                }
            });
        }
    });
})();
