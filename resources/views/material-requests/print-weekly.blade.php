<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $reportTitle }} - {{ $periodLabel }}</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        *, *::before, *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        @page {
            size: A4 portrait;
            margin: 8mm 8mm 10mm 8mm;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 8.5pt;
            color: #000000;
            background: #f8fafc;
        }

        .no-print {
            position: fixed;
            top: 12px;
            right: 16px;
            z-index: 9999;
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
            align-items: center;
            background: #ffffff;
            padding: 8px 12px;
            border-radius: 8px;
            box-shadow: 0 4px 14px rgba(0,0,0,0.15);
            border: 1px solid #cbd5e1;
        }

        .btn-ctl {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 6px 12px;
            font-size: 11px;
            font-weight: 600;
            border-radius: 5px;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid transparent;
        }

        .btn-back   { background: #f1f5f9; color: #334155; border-color: #cbd5e1; }
        .btn-nav    { background: #f8fafc; color: #1e293b; border-color: #cbd5e1; font-weight: 700; }
        .btn-active { background: #ea580c; color: #ffffff; }
        .btn-pdf    { background: #0284c7; color: #ffffff; }
        .btn-print  { background: #0f172a; color: #ffffff; }

        .select-filter {
            padding: 5px 8px;
            font-size: 11px;
            border-radius: 4px;
            border: 1px solid #cbd5e1;
            background: #fff;
            color: #0f172a;
        }

        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; padding: 0 !important; }
            .sheet { box-shadow: none !important; margin: 0 !important; border: none !important; width: 100% !important; max-width: 100% !important; }
        }

        .sheet {
            background: #ffffff;
            width: 210mm;
            max-width: calc(100% - 24px);
            margin: 60px auto 30px auto;
            padding: 10mm 8mm;
            border-radius: 4px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 4px 16px rgba(0,0,0,0.06);
        }

        .corp-header {
            display: flex;
            align-items: stretch;
            border-bottom: 2px solid #f5a623;
            padding-bottom: 10px;
            margin-bottom: 8px;
        }

        .corp-logo-col {
            width: 75px;
            display: flex;
            align-items: center;
            justify-content: center;
            padding-right: 12px;
        }

        .corp-logo-col img {
            max-width: 70px;
            max-height: 55px;
            object-fit: contain;
        }

        .corp-info-col {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            line-height: 1.35;
        }

        .corp-name {
            font-size: 13.5pt;
            font-weight: 900;
            color: #0f172a;
            text-transform: uppercase;
        }

        .corp-subtitle {
            font-size: 8pt;
            font-weight: 700;
            color: #b45309;
            text-transform: uppercase;
        }

        .corp-address {
            font-size: 7.5pt;
            color: #475569;
            margin-top: 2px;
        }

        .corp-doc-col {
            min-width: 170px;
            text-align: right;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: flex-end;
        }

        .doc-badge-code {
            font-size: 7.5pt;
            font-weight: 800;
            background: #f5a623;
            color: #ffffff;
            padding: 4px 10px;
            border-radius: 4px;
            text-transform: uppercase;
        }

        .report-title-area {
            text-align: center;
            margin-bottom: 10px;
        }

        .report-title {
            font-size: 11.5pt;
            font-weight: 900;
            text-transform: uppercase;
            color: #000000;
        }

        .period-pill {
            display: inline-block;
            background: #fff7ed;
            color: #9a3412;
            font-size: 8pt;
            font-weight: 800;
            padding: 3px 14px;
            border-radius: 20px;
            border: 1px solid #fdba74;
            margin-top: 3px;
        }

        .meta-strip {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 4px 12px;
            background: #fffaf0;
            border: 1px solid #f5a623;
            border-radius: 4px;
            padding: 5px 10px;
            font-size: 7.5pt;
            margin-bottom: 8px;
            color: #000000;
            font-weight: 700;
        }

        .mr-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 7.5pt;
            table-layout: fixed;
        }

        .mr-table th {
            background: #fffaf0;
            color: #000000;
            font-weight: 800;
            text-align: center;
            vertical-align: middle;
            padding: 4px 3px;
            border: 1px solid #f5a623;
            font-size: 6.8pt;
            text-transform: uppercase;
        }

        .mr-table td {
            border: 1px solid #f5a623;
            padding: 4px 3px;
            vertical-align: top;
            font-size: 7pt;
            font-weight: 700;
            color: #000000;
            word-wrap: break-word;
        }

        .mr-table tr { page-break-inside: avoid; }

        .col-no     { width: 4%; text-align: center; }
        .col-nomr   { width: 13%; }
        .col-tgl    { width: 9%; text-align: center; }
        .col-need   { width: 10.5%; text-align: center; }
        .col-pem    { width: 11.5%; }
        .col-proyek { width: 14.5%; }
        .col-items  { width: 25.5%; }
        .col-status { width: 12%; text-align: center; }

        .item-row-entry {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            margin-bottom: 2px;
            padding-bottom: 2px;
            border-bottom: 1px dashed #fed7aa;
        }
        .item-row-entry:last-child { margin-bottom: 0; padding-bottom: 0; border-bottom: none; }

        .badge-status {
            display: inline-block;
            font-size: 6.8pt;
            font-weight: 800;
            padding: 2px 6px;
            border-radius: 4px;
            text-transform: uppercase;
        }
        .st-draft     { background: #f1f5f9; color: #475569; }
        .st-submitted { background: #fef3c7; color: #b45309; }
        .st-approved  { background: #dcfce7; color: #15803d; }
        .st-partial   { background: #dbeafe; color: #1d4ed8; }
        .st-fulfilled { background: #d1fae5; color: #047857; }
        .st-rejected  { background: #fee2e2; color: #b91c1c; }
        .st-cancelled { background: #e2e8f0; color: #334155; }

        .mr-table tfoot tr td {
            background: #fffaf0;
            font-weight: 800;
            border: 1.5px solid #f5a623;
            padding: 6px 8px;
            font-size: 8pt;
        }

        .sig-section {
            margin-top: 14px;
            display: flex;
            justify-content: space-between;
            page-break-inside: avoid;
        }

        .sig-box {
            width: 30%;
            border: 1px solid #f5a623;
            border-radius: 4px;
            text-align: center;
            padding: 8px 10px;
            background: #ffffff;
        }

        .sig-role { font-size: 7.8pt; font-weight: 800; text-transform: uppercase; color: #000000; }
        .sig-subrole { font-size: 6.8pt; color: #334155; font-weight: 700; }
        .sig-space { height: 52px; }
        .sig-name { border-top: 1px solid #f5a623; padding-top: 4px; font-size: 7.5pt; font-weight: 700; color: #000000; }

        .doc-footer {
            margin-top: 10px;
            padding-top: 6px;
            border-top: 1px dashed #cbd5e1;
            display: flex;
            justify-content: space-between;
            font-size: 6.8pt;
            color: #475569;
        }
    </style>
</head>
<body>

    <div class="no-print">
        <a href="{{ route('material-requests.index', array_filter(['project_id' => request('project_id')])) }}" class="btn-ctl btn-back">
            <i class="fa fa-arrow-left"></i> Kembali
        </a>

        <div style="display:flex; align-items:center; gap:2px; background:#f1f5f9; padding:2px; border-radius:6px; border:1px solid #cbd5e1;">
            <a href="{{ route('material-requests.weekly-report', array_merge(request()->query(), ['date' => $prevWeekDate])) }}"
               class="btn-ctl btn-nav" title="Minggu Sebelumnya">
                <i class="fa fa-chevron-left"></i> W{{ $startOfWeek->copy()->subDays(7)->weekOfMonth }}
            </a>

            <a href="{{ route('material-requests.weekly-report', array_merge(request()->query(), ['date' => $currentWeekDate])) }}"
               class="btn-ctl {{ $targetDate->isCurrentWeek() ? 'btn-active' : 'btn-nav' }}" title="Minggu Ini">
                Minggu Ini (W{{ \Carbon\Carbon::now('Asia/Jakarta')->weekOfMonth }})
            </a>

            <a href="{{ route('material-requests.weekly-report', array_merge(request()->query(), ['date' => $nextWeekDate])) }}"
               class="btn-ctl btn-nav" title="Minggu Berikutnya">
                W{{ $startOfWeek->copy()->addDays(7)->weekOfMonth }} <i class="fa fa-chevron-right"></i>
            </a>
        </div>

        <form method="GET" action="{{ route('material-requests.weekly-report') }}" style="display:inline-flex; align-items:center; gap:4px;">
            @if(request('status')) <input type="hidden" name="status" value="{{ request('status') }}"> @endif
            <select name="project_id" class="select-filter" onchange="this.form.submit()" title="Filter Proyek">
                <option value="">Semua Proyek</option>
                @foreach($projects as $proj)
                    <option value="{{ $proj->id }}" {{ (string) request('project_id', $selectedProject?->id) === (string) $proj->id ? 'selected' : '' }}>
                        {{ $proj->name }}
                    </option>
                @endforeach
            </select>
            <input type="date" name="date" value="{{ $targetDate->format('Y-m-d') }}" class="select-filter" onchange="this.form.submit()" title="Pilih Tanggal Acuan">
        </form>

        <a href="{{ route('material-requests.weekly-report', array_merge(request()->query(), ['format' => 'excel'])) }}"
           class="btn-ctl" style="background:#059669;color:#ffffff;" title="Unduh Rekap Excel">
            <i class="fa fa-file-excel"></i> Unduh Excel
        </a>

        <a href="{{ route('material-requests.weekly-report', array_merge(request()->query(), ['format' => 'pdf', 'action' => 'download'])) }}"
           class="btn-ctl btn-pdf" title="Unduh File PDF">
            <i class="fa fa-file-pdf"></i> Unduh PDF
        </a>

        <button type="button" onclick="window.print()" class="btn-ctl btn-print">
            <i class="fa fa-print"></i> Cetak Dokumen
        </button>
    </div>

    <div class="sheet">
        <div class="corp-header">
            <div class="corp-logo-col">
                <img src="{{ asset('assets/Logo-Dashboard.png') }}" alt="Logo PT Arsikon" onerror="this.style.display='none'">
            </div>
            <div class="corp-info-col">
                <div class="corp-name">PT ARSIKON CIPTA KARYA</div>
                <div class="corp-subtitle">General Contractor & Construction Logistics Management</div>
                <div class="corp-address">
                    Jl. Pasir Luhur No.1, Taraman, Sinduharjo, Kec. Ngaglik, Kabupaten Sleman, Daerah Istimewa Yogyakarta 55581
                </div>
            </div>
            <div class="corp-doc-col">
                <span class="doc-badge-code">FORM-POLAP-W{{ $weekNumber }}-{{ $yearNumber }}</span>
            </div>
        </div>

        <div class="report-title-area">
            <h1 class="report-title">{{ $reportTitle }}</h1>
            <div class="period-pill">
                <i class="fa fa-calendar-week" style="margin-right:4px;"></i> {{ $periodLabel }}
            </div>
        </div>

        <div class="meta-strip">
            <div>
                <span>Proyek:</span>
                <span>{{ $projectDisplayName ?? 'Semua Proyek' }}</span>
            </div>
            <div>Total PO Lapangan: {{ $requests->count() }} Pengajuan</div>
            <div>Dicetak Oleh: {{ auth()->user()->name ?? 'Admin' }}</div>
            <div>Waktu Cetak: {{ $printedAt }}</div>
        </div>

        <table class="mr-table">
            <thead>
                <tr>
                    <th class="col-no">#</th>
                    <th class="col-nomr">No. PO Lapangan</th>
                    <th class="col-tgl">Tgl Order</th>
                    <th class="col-need">Dibutuhkan</th>
                    <th class="col-pem">Pemohon</th>
                    <th class="col-proyek">Sumber → Proyek</th>
                    <th class="col-items">Rincian Material & Spesifikasi</th>
                    <th class="col-status">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($requests as $idx => $mr)
                    @php
                        $statusClass = match($mr->status) {
                            'submitted'           => 'st-submitted',
                            'approved'            => 'st-approved',
                            'partially_fulfilled' => 'st-partial',
                            'fulfilled'           => 'st-fulfilled',
                            'rejected'            => 'st-rejected',
                            'cancelled'           => 'st-cancelled',
                            default               => 'st-draft',
                        };
                    @endphp
                    <tr>
                        <td class="col-no">{{ $idx + 1 }}</td>
                        <td class="col-nomr">
                            <strong>{{ $mr->request_number }}</strong>
                            @if($mr->purchaseOrders && $mr->purchaseOrders->isNotEmpty())
                                <div style="font-size:6.5pt;color:#9a3412;margin-top:2px;">
                                    PO: {{ $mr->purchaseOrders->pluck('po_number')->implode(', ') }}
                                </div>
                            @endif
                        </td>
                        <td class="col-tgl">{{ $mr->created_at ? $mr->created_at->timezone('Asia/Jakarta')->format('d/m/Y') : '-' }}</td>
                        <td class="col-need">{{ $mr->effectiveNeededAt()?->format('d/m/Y') ?? '-' }}</td>
                        <td class="col-pem">
                            <div>{{ $mr->requestedBy?->name ?? '-' }}</div>
                        </td>
                        <td class="col-proyek">
                            <div>{{ $mr->fromWarehouse?->name ?? 'Pengadaan' }}</div>
                            @if($mr->toWarehouse)
                                <div style="font-size:6.8pt;color:#334155;">→ {{ $mr->toWarehouse->project?->name ?? $mr->toWarehouse->name }}</div>
                            @endif
                        </td>
                        <td class="col-items">
                            @if($mr->items && $mr->items->isNotEmpty())
                                @foreach($mr->items as $item)
                                    <div class="item-row-entry">
                                        <span>
                                            • {{ $item->displayName() }}
                                            @if($item->specification)
                                                ({{ $item->specification }})
                                            @endif
                                        </span>
                                        <span style="white-space:nowrap;margin-left:6px;">{{ format_quantity($item->qty_requested) }} {{ $item->displayUnit() }}</span>
                                    </div>
                                @endforeach
                            @else
                                <span>-</span>
                            @endif
                        </td>
                        <td class="col-status">
                            <span class="badge-status {{ $statusClass }}">
                                {{ \App\Exports\WeeklyMaterialRequestExport::statusLabel($mr) }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" style="text-align:center;padding:24px 10px;color:#64748b;">
                            Tidak ada PO Lapangan pada {{ $periodLabel }}.
                        </td>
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

        @php
            $ttdFormatted = $targetDate->format('d') . ' ' . ($bulanId[$targetDate->month] ?? '') . ' ' . $targetDate->format('Y');
        @endphp

        <div style="text-align:right;font-size:7.5pt;color:#000000;font-weight:700;margin-top:14px;margin-bottom:4px;">
            Sleman / Yogyakarta, {{ $ttdFormatted }}
        </div>

        <div class="sig-section">
            <div class="sig-box">
                <div class="sig-role">Dibuat Oleh,</div>
                <div class="sig-subrole">Site Engineer / Pemohon</div>
                <div class="sig-space"></div>
                <div class="sig-name">( {{ auth()->user()->name ?? 'Pemohon' }} )</div>
            </div>
            <div class="sig-box">
                <div class="sig-role">Diverifikasi Oleh,</div>
                <div class="sig-subrole">Purchasing / Pengadaan</div>
                <div class="sig-space"></div>
                <div class="sig-name">( _________________________ )</div>
            </div>
            <div class="sig-box">
                <div class="sig-role">Disetujui Oleh,</div>
                <div class="sig-subrole">Direktur / Manajer</div>
                <div class="sig-space"></div>
                <div class="sig-name">( _________________________ )</div>
            </div>
        </div>

        <div class="doc-footer">
            <div>Dicetak otomatis dari Sistem Logistik PT Arsikon Cipta Karya • {{ $reportTitle }}</div>
            <div>Periode: {{ $periodLabel }} • Dicetak: {{ $printedAt }}</div>
        </div>
    </div>

</body>
</html>
