@php
    $defaultPpnRate = (float) config('tax.default_ppn_rate', 11);
    $itemModel = $poItem ?? null;

    $rawOldIsPpn = old("items.{$idx}.is_ppn");
    if ($rawOldIsPpn !== null) {
        $isPpn = filter_var($rawOldIsPpn, FILTER_VALIDATE_BOOLEAN);
    } elseif ($itemModel) {
        $isPpn = (bool) ($itemModel->is_ppn ?? false) && ($itemModel->ppn_method ?? 'none') !== 'none';
    } else {
        $isPpn = false;
    }

    $rawMethod = old("items.{$idx}.ppn_method", $itemModel?->ppn_method ?? 'exclude');
    $method = in_array($rawMethod, ['exclude', 'include'], true) ? $rawMethod : 'exclude';

    $rawRate = old("items.{$idx}.ppn_rate");
    if ($rawRate !== null && $rawRate !== '') {
        $rate = (float) $rawRate;
    } elseif ($itemModel && $isPpn) {
        $rate = (float) ($itemModel->ppn_rate ?? $defaultPpnRate);
    } else {
        $rate = $defaultPpnRate;
    }
@endphp

<div class="po-item-ppn-cell space-y-1.5" style="min-width: 195px;">
    <select name="items[{{ $idx }}][is_ppn]"
            class="form-control form-control-sm po-item-is-ppn"
            style="font-size:12px;"
            onchange="handleItemPpnChange(this)">
        <option value="0" {{ !$isPpn ? 'selected' : '' }}>Tidak Dikenakan PPN</option>
        <option value="1" {{ $isPpn ? 'selected' : '' }}>Dikenakan PPN</option>
    </select>

    <div class="po-item-ppn-options space-y-1" style="{{ $isPpn ? '' : 'display:none;' }}">
        <select name="items[{{ $idx }}][ppn_method]"
                class="form-control form-control-sm po-item-ppn-method"
                style="font-size:11.5px;"
                onchange="handleItemPpnChange(this)">
            <option value="exclude" {{ $method === 'exclude' ? 'selected' : '' }}>Harga Belum Termasuk PPN</option>
            <option value="include" {{ $method === 'include' ? 'selected' : '' }}>Harga Sudah Termasuk PPN</option>
        </select>

        <div class="flex items-center gap-1">
            <span class="text-xs text-muted" style="white-space:nowrap;">Tarif:</span>
            <input type="number" step="0.01" min="0" max="100"
                   name="items[{{ $idx }}][ppn_rate]"
                   value="{{ $rate }}"
                   class="form-control form-control-sm po-item-ppn-rate"
                   style="font-size:12px; padding:3px 6px;"
                   oninput="handleItemPpnChange(this)">
            <span class="badge badge-secondary" style="font-size:11px; padding:4px 7px;">%</span>
        </div>

        <div class="po-item-ppn-preview text-muted" style="font-size:10.5px; line-height:1.35;">
            DPP: Rp 0 &bull; PPN: Rp 0 &bull; Total: Rp 0
        </div>
    </div>

    <div class="po-item-nonppn-hint text-muted" style="font-size:10.5px; {{ $isPpn ? 'display:none;' : '' }}">
        PPN otomatis: <strong>Rp 0</strong>
    </div>
</div>
