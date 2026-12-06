<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $reportTitle }} - {{ $periodLabel }}</title>
    <style>
        @page {
            size: a4 landscape;
            margin: 8mm 10mm 10mm 10mm;
        }

        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            font-size: 7.5pt;
            color: #000000;
            background: #ffffff;
            line-height: 1.25;
            margin: 0;
            padding: 0;
        }

        .header-tbl {
            width: 100%;
            border-bottom: 2px solid #f5a623;
            padding-bottom: 6px;
            margin-bottom: 8px;
        }
        .header-tbl td { vertical-align: middle; }

        .corp-name { font-size: 13pt; font-weight: bold; color: #0f172a; text-transform: uppercase; }
        .corp-sub  { font-size: 8pt; font-weight: bold; color: #b45309; text-transform: uppercase; }
        .corp-addr { font-size: 7pt; color: #475569; margin-top: 2px; }
        .badge-code { font-size: 7pt; font-weight: bold; background: #f5a623; color: #ffffff; padding: 3px 8px; text-transform: uppercase; display: inline-block; }

        .title-wrap { text-align: center; margin-bottom: 8px; }
        .doc-title  { font-size: 11pt; font-weight: bold; text-transform: uppercase; color: #000000; margin: 0 0 3px 0; }
        .period-pill { background: #fff7ed; color: #9a3412; font-size: 7.5pt; font-weight: bold; padding: 2px 10px; border: 1px solid #fdba74; display: inline-block; }

        .meta-tbl { width: 100%; border-collapse: collapse; margin-bottom: 8px; background: #fffaf0; border: 1px solid #f5a623; }
        .meta-tbl td { padding: 4px 8px; font-size: 7pt; font-weight: bold; color: #000000; }

        .data-tbl { width: 100%; border-collapse: collapse; }
        .data-tbl th {
            background: #fffaf0;
            color: #000000;
            font-weight: bold;
            text-align: center;
            padding: 5px 4px;
            border: 1px solid #f5a623;
            font-size: 7pt;
            text-transform: uppercase;
        }
        .data-tbl td {
            border: 1px solid #f5a623;
            padding: 4px 5px;
            vertical-align: top;
            font-size: 7pt;
            font-weight: bold;
            color: #000000;
        }
        .data-tbl tfoot td {
            background: #fffaf0;
            font-weight: bold;
            border: 1.5px solid #f5a623;
            padding: 5px 8px;
        }

        .sig-tbl { width: 100%; margin-top: 12px; border-collapse: separate; border-spacing: 12px 0; }
        .sig-box { width: 33%; border: 1px solid #f5a623; text-align: center; padding: 8px; }
        .sig-role { font-size: 7.5pt; font-weight: bold; text-transform: uppercase; }
        .sig-subrole { font-size: 6.5pt; color: #334155; }
        .sig-space { height: 42px; }
        .sig-name { border-top: 1px solid #f5a623; padding-top: 3px; font-size: 7pt; font-weight: bold; }

        .doc-footer-tbl { width: 100%; margin-top: 10px; border-top: 1px dashed #cbd5e1; font-size: 6.5pt; color: #475569; }
        .doc-footer-tbl td { padding-top: 4px; }
    </style>
</head>
<body>
    <table class="header-tbl" cellpadding="0" cellspacing="0">
        <tr>
            <td style="width: 70px;">
                @php $logoPath = public_path('assets/Logo-Dashboard.png'); @endphp
                @if(file_exists($logoPath))
                    <img src="{{ $logoPath }}" style="max-width: 60px; max-height: 48px;" alt="Logo">
                @endif
            </td>
            <td>
                <div class="corp-name">PT ARSIKON CIPTA KARYA</div>
                <div class="corp-sub">General Contractor & Construction Logistics Management</div>
                <div class="corp-addr">Jl. Pasir Luhur No.1, Taraman, Sinduharjo, Kec. Ngaglik, Kabupaten Sleman, Daerah Istimewa Yogyakarta 55581</div>
            </td>
            <td style="width: 180px; text-align: right;">
                <span class="badge-code">FORM-POLAP-W{{ $weekNumber }}-{{ $yearNumber }}</span>
            </td>
        </tr>
    </table>

    <div class="title-wrap">
        <div class="doc-title">{{ $reportTitle }}</div>
        <div class="period-pill">{{ $periodLabel }}</div>
    </div>

    <table class="meta-tbl" cellpadding="0" cellspacing="0">
        <tr>
            <td style="width: 28%;">
                Proyek:
                @if(request('project_id') && ($p = $projects->firstWhere('id', request('project_id'))))
                    {{ $p->name }}
                @else
                    Semua Proyek
                @endif
            </td>
            <td style="width: 24%;">Total PO Lapangan: {{ $requests->count() }}</td>
            <td style="width: 24%;">Dicetak Oleh: {{ auth()->user()->name ?? 'Admin' }}</td>
            <td style="width: 24%; text-align: right;">Waktu Cetak: {{ $printedAt }}</td>
        </tr>
    </table>

    <table class="data-tbl" cellpadding="0" cellspacing="0">
        <thead>
            <tr>
                <th style="width:4%;">#</th>
                <th style="width:14%;">No. PO Lapangan</th>
                <th style="width:8%;">Tgl Order</th>
                <th style="width:8%;">Dibutuhkan</th>
                <th style="width:12%;">Pemohon</th>
                <th style="width:15%;">Sumber → Proyek</th>
                <th style="width:28%;">Rincian Material & Spesifikasi</th>
                <th style="width:11%;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($requests as $idx => $mr)
                <tr>
                    <td style="text-align:center;">{{ $idx + 1 }}</td>
                    <td>{{ $mr->request_number }}</td>
                    <td style="text-align:center;">{{ $mr->created_at ? $mr->created_at->timezone('Asia/Jakarta')->format('d/m/Y') : '-' }}</td>
                    <td style="text-align:center;">{{ $mr->needed_at ? \Carbon\Carbon::parse($mr->needed_at)->format('d/m/Y') : '-' }}</td>
                    <td>{{ $mr->requestedBy?->name ?? '-' }}</td>
                    <td>
                        {{ $mr->fromWarehouse?->name ?? 'Pengadaan' }}
                        @if($mr->toWarehouse)
                            <br>→ {{ $mr->toWarehouse->project?->name ?? $mr->toWarehouse->name }}
                        @endif
                    </td>
                    <td>
                        @foreach($mr->items as $item)
                            <div>• {{ $item->displayName() }}{{ $item->specification ? ' (' . $item->specification . ')' : '' }} — {{ format_quantity($item->qty_requested) }} {{ $item->displayUnit() }}</div>
                        @endforeach
                    </td>
                    <td style="text-align:center;">{{ \App\Exports\WeeklyMaterialRequestExport::statusLabel($mr) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" style="text-align:center;padding:16px;color:#64748b;">Tidak ada PO Lapangan pada {{ $periodLabel }}.</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <td colspan="8" style="text-align:right;text-transform:uppercase;">
                    TOTAL PO LAPANGAN MINGGU INI : {{ $requests->count() }} PENGAJUAN
                </td>
            </tr>
        </tfoot>
    </table>

    @php $ttdFormatted = $targetDate->format('d') . ' ' . ($bulanId[$targetDate->month] ?? '') . ' ' . $targetDate->format('Y'); @endphp
    <div style="text-align:right;font-size:7pt;font-weight:bold;margin-top:10px;">
        Sleman / Yogyakarta, {{ $ttdFormatted }}
    </div>

    <table class="sig-tbl" cellpadding="0" cellspacing="0">
        <tr>
            <td class="sig-box">
                <div class="sig-role">Dibuat Oleh,</div>
                <div class="sig-subrole">Site Engineer / Pemohon</div>
                <div class="sig-space"></div>
                <div class="sig-name">( {{ auth()->user()->name ?? 'Pemohon' }} )</div>
            </td>
            <td class="sig-box">
                <div class="sig-role">Diverifikasi Oleh,</div>
                <div class="sig-subrole">Purchasing / Pengadaan</div>
                <div class="sig-space"></div>
                <div class="sig-name">( _________________________ )</div>
            </td>
            <td class="sig-box">
                <div class="sig-role">Disetujui Oleh,</div>
                <div class="sig-subrole">Direktur / Manajer</div>
                <div class="sig-space"></div>
                <div class="sig-name">( _________________________ )</div>
            </td>
        </tr>
    </table>

    <table class="doc-footer-tbl" cellpadding="0" cellspacing="0">
        <tr>
            <td>Dicetak otomatis dari Sistem Logistik PT Arsikon Cipta Karya • {{ $reportTitle }}</td>
            <td style="text-align:right;">Periode: {{ $periodLabel }} • Dicetak: {{ $printedAt }}</td>
        </tr>
    </table>
</body>
</html>
