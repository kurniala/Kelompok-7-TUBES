(function () {
    'use strict';

    // 1. Mobile sidebar drawer toggle
    var toggleBtn = document.getElementById('sidebarToggle');
    var sidebar = document.getElementById('appSidebar');
    if (toggleBtn && sidebar) {
        toggleBtn.addEventListener('click', function () {
            sidebar.classList.toggle('is-open');
        });
        document.addEventListener('click', function (e) {
            if (
                sidebar.classList.contains('is-open') &&
                !sidebar.contains(e.target) &&
                !toggleBtn.contains(e.target)
            ) {
                sidebar.classList.remove('is-open');
            }
        });
    }

    // 2. Global [data-print] & [data-confirm]
    document.addEventListener('click', function (e) {
        var printBtn = e.target.closest('[data-print]');
        if (printBtn) {
            e.preventDefault();
            window.print();
            return;
        }

        var confirmEl = e.target.closest('[data-confirm]');
        if (confirmEl) {
            var msg = confirmEl.getAttribute('data-confirm') || 'Apakah Anda yakin melanjutkan tindakan ini?';
            if (!window.confirm(msg)) {
                e.preventDefault();
            }
        }
    });

    // 3. Helper Format Rupiah
    function formatFullIdr(val) {
        var num = Math.round(Number(val) || 0);
        var sign = num < 0 ? '-Rp' : 'Rp';
        return sign + Math.abs(num).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }

    function formatCompactIdr(val) {
        var num = Number(val) || 0;
        if (num === 0) return '0';
        if (num >= 1000000) {
            return (num / 1000000).toFixed(1).replace(/\.0$/, '') + 'jt';
        }
        if (num >= 1000) {
            return Math.round(num / 1000) + 'rb';
        }
        return String(num);
    }

    // 4. Transaksi Form Calculator & Row Manager (#trx-form)
    function initTrxForm() {
        var form = document.getElementById('trx-form');
        if (!form) return;

        var itemsWrap = document.getElementById('items');
        var rowTpl = document.getElementById('row-tpl');
        var addRowBtn = form.querySelector('[data-add-row]');
        var ubahMinBtn = form.querySelector('[data-ubah-min]');

        var outQty = form.querySelector('[data-out-qty]');
        var outTotal = form.querySelector('[data-out-total]');
        var outGrand = form.querySelector('[data-out-grand]');
        var outSisa = form.querySelector('[data-out-sisa]');
        var antarInput = form.querySelector('[data-antar]');
        var dpInput = form.querySelector('[data-dp]');
        var labelTgl = form.querySelector('[data-label-tgl]');
        var ruleQtyEl = form.querySelector('[data-rule-qty]');
        var ruleDpEl = form.querySelector('[data-rule-dp]');

        var trashSvg =
            '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">' +
            '<polyline points="3 6 5 6 21 6"/>' +
            '<path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>' +
            '<path d="M10 11v6M14 11v6"/>' +
            '<path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/>' +
            '</svg>';

        function ensureTrashIcons() {
            var delBtns = form.querySelectorAll('[data-del-row]');
            for (var i = 0; i < delBtns.length; i++) {
                if (!delBtns[i].querySelector('svg')) {
                    delBtns[i].innerHTML = trashSvg;
                }
            }
        }

        function getSelectedTipe() {
            var checked = form.querySelector('input[name="tipe_transaksi"]:checked');
            return checked ? checked.value : 'Harian';
        }

        function syncModeVisibility() {
            var isPo = getSelectedTipe() === 'PO';
            var poEls = form.querySelectorAll('.po-only');
            var harianEls = form.querySelectorAll('.harian-only');

            for (var i = 0; i < poEls.length; i++) {
                poEls[i].style.display = isPo ? '' : 'none';
            }
            for (var j = 0; j < harianEls.length; j++) {
                harianEls[j].style.display = isPo ? 'none' : '';
            }
            if (labelTgl) {
                labelTgl.textContent = isPo ? 'Tanggal ambil' : 'Tanggal';
            }
        }

        function recalc() {
            var isPo = getSelectedTipe() === 'PO';
            var minQty = parseInt(form.getAttribute('data-min-qty') || '30', 10) || 30;
            var dpThreshold = parseInt(form.getAttribute('data-dp-threshold') || '200000', 10) || 200000;

            var totalQty = 0;
            var totalKue = 0;

            var rows = itemsWrap ? itemsWrap.querySelectorAll('[data-row]') : [];
            for (var i = 0; i < rows.length; i++) {
                var row = rows[i];
                var sel = row.querySelector('[data-menu]');
                var qtyIn = row.querySelector('[data-qty]');
                var subOut = row.querySelector('[data-sub]');

                var harga = 0;
                if (sel && sel.selectedIndex >= 0) {
                    var opt = sel.options[sel.selectedIndex];
                    harga = parseInt(opt.getAttribute('data-harga') || '0', 10) || 0;
                }
                var qty = qtyIn ? Math.max(0, parseInt(qtyIn.value || '0', 10) || 0) : 0;
                var sub = harga * qty;

                if (harga > 0 && qty > 0) {
                    totalQty += qty;
                    totalKue += sub;
                }
                if (subOut) {
                    subOut.textContent = formatFullIdr(sub);
                }
            }

            var antar = isPo && antarInput ? Math.max(0, parseInt(antarInput.value || '0', 10) || 0) : 0;
            var grandTotal = totalKue + antar;
            var dp = isPo && dpInput ? Math.max(0, parseInt(dpInput.value || '0', 10) || 0) : 0;
            var sisa = isPo ? Math.max(0, grandTotal - dp) : 0;

            if (outQty) outQty.textContent = totalQty + ' pcs';
            if (outTotal) outTotal.textContent = formatFullIdr(totalKue);
            if (outGrand) outGrand.textContent = formatFullIdr(grandTotal);
            if (outSisa) outSisa.textContent = formatFullIdr(sisa);

            if (ruleQtyEl) {
                if (totalQty >= minQty) {
                    ruleQtyEl.classList.add('is-ok');
                } else {
                    ruleQtyEl.classList.remove('is-ok');
                }
            }
            if (ruleDpEl) {
                if (grandTotal <= dpThreshold || dp > 0) {
                    ruleDpEl.classList.add('is-ok');
                } else {
                    ruleDpEl.classList.remove('is-ok');
                }
            }
        }

        if (addRowBtn && itemsWrap && rowTpl) {
            addRowBtn.addEventListener('click', function () {
                var clone = rowTpl.content.cloneNode(true);
                itemsWrap.appendChild(clone);
                ensureTrashIcons();
                recalc();
            });
        }

        if (itemsWrap) {
            itemsWrap.addEventListener('click', function (e) {
                var delBtn = e.target.closest('[data-del-row]');
                if (!delBtn) return;

                var allRows = itemsWrap.querySelectorAll('[data-row]');
                var targetRow = delBtn.closest('[data-row]');
                if (!targetRow) return;

                if (allRows.length > 1) {
                    targetRow.remove();
                } else {
                    var sel = targetRow.querySelector('[data-menu]');
                    var qtyIn = targetRow.querySelector('[data-qty]');
                    if (sel) sel.value = '';
                    if (qtyIn) qtyIn.value = '1';
                }
                recalc();
            });

            itemsWrap.addEventListener('change', recalc);
            itemsWrap.addEventListener('input', recalc);
        }

        var radios = form.querySelectorAll('input[name="tipe_transaksi"]');
        for (var r = 0; r < radios.length; r++) {
            radios[r].addEventListener('change', function () {
                syncModeVisibility();
                recalc();
            });
        }

        if (antarInput) antarInput.addEventListener('input', recalc);
        if (dpInput) dpInput.addEventListener('input', recalc);

        if (ubahMinBtn) {
            ubahMinBtn.addEventListener('click', function () {
                var currMin = form.getAttribute('data-min-qty') || '30';
                var nextVal = window.prompt('Masukkan minimal jumlah pesanan PO (pcs):', currMin);
                if (nextVal === null) return;
                var parsed = parseInt(nextVal, 10);
                if (!isNaN(parsed) && parsed >= 1) {
                    form.setAttribute('data-min-qty', String(parsed));
                    var hiddenMin = form.querySelector('input[name="po_min_baru"]');
                    if (hiddenMin) hiddenMin.value = String(parsed);
                    if (ruleQtyEl && ruleQtyEl.firstChild) {
                        ruleQtyEl.firstChild.nodeValue = 'PO minimal ' + parsed + ' pcs ';
                    }
                    recalc();
                }
            });
        }

        ensureTrashIcons();
        syncModeVisibility();
        recalc();
    }

    // 5. Smooth Dual-Curve Cashflow Chart
    function drawSmoothLine(ctx, pts) {
        if (!pts.length) return;
        ctx.moveTo(pts[0].x, pts[0].y);
        if (pts.length === 1) return;
        for (var i = 0; i < pts.length - 1; i++) {
            var curr = pts[i];
            var next = pts[i + 1];
            var midX = (curr.x + next.x) / 2;
            ctx.bezierCurveTo(midX, curr.y, midX, next.y, next.x, next.y);
        }
    }

    function renderCashflowChart() {
        var canvas = document.getElementById('cashflowChart');
        if (!canvas) return;

        var raw = canvas.getAttribute('data-chart');
        var payload = { labels: [], pemasukan: [], pengeluaran: [] };
        try {
            if (raw) payload = JSON.parse(raw);
        } catch (err) {
            return;
        }

        var labels = Array.isArray(payload.labels) ? payload.labels : [];
        var income = Array.isArray(payload.pemasukan) ? payload.pemasukan.map(Number) : [];
        var expense = Array.isArray(payload.pengeluaran) ? payload.pengeluaran.map(Number) : [];
        if (!labels.length) return;

        var dpr = window.devicePixelRatio || 1;
        var parent = canvas.parentElement;
        var cssWidth = parent ? parent.clientWidth : 640;
        var cssHeight = 235;

        canvas.width = Math.max(300, cssWidth) * dpr;
        canvas.height = cssHeight * dpr;
        canvas.style.width = cssWidth + 'px';
        canvas.style.height = cssHeight + 'px';

        var ctx = canvas.getContext('2d');
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        ctx.clearRect(0, 0, cssWidth, cssHeight);

        var padLeft = 48;
        var padRight = 18;
        var padTop = 18;
        var padBottom = 30;
        var plotW = cssWidth - padLeft - padRight;
        var plotH = cssHeight - padTop - padBottom;

        var maxVal = 0;
        for (var i = 0; i < income.length; i++) {
            if (income[i] > maxVal) maxVal = income[i];
        }
        for (var j = 0; j < expense.length; j++) {
            if (expense[j] > maxVal) maxVal = expense[j];
        }
        if (maxVal <= 0) {
            maxVal = 100000;
        } else {
            var stepBase = Math.pow(10, Math.floor(Math.log10(maxVal)));
            maxVal = Math.ceil((maxVal * 1.15) / stepBase) * stepBase;
        }

        var gridSteps = 4;
        ctx.font = '500 11px Inter, -apple-system, sans-serif';
        ctx.textAlign = 'right';
        ctx.textBaseline = 'middle';

        for (var g = 0; g <= gridSteps; g++) {
            var ratio = g / gridSteps;
            var y = padTop + plotH - ratio * plotH;
            var tickVal = maxVal * ratio;

            ctx.strokeStyle = '#efe8da';
            ctx.lineWidth = 1;
            ctx.beginPath();
            ctx.moveTo(padLeft, y);
            ctx.lineTo(padLeft + plotW, y);
            ctx.stroke();

            ctx.fillStyle = '#9c8f80';
            ctx.fillText(formatCompactIdr(tickVal), padLeft - 8, y);
        }

        var count = labels.length;
        var stepX = count > 1 ? plotW / (count - 1) : 0;

        var incomePts = [];
        var expensePts = [];
        for (var k = 0; k < count; k++) {
            var x = count > 1 ? padLeft + k * stepX : padLeft + plotW / 2;
            var yInc = padTop + plotH - ((income[k] || 0) / maxVal) * plotH;
            var yExp = padTop + plotH - ((expense[k] || 0) / maxVal) * plotH;
            incomePts.push({ x: x, y: yInc });
            expensePts.push({ x: x, y: yExp });
        }

        var incGrad = ctx.createLinearGradient(0, padTop, 0, padTop + plotH);
        incGrad.addColorStop(0, 'rgba(217, 119, 6, 0.18)');
        incGrad.addColorStop(1, 'rgba(217, 119, 6, 0.0)');

        ctx.beginPath();
        drawSmoothLine(ctx, incomePts);
        ctx.lineTo(incomePts[incomePts.length - 1].x, padTop + plotH);
        ctx.lineTo(incomePts[0].x, padTop + plotH);
        ctx.closePath();
        ctx.fillStyle = incGrad;
        ctx.fill();

        ctx.beginPath();
        drawSmoothLine(ctx, expensePts);
        ctx.strokeStyle = '#c4b59b';
        ctx.lineWidth = 2.2;
        ctx.stroke();

        ctx.beginPath();
        drawSmoothLine(ctx, incomePts);
        ctx.strokeStyle = '#d97706';
        ctx.lineWidth = 2.6;
        ctx.stroke();

        var lastInc = incomePts[incomePts.length - 1];
        if (lastInc) {
            ctx.beginPath();
            ctx.arc(lastInc.x, lastInc.y, 4, 0, Math.PI * 2);
            ctx.fillStyle = '#d97706';
            ctx.fill();
            ctx.strokeStyle = '#ffffff';
            ctx.lineWidth = 1.5;
            ctx.stroke();
        }

        ctx.textAlign = 'center';
        ctx.textBaseline = 'top';
        ctx.fillStyle = '#9c8f80';
        var labelInterval = count > 10 ? 2 : 1;
        for (var m = 0; m < count; m++) {
            if (m % labelInterval === 0 || m === count - 1) {
                ctx.fillText(labels[m], incomePts[m].x, padTop + plotH + 10);
            }
        }
    }

    window.addEventListener('DOMContentLoaded', function () {
        initTrxForm();
        renderCashflowChart();
    });
    window.addEventListener('resize', renderCashflowChart);
})();