<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Purchase Order Lapangan — {{ $materialRequest->request_number }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; }

        @page {
            size: A4 portrait;
            margin: 8mm 10mm;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 11.5px;
            font-weight: bold;
            background: #f8fafc;
            color: #000;
            padding: 0;
            margin: 0;
        }

        .mr-sheet {
            background: #ffffff;
            width: 210mm;
            max-width: calc(100% - 24px);
            min-height: 277mm;
            margin: 56px auto 30px auto;
            padding: 10mm;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.06);
        }

        /* ── HEADER ─────────────────────────────── */
        .doc-header {
            display: flex;
            align-items: stretch;
            border: 2px solid #f5a623;
            margin-bottom: 0;
        }

        .header-logo-box {
            width: 110px;
            min-width: 110px;
            border-right: 2px solid #f5a623;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 8px;
            background: #fff;
        }

        .header-logo-box img {
            max-width: 80px;
            max-height: 70px;
            object-fit: contain;
        }

        .header-logo-box .company-name {
            font-size: 7.5px;
            text-align: center;
            color: #111827;
            font-weight: bold;
            margin-top: 4px;
            line-height: 1.3;
        }

        .header-main {
            flex: 1;
            display: flex;
            flex-direction: column;
        }

        .doc-title-bar {
            background: #f5a623;
            color: #ffffff;
            text-align: center;
            font-size: 16px;
            font-weight: 900;
            letter-spacing: 1.5px;
            padding: 8px 10px;
            text-transform: uppercase;
            border-bottom: 1.5px solid #f5a623;
        }

        .header-fields {
            display: flex;
            padding: 8px 12px;
            gap: 10px;
            flex: 1;
            align-items: center;
        }

        .hf-left { flex: 1; min-width: 0; }
        .hf-right { min-width: 205px; }

        .hf-row {
            display: flex;
            align-items: center;
            margin-bottom: 5px;
            font-size: 11.5px;
        }
        .hf-row:last-child { margin-bottom: 0; }

        .hf-label {
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            min-width: 68px;
            font-size: 11px;
        }

        .hf-colon { margin: 0 6px; font-weight: bold; }

        .hf-val {
            border-bottom: 1px solid #f5a623;
            min-width: 140px;
            flex: 1;
            padding-bottom: 1px;
            font-weight: bold;
            color: #000;
        }

        .hf-row-r {
            display: flex;
            align-items: center;
            margin-bottom: 5px;
            justify-content: flex-end;
        }
        .hf-row-r:last-child { margin-bottom: 0; }

        .hf-val-r {
            border-bottom: 1px solid #f5a623;
            min-width: 120px;
            padding-left: 6px;
            padding-bottom: 1px;
            font-weight: bold;
            color: #000;
        }

        .doc-number {
            font-size: 15px;
            font-weight: 900;
            color: #000;
        }

        /* ── TABLE ──────────────────────────────── */
        .item-table {
            width: 100%;
            border-collapse: collapse;
            border: 2px solid #f5a623;
            border-top: none;
        }

        .item-table th {
            background: #fff;
            color: #000;
            text-align: center;
            font-size: 10.5px;
            font-weight: 800;
            text-transform: uppercase;
            padding: 5px 6px;
            border: 1px solid #f5a623;
            vertical-align: middle;
        }

        .item-table .th-sub {
            background: #fffaf0;
            color: #000;
            font-size: 10px;
            font-weight: 800;
            padding: 4px 6px;
        }

        .item-table td {
            border: 1px solid #f5a623;
            padding: 5px 7px;
            vertical-align: middle;
            font-size: 11px;
            color: #000;
            font-weight: bold;
        }

        .item-table tr:nth-child(even) td { background: #fff; }
        .no-col  { text-align: center; width: 28px; font-weight: bold; }
        .qty-col { text-align: center; width: 58px; font-weight: bold; }
        .sat-col { text-align: center; width: 46px; font-weight: bold; }
        .tgl-col { text-align: center; width: 64px; }
        .empty-row td { height: 28px; }

        /* ── SIGNATURE ──────────────────────────── */
        .sign-section {
            display: flex;
            border: 2px solid #f5a623;
            border-top: none;
        }

        .sign-box {
            flex: 1;
            padding: 10px 12px 8px;
            text-align: center;
            border-right: 1px solid #f5a623;
        }
        .sign-box:last-child { border-right: none; }

        .sign-label-top { font-size: 11px; font-weight: 700; margin-bottom: 2px; color: #000; }
        .sign-space { height: 58px; }
        .sign-label-bottom {
            border-top: 1px solid #f5a623;
            padding-top: 3px;
            font-size: 10.5px;
            font-weight: bold;
            color: #000;
        }

        /* ── NOTES ──────────────────────────────── */
        .notes-section { margin-top: 10px; font-size: 10.5px; line-height: 1.55; color: #000; font-weight: bold; }

        /* ── PRINT CONTROLS ─────────────────────── */
        .print-controls {
            position: fixed;
            top: 14px;
            right: 18px;
            display: flex;
            gap: 8px;
            z-index: 9999;
        }
        .btn-print {
            background: #0f172a;
            color: #fff;
            border: none;
            border-radius: 5px;
            padding: 7px 16px;
            font-size: 12px;
            cursor: pointer;
            font-weight: bold;
        }
        .btn-close {
            background: #64748b;
            color: #fff;
            border: none;
            border-radius: 5px;
            padding: 7px 14px;
            font-size: 12px;
            cursor: pointer;
        }
        @media print {
            * {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
                color-adjust: exact !important;
            }
            .print-controls { display: none !important; }
            body { background: #fff !important; padding: 0 !important; margin: 0 !important; color: #000 !important; font-weight: bold !important; }
            .mr-sheet { width: 100% !important; max-width: 100% !important; min-height: auto !important; margin: 0 !important; padding: 0 !important; border: none !important; box-shadow: none !important; }
            .doc-title-bar { background-color: #f5a623 !important; color: #ffffff !important; }
            .item-table th { background-color: #ffffff !important; color: #000000 !important; }
            .item-table .th-sub { background-color: #fffaf0 !important; color: #000000 !important; }
            @page { size: A4 portrait; margin: 8mm 10mm; }
        }
    </style>
</head>
<body>

    <div class="print-controls">
        <button class="btn-print" onclick="window.print()">&#128438; Cetak / Simpan PDF</button>
        <button class="btn-close" onclick="window.close()">&#10005; Tutup</button>
    </div>

    @php
        $mr       = $materialRequest;
        $items    = $mr->items;
        $docNo    = substr($mr->request_number, strrpos($mr->request_number, '-') + 1);
        $proyek   = $mr->toWarehouse?->project?->name ?? $mr->toWarehouse?->name ?? '-';
        $kepada        = $mr->fromWarehouse ? $mr->fromWarehouse->name : 'Pengadaan';
        $tglOrder      = $mr->created_at ? $mr->created_at->format('d/m/y') : '-';
        $tglDibutuhkan = $mr->needed_at ? \Carbon\Carbon::parse($mr->needed_at)->format('d/m/y') : '-';
        $minRows  = 12;
        $emptyRows = max(0, $minRows - $items->count());
    @endphp

    <div class="mr-sheet">
    {{-- HEADER --}}
    <div class="doc-header">
        <div class="header-logo-box">
            <img src="{{ asset('assets/Logo-Dashboard.png') }}" alt="Logo">
            <div class="company-name">PT. ARSIKON CIPTA KARYA</div>
        </div>
        <div class="header-main">
            <div class="doc-title-bar">Purchase Order Lapangan</div>
            <div class="header-fields">
                <div class="hf-left">
                    <div class="hf-row">
                        <span class="hf-label">Kepada</span>
                        <span class="hf-colon">:</span>
                        <span class="hf-val">{{ $kepada }}</span>
                    </div>
                    <div class="hf-row">
                        <span class="hf-label">Proyek</span>
                        <span class="hf-colon">:</span>
                        <span class="hf-val">{{ $proyek }}</span>
                    </div>

                </div>
                <div class="hf-right">
                    <div class="hf-row-r">
                        <span class="hf-label" style="min-width:110px;text-align:right;">No PO</span>
                        <span class="hf-colon">:</span>
                        <span class="hf-val-r doc-number">{{ $docNo }}</span>
                    </div>
                    <div class="hf-row-r">
                        <span class="hf-label" style="min-width:110px;text-align:right;">Tanggal Order</span>
                        <span class="hf-colon">:</span>
                        <span class="hf-val-r">{{ $tglOrder }}</span>
                    </div>

                </div>
            </div>
        </div>
    </div>

    {{-- ITEM TABLE --}}
    <table class="item-table">
        <thead>
            <tr>
                <th class="no-col" rowspan="2">NO</th>
                <th colspan="2" style="border-bottom:1px solid #f5a623;">DESKRIPSI BAHAN</th>
                <th class="qty-col" rowspan="2">QUANTITY</th>
                <th class="sat-col" rowspan="2">SAT</th>
                <th colspan="2" style="border-bottom:1px solid #f5a623;">PENGGUNAAN</th>
                <th rowspan="2">KETERANGAN</th>
            </tr>
            <tr>
                <th class="th-sub" style="min-width:120px;">NAMA BAHAN</th>
                <th class="th-sub" style="min-width:85px;">SPESIFIKASI</th>
                <th class="th-sub tgl-col">TANGGAL</th>
                <th class="th-sub" style="min-width:80px;">ALOKASI</th>
            </tr>
        </thead>
        <tbody>
            @foreach($items as $idx => $item)
            <tr>
                <td class="no-col">{{ $idx + 1 }}</td>
                <td>
                    <strong>{{ $item->displayName() }}</strong>
                </td>
                <td style="font-size:11px;color:#000;font-weight:bold;">{{ $item->specification ?? '' }}</td>
                <td class="qty-col">{{ format_quantity($item->qty_requested) }}</td>
                <td class="sat-col">{{ $item->displayUnit() }}</td>
                <td class="tgl-col" style="font-size:11px;color:#000;">
                    @if($item->usage_date)
                        {{ \Carbon\Carbon::parse($item->usage_date)->format('d/m/y') }}
                    @endif
                </td>
                <td style="font-size:11px;color:#000;">{{ $item->usage_location ?? '' }}</td>
                <td style="font-size:11px;color:#000;">
                    @if($item->displayNotes())
                        {{ $item->displayNotes() }}
                    @endif
                </td>
            </tr>
            @endforeach
            @for($e = 0; $e < $emptyRows; $e++)
            <tr class="empty-row">
                <td class="no-col"></td><td></td><td></td>
                <td class="qty-col"></td><td class="sat-col"></td>
                <td class="tgl-col"></td><td></td><td></td>
            </tr>
            @endfor
        </tbody>
    </table>

    {{-- SIGNATURE --}}
    <div class="sign-section">
        <div class="sign-box">
            <div class="sign-label-top">Disetujui Oleh,</div>
            <div class="sign-space">
                @if($mr->approvedBy)
                    <div style="font-size:10.5px;margin-top:4px;color:#000;font-weight:700;">{{ $mr->approvedBy->name }}</div>
                @endif
            </div>
            <div class="sign-label-bottom">(Direktur)</div>
        </div>
        <div class="sign-box">
            <div class="sign-label-top">Disiapkan Oleh,</div>
            <div class="sign-space"></div>
            <div class="sign-label-bottom">(Purchasing)</div>
        </div>
        <div class="sign-box">
            <div class="sign-label-top">Dipesan Oleh,</div>
            <div class="sign-space">
                @if($mr->requestedBy)
                    <div style="font-size:10.5px;margin-top:4px;color:#000;font-weight:700;">{{ $mr->requestedBy->name }}</div>
                @endif
            </div>
            <div class="sign-label-bottom">({{ $mr->requested_as ?: 'Site Manager' }})</div>
        </div>
    </div>

    {{-- NOTES --}}
    <div class="notes-section">
        <strong>Catatan :</strong><br>
        - Jika order dilakukan oleh Site Engineer tetap harus diketahui oleh Site Manager (paraf)<br>
        - Orderan minimal 2 hari sebelum bahan digunakan kecuali orderan khusus yang membutuhkan waktu lama<br>
        - Lapangan Tidak dibenarkan order langsung kepada pihak ketiga
        @if($mr->notes)
            <br>- <em>{{ $mr->notes }}</em>
        @endif
    </div>
    </div>

</body>
</html>
