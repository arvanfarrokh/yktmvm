/**
 * FOWNIX 501 Core — Vehicle Installment Calculator Controller (`car-calculator.js`).
 *
 * Vanilla JavaScript controller powering both catalog (`[yktmvm_car_calculator]`) and
 * single-product (`[yktmvm_car_single_calculator]`) installment calculators.
 * Scoped per calculator instance; enqueued only on pages rendering a calculator shortcode.
 */
(function () {
    'use strict';

    function formatNumber(value) {
        return Number(value).toLocaleString('fa-IR', {
            maximumFractionDigits: 0,
            minimumFractionDigits: 0
        });
    }

    function populateDownPaymentOptions(selectEl, minPercent, maxPercent, stepPercent) {
        if (!selectEl) {
            return;
        }
        var currentVal = selectEl.value;
        selectEl.textContent = '';

        var step = Math.max(1, stepPercent || 5);
        for (var val = minPercent; val <= maxPercent; val += step) {
            var opt = document.createElement('option');
            opt.value = String(val);
            opt.textContent = val + '%';
            selectEl.appendChild(opt);
        }

        if (currentVal && selectEl.querySelector('option[value="' + currentVal + '"]')) {
            selectEl.value = currentVal;
        }
    }

    function initCalculator(form) {
        if (form.dataset.yktmvmCalcReady === '1') {
            return;
        }
        form.dataset.yktmvmCalcReady = '1';

        var mode = form.getAttribute('data-yktmvm-car-calculator') || 'single';
        var productSelect = form.querySelector('[data-yktmvm-calc-input="product"]');
        var dpEl = form.querySelector('[data-yktmvm-calc-input="down-payment"]');
        var termEl = form.querySelector('[data-yktmvm-calc-input="payment-term"]');
        var intervalEl = form.querySelector('[data-yktmvm-calc-input="installment-interval"]');

        var outPrice = form.querySelector('[data-yktmvm-calc-out="car-price"]');
        var outDownPayment = form.querySelector('[data-yktmvm-calc-out="down-payment"]');
        var outLoan = form.querySelector('[data-yktmvm-calc-out="loan"]');
        var outInstallment = form.querySelector('[data-yktmvm-calc-out="installment"]');
        var outPlans = form.querySelector('[data-yktmvm-calc-out="purchase-plans"]');

        var minPercent = parseInt(form.dataset.minPercent || '50', 10);
        var maxPercent = parseInt(form.dataset.maxPercent || '80', 10);
        var stepPercent = parseInt(form.dataset.stepPercent || '5', 10);
        var annualRate = parseFloat(form.dataset.annualRate || '23');

        if (isNaN(minPercent) || minPercent < 1) {
            minPercent = 50;
        }
        if (isNaN(maxPercent) || maxPercent < minPercent) {
            maxPercent = Math.max(minPercent, 80);
        }
        if (isNaN(stepPercent) || stepPercent < 1) {
            stepPercent = 5;
        }
        if (isNaN(annualRate) || annualRate < 0) {
            annualRate = 23;
        }

        function calculate() {
            var price = parseFloat(form.dataset.price || '0');
            var dpPercent = dpEl ? parseFloat(dpEl.value || '0') : 0;
            var months = termEl ? parseInt(termEl.value || '1', 10) : 1;
            var interval = Math.max(intervalEl ? parseInt(intervalEl.value || '1', 10) : 1, 1);

            if (!price || !dpPercent || !months || !interval) {
                return;
            }

            var dpAmount = (price * dpPercent) / 100;
            var loanAmount = price - dpAmount;

            var r = (annualRate / 12 / 100) * interval;
            var n = months / interval;
            var installment = 0;

            if (r > 0 && n > 0) {
                var factor = Math.pow(1 + r, n);
                installment = (loanAmount * r * factor) / (factor - 1);
            } else if (n > 0) {
                installment = loanAmount / n;
            }

            if (outPrice) {
                outPrice.textContent = formatNumber(price);
            }
            if (outDownPayment) {
                outDownPayment.textContent = formatNumber(dpAmount);
            }
            if (outLoan) {
                outLoan.textContent = formatNumber(loanAmount);
            }
            if (outInstallment) {
                outInstallment.textContent = formatNumber(installment);
            }
        }

        [dpEl, termEl, intervalEl].forEach(function (el) {
            if (el) {
                el.addEventListener('change', calculate);
            }
        });

        if (mode === 'catalog' && productSelect) {
            var products = [];
            try {
                var parsed = JSON.parse(form.dataset.products || '[]');
                if (Array.isArray(parsed)) {
                    products = parsed;
                }
            } catch (e) {
                products = [];
            }

            productSelect.textContent = '';
            products.forEach(function (prod, index) {
                var opt = document.createElement('option');
                opt.value = String(index);
                opt.textContent = prod && prod.name ? String(prod.name) : '';
                productSelect.appendChild(opt);
            });

            function selectProduct(index) {
                var prod = products[index];
                if (!prod) {
                    return;
                }

                form.dataset.price = String(prod.price || 0);
                if (outPlans) {
                    outPlans.textContent = prod.purchase_plans ? String(prod.purchase_plans) : '-';
                }

                populateDownPaymentOptions(dpEl, minPercent, maxPercent, stepPercent);
                calculate();
            }

            productSelect.addEventListener('change', function () {
                selectProduct(parseInt(productSelect.value, 10));
            });

            if (products.length > 0) {
                productSelect.value = '0';
                selectProduct(0);
            }
        } else {
            populateDownPaymentOptions(dpEl, minPercent, maxPercent, stepPercent);
            calculate();
        }
    }

    function initAllCalculators() {
        var forms = document.querySelectorAll('[data-yktmvm-car-calculator]');
        forms.forEach(initCalculator);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAllCalculators);
    } else {
        initAllCalculators();
    }
})();
