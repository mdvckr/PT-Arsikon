@php
    $defaultPpnRate = (float) config('tax.default_ppn_rate', 11);
@endphp

<div id="po-ppn-section" class="mt-4 pt-4 flex justify-end" style="border-top:1px solid #e2e8f0;">
    {{-- Ringkasan Pembayaran Purchase Order (Gabungan Perhitungan PPN Per Barang) --}}
    <div style="width:100%; max-width:520px; background:#f8fafc; border:1px solid #cbd5e1; border-radius:8px; padding:16px;">
        <div class="flex items-center justify-between gap-2 mb-3">
            <div class="flex items-center gap-2">
                <x-lucide-calculator class="text-primary" style="width:16px;height:16px;" />
                <h4 style="font-size:14px; font-weight:700; color:#0f172a; margin:0;">Ringkasan Pembayaran Purchase Order</h4>
            </div>
            <span class="text-xs text-muted">Dihitung per barang</span>
        </div>

        <div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:8px; padding:12px 14px;" class="space-y-2">
            <div class="flex justify-between items-center text-sm">
                <span class="text-slate-600">Total Subtotal Seluruh Barang</span>
                <strong id="summary_subtotal" class="text-slate-800">Rp 0</strong>
            </div>
            <div class="flex justify-between items-center text-sm">
                <span class="text-slate-600">Total DPP Barang yang Dikenakan PPN</span>
                <strong id="summary_dpp" class="text-slate-800">Rp 0</strong>
            </div>
            <div class="flex justify-between items-center text-sm">
                <span class="text-slate-600">Tarif PPN yang Digunakan</span>
                <strong id="summary_ppn_rate" class="text-slate-800">0%</strong>
            </div>
            <div class="flex justify-between items-center text-sm">
                <span class="text-slate-600">Total PPN</span>
                <strong id="summary_ppn_amount" class="text-amber-700">Rp 0</strong>
            </div>
            <div class="flex justify-between items-center text-sm">
                <span class="text-slate-600">Total Barang yang Tidak Dikenakan PPN</span>
                <strong id="summary_non_ppn" class="text-slate-700">Rp 0</strong>
            </div>
            <div class="pt-2.5 mt-1 flex justify-between items-center" style="border-top:1.5px solid #cbd5e1;">
                <span style="font-size:14px; font-weight:700; color:#0f172a;">Total Keseluruhan Purchase Order</span>
                <strong id="po-grand-total" style="font-size:17px; font-weight:800; color:#0f766e;">Rp 0</strong>
            </div>
        </div>

        <div id="summary_ppn_note" class="mt-2.5 text-xs text-muted" style="line-height:1.4;">
            Pilih pengaturan PPN di kolom Pajak (PPN) pada masing-masing baris barang.
        </div>
    </div>
</div>

<script>
    const defaultPoPpnRate = {{ json_encode($defaultPpnRate) }};

    function formatRupiahPo(val) {
        return 'Rp ' + Math.round(Number(val) || 0).toLocaleString('id-ID');
    }

    function formatRateDisplayPo(val) {
        const num = Number(val) || 0;
        return Number.isInteger(num) ? String(num) : num.toFixed(2).replace(/\.?0+$/, '');
    }

    function buildPoItemPpnCellHtml(idx, defaultIsPpn = 0, defaultMethod = 'exclude', defaultRate = defaultPoPpnRate) {
        const isPpn = Number(defaultIsPpn) === 1;
        const rate = (defaultRate !== null && defaultRate !== undefined && defaultRate !== '') ? defaultRate : defaultPoPpnRate;
        return `
            <div class="po-item-ppn-cell space-y-1.5" style="min-width: 195px;">
                <select name="items[${idx}][is_ppn]"
                        class="form-control form-control-sm po-item-is-ppn"
                        style="font-size:12px;"
                        onchange="handleItemPpnChange(this)">
                    <option value="0" ${!isPpn ? 'selected' : ''}>Tidak Dikenakan PPN</option>
                    <option value="1" ${isPpn ? 'selected' : ''}>Dikenakan PPN</option>
                </select>

                <div class="po-item-ppn-options space-y-1" style="${isPpn ? '' : 'display:none;'}">
                    <select name="items[${idx}][ppn_method]"
                            class="form-control form-control-sm po-item-ppn-method"
                            style="font-size:11.5px;"
                            onchange="handleItemPpnChange(this)">
                        <option value="exclude" ${defaultMethod === 'exclude' ? 'selected' : ''}>Harga Belum Termasuk PPN</option>
                        <option value="include" ${defaultMethod === 'include' ? 'selected' : ''}>Harga Sudah Termasuk PPN</option>
                    </select>

                    <div class="flex items-center gap-1">
                        <span class="text-xs text-muted" style="white-space:nowrap;">Tarif:</span>
                        <input type="number" step="0.01" min="0" max="100"
                               name="items[${idx}][ppn_rate]"
                               value="${rate}"
                               class="form-control form-control-sm po-item-ppn-rate"
                               style="font-size:12px; padding:3px 6px;"
                               oninput="handleItemPpnChange(this)">
                        <span class="badge badge-secondary" style="font-size:11px; padding:4px 7px;">%</span>
                    </div>

                    <div class="po-item-ppn-preview text-muted" style="font-size:10.5px; line-height:1.35;">
                        DPP: Rp 0 &bull; PPN: Rp 0 &bull; Total: Rp 0
                    </div>
                </div>

                <div class="po-item-nonppn-hint text-muted" style="font-size:10.5px; ${isPpn ? 'display:none;' : ''}">
                    PPN otomatis: <strong>Rp 0</strong>
                </div>
            </div>
        `;
    }

    function calculatePoItemTax(row) {
        const qtyEl = row.querySelector('.po-qty');
        const priceEl = row.querySelector('.po-price');
        const qty = parseFloat(qtyEl && qtyEl.value) || 0;
        const price = parseFloat(priceEl && priceEl.value) || 0;
        const subtotal = Math.round(qty * price * 100) / 100;

        const isPpnEl = row.querySelector('.po-item-is-ppn');
        const methodEl = row.querySelector('.po-item-ppn-method');
        const rateEl = row.querySelector('.po-item-ppn-rate');

        const isPpn = isPpnEl ? (isPpnEl.value === '1') : false;
        const method = isPpn && methodEl ? methodEl.value : 'none';

        let rate = rateEl ? parseFloat(rateEl.value) : defaultPoPpnRate;
        if (isNaN(rate) || rate < 0) rate = 0;
        if (rate > 100) rate = 100;

        let dpp = 0;
        let ppn = 0;
        let total = subtotal;

        if (isPpn && method === 'exclude') {
            dpp = subtotal;
            ppn = rate > 0 ? Math.round(dpp * (rate / 100)) : 0;
            total = subtotal + ppn;
        } else if (isPpn && method === 'include') {
            total = subtotal;
            dpp = rate > 0 ? Math.round(subtotal / (1 + (rate / 100))) : subtotal;
            ppn = subtotal - dpp;
        } else {
            rate = 0;
            dpp = 0;
            ppn = 0;
            total = subtotal;
        }

        const optWrap = row.querySelector('.po-item-ppn-options');
        const nonPpnHint = row.querySelector('.po-item-nonppn-hint');
        const previewEl = row.querySelector('.po-item-ppn-preview');

        if (optWrap) optWrap.style.display = isPpn ? '' : 'none';
        if (nonPpnHint) nonPpnHint.style.display = isPpn ? 'none' : '';
        if (previewEl) {
            previewEl.innerHTML = 'DPP: ' + formatRupiahPo(dpp) +
                ' &bull; PPN: <strong style="color:#b45309;">' + formatRupiahPo(ppn) + '</strong>' +
                '<br>Total Item: <strong style="color:#0f766e;">' + formatRupiahPo(total) + '</strong>';
        }

        return {
            subtotal: subtotal,
            isPpn: isPpn,
            method: method,
            rate: rate,
            dpp: dpp,
            ppn: ppn,
            total: total
        };
    }

    function calculatePoTaxSummary() {
        let subtotalAll = 0;
        let dppTaxable = 0;
        let ppnTotal = 0;
        let nonPpnTotal = 0;
        let grandTotal = 0;
        const activeRates = [];
        let taxedCount = 0;
        let nonTaxedCount = 0;

        document.querySelectorAll('.po-item-row').forEach(function (row) {
            const itemTax = calculatePoItemTax(row);
            subtotalAll += itemTax.subtotal;
            grandTotal += itemTax.total;

            if (itemTax.isPpn) {
                taxedCount++;
                dppTaxable += itemTax.dpp;
                ppnTotal += itemTax.ppn;
                activeRates.push(formatRateDisplayPo(itemTax.rate) + '%');
            } else {
                nonTaxedCount++;
                nonPpnTotal += itemTax.subtotal;
            }
        });

        const uniqueRates = [...new Set(activeRates)];
        const rateLabel = uniqueRates.length > 0 ? uniqueRates.join(', ') : '0%';

        return {
            subtotalAll: Math.round(subtotalAll * 100) / 100,
            dppTaxable: Math.round(dppTaxable * 100) / 100,
            ppnTotal: Math.round(ppnTotal * 100) / 100,
            nonPpnTotal: Math.round(nonPpnTotal * 100) / 100,
            grandTotal: Math.round(grandTotal * 100) / 100,
            rateLabel: rateLabel,
            taxedCount: taxedCount,
            nonTaxedCount: nonTaxedCount
        };
    }

    function handleItemPpnChange(el) {
        if (el) {
            const row = el.closest('tr');
            if (row && el.classList.contains('po-item-is-ppn') && el.value === '1') {
                const rateInput = row.querySelector('.po-item-ppn-rate');
                if (rateInput && (rateInput.value === '' || parseFloat(rateInput.value) === 0)) {
                    rateInput.value = defaultPoPpnRate;
                }
            }
        }
        updatePoTaxAndDebtSummary();
    }

    function updatePoTaxAndDebtSummary() {
        const summary = calculatePoTaxSummary();

        const elSub = document.getElementById('summary_subtotal');
        const elDpp = document.getElementById('summary_dpp');
        const elRate = document.getElementById('summary_ppn_rate');
        const elPpn = document.getElementById('summary_ppn_amount');
        const elNonPpn = document.getElementById('summary_non_ppn');
        const elTotal = document.getElementById('po-grand-total');
        const elNote = document.getElementById('summary_ppn_note');

        if (elSub) elSub.textContent = formatRupiahPo(summary.subtotalAll);
        if (elDpp) elDpp.textContent = formatRupiahPo(summary.dppTaxable);
        if (elRate) elRate.textContent = summary.rateLabel;
        if (elPpn) elPpn.textContent = formatRupiahPo(summary.ppnTotal);
        if (elNonPpn) elNonPpn.textContent = formatRupiahPo(summary.nonPpnTotal);
        if (elTotal) elTotal.textContent = formatRupiahPo(summary.grandTotal);

        if (elNote) {
            if (summary.taxedCount > 0 && summary.nonTaxedCount > 0) {
                elNote.textContent = summary.taxedCount + ' item dikenakan PPN (DPP ' + formatRupiahPo(summary.dppTaxable) + ') dan ' + summary.nonTaxedCount + ' item tidak dikenakan PPN (' + formatRupiahPo(summary.nonPpnTotal) + ').';
            } else if (summary.taxedCount > 0) {
                elNote.textContent = 'Seluruh item dikenakan PPN (' + summary.rateLabel + ').';
            } else {
                elNote.textContent = 'Tidak ada item yang dikenakan PPN. Total PPN otomatis Rp 0.';
            }
        }

        // Update Estimasi Utang ke Supplier pada section Ketentuan Pembayaran
        const sel = document.getElementById('payment_condition');
        const dpInput = document.getElementById('po_dp_amount');
        const condition = sel ? sel.value : 'unpaid';
        const dp = (condition === 'dp') ? (parseFloat(dpInput && dpInput.value) || 0) : 0;
        const debt = (condition === 'paid') ? 0 : Math.max(0, summary.grandTotal - dp);
        const debtEl = document.getElementById('po_debt_preview');
        if (debtEl) debtEl.textContent = formatRupiahPo(debt);
    }

    document.addEventListener('DOMContentLoaded', function () {
        updatePoTaxAndDebtSummary();
    });
</script>
