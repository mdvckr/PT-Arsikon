<x-app-layout>
    <x-slot name="title">Penerimaan Barang</x-slot>

    @push('styles')
    <style>
        .receipt-filter-grid {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            align-items: flex-end;
        }

        .receipt-filter-grid .filter-col {
            flex: 1;
            min-width: 180px;
        }

        .receipt-filter-grid .form-control {
            height: 36px !important;
            padding: 6px 10px !important;
            font-size: 12px !important;
            line-height: 1.4 !important;
            border: 1px solid #cbd5e1 !important;
            border-radius: 6px !important;
            box-sizing: border-box !important;
            background-color: #ffffff !important;
            color: #0f172a !important;
        }

        .receipt-filter-grid .form-control:focus {
            border-color: #2563eb !important;
            box-shadow: 0 0 0 2px rgba(37,99,235,0.15) !important;
            outline: none !important;
        }

        .receipt-filter-grid .btn {
            height: 36px !important;
            padding: 0 14px !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            border-radius: 6px !important;
            font-size: 12px !important;
            font-weight: 600 !important;
            box-sizing: border-box !important;
        }

        .receipt-table th {
            padding: 8px 12px !important;
            font-size: 11px !important;
            font-weight: 700 !important;
            text-transform: uppercase !important;
            letter-spacing: 0.4px !important;
            color: #64748b !important;
            background: #f8fafc !important;
            border-bottom: 1px solid #e2e8f0 !important;
            white-space: nowrap !important;
        }

        .receipt-table td {
            padding: 8px 12px !important;
            vertical-align: middle !important;
        }

        .nowrap {
            white-space: nowrap !important;
        }

        .date-group-content {
            padding: 0 !important;
        }

        .gr-pill-bar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }

        .gr-pill-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            border-radius: 9999px;
            border: 1px solid #e2e8f0;
            background: #ffffff;
            color: #1e293b;
            font-size: 12.5px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.15s ease;
            line-height: 1.2;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
        }

        .gr-pill-btn:hover {
            border-color: #cbd5e1;
            background: #f8fafc;
        }

        .gr-pill-btn.is-active {
            background: #0f172a;
            color: #ffffff;
            border-color: #0f172a;
            box-shadow: 0 2px 4px rgba(15, 23, 42, 0.12);
        }

        .gr-pill-count {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 22px;
            height: 20px;
            padding: 0 6px;
            border-radius: 9999px;
            font-size: 11px;
            font-weight: 700;
            background: #fff7ed;
            color: #ea580c;
        }

        .gr-pill-btn.is-active .gr-pill-count {
            background: rgba(255, 255, 255, 0.2);
            color: #ffffff;
        }

        @media (max-width: 640px) {
            .page-header-flex {
                flex-direction: column;
                align-items: flex-start !important;
                gap: 10px;
            }
            .page-header-flex a {
                width: 100%;
                justify-content: center;
            }
            .receipt-filter-grid .filter-col {
                min-width: 100%;
            }
        }
    </style>
    @endpush

    {{-- Page Header --}}
    <div class="flex items-center justify-between mb-3 page-header-flex">
        <div>
            <h2 class="fw-700" style="font-size:16px;color:#0f172a;margin:0;display:flex;align-items:center;gap:6px;">
                <x-lucide-package-check class="text-primary" style="font-size:15px;" />
                Penerimaan Barang Supplier
            </h2>
            <p class="text-muted" style="font-size:12px;margin-top:2px;margin-bottom:0;">
                Catat dan pantau penerimaan material / barang masuk dari supplier ke gudang
            </p>
        </div>
        @can('create goods receipts')
        <a href="{{ route('goods-receipts.create') }}" class="btn btn-primary btn-sm" style="border-radius:6px;padding:6px 14px;font-size:12px;font-weight:600;box-shadow:0 2px 4px rgba(37,99,235,0.2);">
            <x-lucide-plus class="me-1" /> Catat Penerimaan
        </a>
        @endcan
    </div>

    {{-- Alerts --}}
    @if (session('success'))
    <div class="alert alert-success mb-3" style="border-radius:6px;padding:8px 12px;font-size:12px;">
        <x-lucide-circle-check /> {{ session('success') }}
    </div>
    @endif

    @if (session('error'))
    <div class="alert alert-danger mb-3" style="border-radius:6px;padding:8px 12px;font-size:12px;">
        <x-lucide-circle-alert /> {{ session('error') }}
    </div>
    @endif

    {{-- Filter Card --}}
    <div class="card mb-3" style="border:1px solid #e2e8f0;border-radius:10px;background:#ffffff;box-shadow:0 2px 6px -1px rgba(0,0,0,0.03);overflow:hidden;">
        <div class="card-body" style="padding:12px 16px;">
            <form method="GET" class="receipt-filter-grid">
                <div class="filter-col" style="flex: 2; min-width: 220px;">
                    <label class="form-label" style="font-size:11px;font-weight:600;color:#475569;margin-bottom:3px;">Pencarian</label>
                    <div style="position:relative;">
                        <x-lucide-search style="position:absolute;left:10px;top:50%;transform:translateY(-50%);font-size:11px;color:#94a3b8;pointer-events:none;" />
                        <input type="text" name="search" value="{{ request('search') }}"
                            class="form-control" placeholder="No. tanda terima, invoice, atau supplier..." style="padding-left:28px !important;">
                    </div>
                </div>

                @if(isset($warehouses) && $warehouses->count() > 1)
                <div class="filter-col" style="max-width:180px;">
                    <label class="form-label" style="font-size:11px;font-weight:600;color:#475569;margin-bottom:3px;">Gudang</label>
                    <select name="warehouse_id" class="form-control">
                        <option value="">Semua Gudang</option>
                        @foreach($warehouses as $wh)
                        <option value="{{ $wh->id }}" {{ (string)($warehouseId) === (string)$wh->id ? 'selected' : '' }}>
                            {{ $wh->name }} {{ $wh->is_central ? '(Pusat)' : '' }}
                        </option>
                        @endforeach
                    </select>
                </div>
                @endif

                <div class="filter-col" style="max-width:160px;">
                    <label class="form-label" style="font-size:11px;font-weight:600;color:#475569;margin-bottom:3px;">Status</label>
                    <select name="status" class="form-control">
                        <option value="">Semua Status</option>
                        <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Draft</option>
                        <option value="confirmed" {{ request('status') === 'confirmed' ? 'selected' : '' }}>Dikonfirmasi</option>
                    </select>
                </div>

            </form>
        </div>
    </div>

    {{-- Filter Pill Tabs: Penerimaan PO & Vendor vs Riwayat Nota Harian --}}
    @php
        $initialGrTab = (request('tab') === 'nota' || request()->has('nota_page')) ? 'nota' : 'gr';
    @endphp
    <div x-data="{ activeTab: '{{ $initialGrTab }}' }">
        <div class="flex items-center justify-between flex-wrap gap-2 mb-3">
            <div class="gr-pill-bar">
                <button type="button"
                        @click="activeTab = 'gr'"
                        :class="activeTab === 'gr' ? 'gr-pill-btn is-active' : 'gr-pill-btn'">
                    <x-lucide-package-check style="width:15px;height:15px;" />
                    <span>Penerimaan PO &amp; Vendor</span>
                    <span class="gr-pill-count">{{ $receipts->total() }}</span>
                </button>
                <button type="button"
                        @click="activeTab = 'nota'"
                        :class="activeTab === 'nota' ? 'gr-pill-btn is-active' : 'gr-pill-btn'">
                    <x-lucide-receipt style="width:15px;height:15px;" />
                    <span>Riwayat Nota Harian</span>
                    <span class="gr-pill-count">{{ $dailyReceipts->total() }}</span>
                </button>
            </div>
        </div>

        {{-- TAB 2: Riwayat Penerimaan dari Nota Pembelian Harian Proyek (Dikelompokkan Per Minggu) --}}
        <div x-show="activeTab === 'nota'" style="display:none;">
            @if(isset($groupedDailyReceipts) && $groupedDailyReceipts->isNotEmpty())
                <div class="flex justify-end mb-3 gap-2">
                    <button type="button" class="btn btn-sm btn-light" onclick="toggleAllNotaGroups(true)">
                        <x-lucide-maximize-2 class="me-1" /> Buka Semua
                    </button>
                    <button type="button" class="btn btn-sm btn-light" onclick="toggleAllNotaGroups(false)">
                        <x-lucide-minimize-2 class="me-1" /> Lipat Semua
                    </button>
                </div>

                <div class="space-y-4">
                    @foreach($groupedDailyReceipts as $weekKey => $group)
                        @php
                            $isNoDate = $weekKey === 'Tanpa Tanggal';
                            $startDate = !$isNoDate ? \Carbon\Carbon::parse($weekKey) : null;
                            $endDate = $startDate ? $startDate->copy()->endOfWeek(\Carbon\Carbon::SUNDAY) : null;
                            $weekNumber = $startDate ? $startDate->weekOfMonth : null;
                            $isThisWeek = $startDate ? $startDate->isCurrentWeek() : false;
                            $weekLabel = $isNoDate
                                ? 'Tanpa Tanggal'
                                : 'Minggu ke-' . $weekNumber . ' (' . $startDate->translatedFormat('d M Y') . ' — ' . $endDate->translatedFormat('d M Y') . ')';
                            $notaGroupId = 'nota-week-' . md5($weekKey);
                            $groupDraftCount = $group->where('status', 'draft')->count();
                            $groupConfirmedCount = $group->where('status', 'confirmed')->count();
                            $headerBg = $isThisWeek ? '#eff6ff' : '#f8fafc';
                            $borderColor = $isThisWeek ? '#bfdbfe' : '#e2e8f0';
                        @endphp

                        <div class="card overflow-hidden" style="border:1px solid {{ $borderColor }};box-shadow:0 1px 3px rgba(0,0,0,0.04);">
                            <div class="card-header flex flex-wrap justify-between items-center cursor-pointer select-none"
                                 style="background: {{ $headerBg }}; padding: 12px 18px; border-bottom: 1px solid #e2e8f0;"
                                 onclick="toggleNotaDateGroup('{{ $notaGroupId }}')">
                                <div class="flex items-center gap-3">
                                    <span class="text-primary font-bold" style="font-size:14px;">
                                        <x-lucide-calendar-days class="me-2 text-primary" />{{ $weekLabel }}
                                    </span>
                                    @if($isThisWeek)
                                        <span class="badge badge-primary" style="font-size:11px;">Minggu Ini</span>
                                    @endif
                                </div>

                                <div class="flex items-center gap-4 text-xs">
                                    <div>
                                        <span class="text-muted">Total:</span>
                                        <strong class="font-semibold ms-1" style="font-size:12.5px;">{{ $group->count() }} GR</strong>
                                    </div>
                                    <div>
                                        <span class="text-muted">Draft:</span>
                                        <strong class="ms-1" style="font-size:12.5px;color:#b45309;">{{ $groupDraftCount }}</strong>
                                    </div>
                                    <div>
                                        <span class="text-muted">Dikonfirmasi:</span>
                                        <strong class="ms-1" style="font-size:12.5px;color:#047857;">{{ $groupConfirmedCount }}</strong>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-icon text-muted" style="width:28px;height:28px;">
                                        <x-lucide-chevron-up class="transition-transform duration-200" id="icon-{{ $notaGroupId }}" />
                                    </button>
                                </div>
                            </div>

                            <div id="{{ $notaGroupId }}" class="table-wrap nota-group-content">
                                <table class="data-table receipt-table">
                                    <thead>
                                        <tr>
                                            <th style="width:160px;">No. Tanda Terima</th>
                                            <th>Supplier</th>
                                            <th>Gudang Penerima</th>
                                            <th style="width:110px;">Tgl. Terima</th>
                                            <th>Invoice / Surat Jalan</th>
                                            <th style="width:130px;text-align:center;">Status</th>
                                            <th style="width:50px;text-align:center;">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($group as $r)
                                        <tr>
                                            <td class="nowrap">
                                                <a href="{{ route('goods-receipts.show', $r) }}" style="color:#2563eb;font-weight:700;font-size:12.5px;text-decoration:none;display:inline-flex;align-items:center;gap:5px;">
                                                    <x-lucide-receipt class="text-primary" style="font-size:11px;" />
                                                    {{ $r->receipt_number }}
                                                </a>
                                                @if($r->purchaseReceipt)
                                                    <div style="font-size:10.5px;color:#64748b;margin-top:2px;">
                                                        {{ $r->purchaseReceipt->receipt_number ?: 'NOTA-' . $r->purchaseReceipt->id }}
                                                    </div>
                                                @endif
                                            </td>
                                            <td>
                                                <div class="fw-600" style="font-size:12px;color:#0f172a;display:flex;align-items:center;gap:5px;">
                                                    <x-lucide-building-2 class="text-muted" style="font-size:10px;" />
                                                    {{ $r->supplier?->name ?? '—' }}
                                                </div>
                                            </td>
                                            <td>
                                                <div style="display:flex;align-items:center;gap:6px;">
                                                    <span style="font-size:12px;font-weight:500;color:#334155;">{{ $r->warehouse?->name ?? '—' }}</span>
                                                    @if($r->warehouse?->is_central)
                                                        <span class="badge" style="background:#eff6ff;color:#2563eb;border:1px solid #bfdbfe;font-size:9.5px;padding:1px 5px;border-radius:4px;font-weight:700;">Pusat</span>
                                                    @else
                                                        <span class="badge" style="background:#fff7ed;color:#c2410c;border:1px solid #fed7aa;font-size:9.5px;padding:1px 5px;border-radius:4px;font-weight:700;">Proyek</span>
                                                    @endif
                                                </div>
                                            </td>
                                            <td class="nowrap text-muted" style="font-size:12px;">
                                                <x-lucide-calendar class="text-muted me-1" style="font-size:10.5px;" />
                                                {{ $r->receipt_date ? \Carbon\Carbon::parse($r->receipt_date)->format('d/m/Y') : '—' }}
                                            </td>
                                            <td>
                                                @if($r->invoice_number)
                                                    <code style="font-size:11px;background:#f1f5f9;color:#334155;padding:2px 6px;border-radius:4px;border:1px solid #e2e8f0;">
                                                        {{ $r->invoice_number }}
                                                    </code>
                                                @else
                                                    <span class="text-muted" style="font-size:11.5px;">—</span>
                                                @endif
                                            </td>
                                            <td style="text-align:center;" class="nowrap">
                                                @if($r->status === 'confirmed')
                                                    <span class="badge" style="background:#ecfdf5;color:#047857;border:1px solid #a7f3d0;font-size:10.5px;padding:2px 8px;border-radius:12px;font-weight:600;">
                                                        <x-lucide-circle-check class="me-1" /> Dikonfirmasi
                                                    </span>
                                                @else
                                                    <span class="badge" style="background:#fffbeb;color:#b45309;border:1px solid #fde68a;font-size:10.5px;padding:2px 8px;border-radius:12px;font-weight:600;">
                                                        <x-lucide-clock class="me-1" /> Draft
                                                    </span>
                                                @endif
                                            </td>
                                            <td style="text-align:center;">
                                                <a href="{{ route('goods-receipts.show', $r) }}"
                                                    class="btn btn-sm btn-light border" title="Lihat Rincian Penerimaan"
                                                    style="width:28px;height:28px;padding:0;display:inline-flex;align-items:center;justify-content:center;border-radius:5px;font-size:11px;color:#475569;">
                                                    <x-lucide-eye />
                                                </a>
                                            </td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="card" style="border:1px solid #e2e8f0;border-radius:10px;background:#ffffff;box-shadow:0 2px 6px -1px rgba(0,0,0,0.03);overflow:hidden;">
                    <div class="empty-state" style="padding:36px 16px;text-align:center;">
                        <x-lucide-receipt style="font-size:32px;color:#cbd5e1;margin-bottom:8px;" />
                        <h3 style="font-size:14px;color:#475569;margin-bottom:3px;">Belum Ada Riwayat Penerimaan Nota Harian</h3>
                        <p style="font-size:12px;color:#94a3b8;margin:0;">Penerimaan material/alat dari Nota Pembelian Harian Proyek akan tampil di sini setelah dicatat melalui tombol + Catat Penerimaan.</p>
                    </div>
                </div>
            @endif

            @if($dailyReceipts->hasPages())
            <div style="padding:10px 16px;border-top:1px solid #f1f5f9;background:#fafafa;">
                {{ $dailyReceipts->appends(['tab' => 'nota'])->links() }}
            </div>
            @endif
        </div>

        {{-- TAB 1: Grouped by Week View --}}
        <div x-show="activeTab === 'gr'">
    @if(isset($groupedReceipts) && $groupedReceipts->isNotEmpty())
        <div class="flex justify-end mb-3 gap-2">
            <button type="button" class="btn btn-sm btn-light" onclick="toggleAllGroups(true)">
                <x-lucide-maximize-2 class="me-1" /> Buka Semua
            </button>
            <button type="button" class="btn btn-sm btn-light" onclick="toggleAllGroups(false)">
                <x-lucide-minimize-2 class="me-1" /> Lipat Semua
            </button>
        </div>

        <div class="space-y-4">
            @foreach($groupedReceipts as $weekKey => $group)
                @php
                    $isNoDate = $weekKey === 'Tanpa Tanggal';
                    $startDate = !$isNoDate ? \Carbon\Carbon::parse($weekKey) : null;
                    $endDate = $startDate ? $startDate->copy()->endOfWeek(\Carbon\Carbon::SUNDAY) : null;
                    $weekNumber = $startDate ? $startDate->weekOfMonth : null;
                    $isThisWeek = $startDate ? $startDate->isCurrentWeek() : false;

                    if ($isNoDate) {
                        $weekLabel = 'Tanpa Tanggal';
                    } else {
                        $weekLabel = 'Minggu ke-' . $weekNumber . ' (' . $startDate->translatedFormat('d M Y') . ' — ' . $endDate->translatedFormat('d M Y') . ')';
                    }

                    $groupId = 'gr-week-' . md5($weekKey);
                    $groupDraftCount = $group->where('status', 'draft')->count();
                    $groupConfirmedCount = $group->where('status', 'confirmed')->count();
                    $headerBg = $isThisWeek ? '#eff6ff' : '#f8fafc';
                    $borderColor = $isThisWeek ? '#bfdbfe' : '#e2e8f0';
                @endphp

                <div class="card overflow-hidden" style="border:1px solid {{ $borderColor }};box-shadow:0 1px 3px rgba(0,0,0,0.04);">
                    <div class="card-header flex flex-wrap justify-between items-center cursor-pointer select-none"
                         style="background: {{ $headerBg }}; padding: 12px 18px; border-bottom: 1px solid #e2e8f0;"
                         onclick="toggleDateGroup('{{ $groupId }}')">
                        <div class="flex items-center gap-3">
                            <span class="text-primary font-bold" style="font-size:14px;">
                                <x-lucide-calendar-days class="me-2 text-primary" />{{ $weekLabel }}
                            </span>
                            @if($isThisWeek)
                                <span class="badge badge-primary" style="font-size:11px;">Minggu Ini</span>
                            @endif
                        </div>

                        <div class="flex items-center gap-4 text-xs">
                            <div>
                                <span class="text-muted">Total:</span>
                                <strong class="font-semibold ms-1" style="font-size:12.5px;">{{ $group->count() }} GR</strong>
                            </div>
                            <div>
                                <span class="text-muted">Draft:</span>
                                <strong class="ms-1" style="font-size:12.5px;color:#b45309;">{{ $groupDraftCount }}</strong>
                            </div>
                            <div>
                                <span class="text-muted">Dikonfirmasi:</span>
                                <strong class="ms-1" style="font-size:12.5px;color:#047857;">{{ $groupConfirmedCount }}</strong>
                            </div>
                            <button type="button" class="btn btn-sm btn-icon text-muted" style="width:28px;height:28px;">
                                <x-lucide-chevron-up class="transition-transform duration-200" id="icon-{{ $groupId }}" />
                            </button>
                        </div>
                    </div>

                    <div id="{{ $groupId }}" class="table-wrap date-group-content">
                        <table class="data-table receipt-table">
                            <thead>
                                <tr>
                                    <th style="width:160px;">No. Tanda Terima</th>
                                    <th>Supplier</th>
                                    <th>Gudang Penerima</th>
                                    <th style="width:110px;">Tgl. Terima</th>
                                    <th>Invoice / Surat Jalan</th>
                                    <th style="width:130px;text-align:center;">Status</th>
                                    <th style="width:50px;text-align:center;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($group as $r)
                                <tr>
                                    <td class="nowrap">
                                        <a href="{{ route('goods-receipts.show', $r) }}" style="color:#2563eb;font-weight:700;font-size:12.5px;text-decoration:none;display:inline-flex;align-items:center;gap:5px;">
                                            <x-lucide-receipt class="text-primary" style="font-size:11px;" />
                                            {{ $r->receipt_number }}
                                        </a>
                                    </td>
                                    <td>
                                        <div class="fw-600" style="font-size:12px;color:#0f172a;display:flex;align-items:center;gap:5px;">
                                            <x-lucide-building-2 class="text-muted" style="font-size:10px;" />
                                            {{ $r->supplier?->name ?? '—' }}
                                        </div>
                                    </td>
                                    <td>
                                        <div style="display:flex;align-items:center;gap:6px;">
                                            <span style="font-size:12px;font-weight:500;color:#334155;">{{ $r->warehouse?->name ?? '—' }}</span>
                                            @if($r->warehouse?->is_central)
                                                <span class="badge" style="background:#eff6ff;color:#2563eb;border:1px solid #bfdbfe;font-size:9.5px;padding:1px 5px;border-radius:4px;font-weight:700;">Pusat</span>
                                            @else
                                                <span class="badge" style="background:#fff7ed;color:#c2410c;border:1px solid #fed7aa;font-size:9.5px;padding:1px 5px;border-radius:4px;font-weight:700;">Proyek</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="nowrap text-muted" style="font-size:12px;">
                                        <x-lucide-calendar class="text-muted me-1" style="font-size:10.5px;" />
                                        {{ $r->receipt_date ? \Carbon\Carbon::parse($r->receipt_date)->format('d/m/Y') : '—' }}
                                    </td>
                                    <td>
                                        @if($r->invoice_number)
                                            <code style="font-size:11px;background:#f1f5f9;color:#334155;padding:2px 6px;border-radius:4px;border:1px solid #e2e8f0;">
                                                {{ $r->invoice_number }}
                                            </code>
                                        @else
                                            <span class="text-muted" style="font-size:11.5px;">—</span>
                                        @endif
                                    </td>
                                    <td style="text-align:center;" class="nowrap">
                                        @if($r->status === 'confirmed')
                                            <span class="badge" style="background:#ecfdf5;color:#047857;border:1px solid #a7f3d0;font-size:10.5px;padding:2px 8px;border-radius:12px;font-weight:600;">
                                                <x-lucide-circle-check class="me-1" /> Dikonfirmasi
                                            </span>
                                        @else
                                            <span class="badge" style="background:#fffbeb;color:#b45309;border:1px solid #fde68a;font-size:10.5px;padding:2px 8px;border-radius:12px;font-weight:600;">
                                                <x-lucide-clock class="me-1" /> Draft
                                            </span>
                                        @endif
                                    </td>
                                    <td style="text-align:center;">
                                        <a href="{{ route('goods-receipts.show', $r) }}"
                                            class="btn btn-sm btn-light border" title="Lihat Rincian Penerimaan"
                                            style="width:28px;height:28px;padding:0;display:inline-flex;align-items:center;justify-content:center;border-radius:5px;font-size:11px;color:#475569;">
                                            <x-lucide-eye />
                                        </a>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <div class="card" style="border:1px solid #e2e8f0;border-radius:10px;background:#ffffff;box-shadow:0 2px 6px -1px rgba(0,0,0,0.03);overflow:hidden;">
            <div class="empty-state" style="padding:36px 16px;text-align:center;">
                <x-lucide-package-check style="font-size:32px;color:#cbd5e1;margin-bottom:8px;" />
                <h3 style="font-size:14px;color:#475569;margin-bottom:3px;">Belum Ada Data Penerimaan Barang</h3>
                <p style="font-size:12px;color:#94a3b8;margin:0;">Catat penerimaan barang baru dari supplier dengan klik tombol di atas.</p>
            </div>
        </div>
    @endif

    @if($receipts->hasPages())
    <div style="padding:10px 16px;border-top:1px solid #f1f5f9;background:#fafafa;">
        {{ $receipts->links() }}
    </div>
    @endif
        </div>
    </div>

    @push('scripts')
    <script>
        function toggleDateGroup(groupId) {
            const el = document.getElementById(groupId);
            const icon = document.getElementById('icon-' + groupId);
            if (!el) return;

            if (el.style.display === 'none') {
                el.style.display = 'block';
                if (icon) icon.style.transform = 'rotate(0deg)';
            } else {
                el.style.display = 'none';
                if (icon) icon.style.transform = 'rotate(180deg)';
            }
        }

        function toggleAllGroups(show) {
            document.querySelectorAll('.date-group-content').forEach(function(content) {
                content.style.display = show ? 'block' : 'none';
            });
            document.querySelectorAll('[id^="icon-gr-week-"]').forEach(function(icon) {
                icon.style.transform = show ? 'rotate(0deg)' : 'rotate(180deg)';
            });
        }

        function toggleNotaDateGroup(groupId) {
            const el = document.getElementById(groupId);
            const icon = document.getElementById('icon-' + groupId);
            if (!el) return;
            if (el.style.display === 'none') {
                el.style.display = 'block';
                if (icon) icon.style.transform = 'rotate(0deg)';
            } else {
                el.style.display = 'none';
                if (icon) icon.style.transform = 'rotate(180deg)';
            }
        }

        function toggleAllNotaGroups(show) {
            document.querySelectorAll('.nota-group-content').forEach(function(content) {
                content.style.display = show ? 'block' : 'none';
            });
            document.querySelectorAll('[id^="icon-nota-week-"]').forEach(function(icon) {
                icon.style.transform = show ? 'rotate(0deg)' : 'rotate(180deg)';
            });
        }
    </script>
    @endpush
</x-app-layout>
