<x-app-layout>
    <x-slot name="title">Pemakaian Material Lapangan</x-slot>

    @push('styles')
    <style>
        .usage-filter-bar {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 14px 16px;
        }

        .usage-filter-grid {
            display: grid;
            grid-template-columns: 1.6fr 1.1fr 0.85fr 0.85fr auto;
            gap: 10px;
            align-items: end;
        }

        .usage-filter-grid .form-label {
            display: block;
            font-size: 11px;
            font-weight: 600;
            color: #475569;
            margin-bottom: 4px;
        }

        .usage-filter-grid .form-control {
            height: 36px;
            padding: 6px 10px;
            font-size: 12.5px;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            background: #ffffff;
            color: #0f172a;
            width: 100%;
            box-sizing: border-box;
        }

        .usage-filter-grid .form-control:focus {
            border-color: #0f172a;
            outline: none;
        }

        .usage-week-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            overflow: hidden;
        }

        .usage-week-header {
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            padding: 12px 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            cursor: pointer;
            user-select: none;
            flex-wrap: wrap;
        }

        .usage-week-header:hover {
            background: #f1f5f9;
        }

        .usage-day-bar {
            padding: 10px 16px;
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 12px;
        }

        .usage-table {
            width: 100%;
            border-collapse: collapse;
        }

        .usage-table th {
            padding: 9px 14px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #64748b;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            white-space: nowrap;
            text-align: left;
        }

        .usage-table td {
            padding: 11px 14px;
            vertical-align: middle;
            border-bottom: 1px solid #f1f5f9;
            font-size: 12.5px;
            color: #0f172a;
        }

        .usage-table tbody tr.usage-main-row:hover {
            background: #f8fafc;
        }

        .usage-drawer-row td {
            background: #f8fafc;
            padding: 10px 16px 12px 40px;
            border-bottom: 1px solid #e2e8f0;
        }

        @media (max-width: 1024px) {
            .usage-filter-grid {
                grid-template-columns: 1fr 1fr;
            }
        }

        @media (max-width: 640px) {
            .usage-filter-grid {
                grid-template-columns: 1fr;
            }
            .usage-page-header {
                flex-direction: column;
                align-items: flex-start !important;
                gap: 10px;
            }
        }
    </style>
    @endpush

    <div class="space-y-4">
        {{-- 1. Header Halaman --}}
        <div class="flex items-center justify-between usage-page-header">
            <div>
                <h2 style="font-size:17px;font-weight:700;color:#0f172a;margin:0;letter-spacing:-0.01em;">
                    Pemakaian Material Lapangan
                </h2>
                <p style="font-size:12.5px;color:#64748b;margin:2px 0 0;">
                    Catatan pengeluaran barang &amp; material ke mandor atau pekerja proyek
                </p>
            </div>
            @can('create material usages')
            <a href="{{ route('material-usages.create') }}"
               class="btn btn-sm"
               style="background:#ea580c;color:#ffffff;border:none;border-radius:7px;padding:8px 14px;font-size:12.5px;font-weight:600;display:inline-flex;align-items:center;gap:6px;text-decoration:none;">
                <x-lucide-plus style="width:15px;height:15px;" />
                <span>Catat Pengeluaran</span>
            </a>
            @endcan
        </div>

        {{-- Alerts --}}
        @if (session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-2.5 rounded-lg text-xs font-medium flex items-center gap-2">
            <x-lucide-circle-check style="width:16px;height:16px;" class="text-emerald-700 flex-shrink-0" />
            <span>{{ session('success') }}</span>
        </div>
        @endif

        @if (session('error'))
        <div class="bg-red-50 border border-red-200 text-red-800 px-4 py-2.5 rounded-lg text-xs font-medium flex items-center gap-2">
            <x-lucide-circle-alert style="width:16px;height:16px;" class="text-red-700 flex-shrink-0" />
            <span>{{ session('error') }}</span>
        </div>
        @endif

        {{-- 2. Filter Bar --}}
        <div class="usage-filter-bar">
            <form method="GET" action="{{ route('material-usages.index') }}" class="usage-filter-grid">
                <div>
                    <label class="form-label">Pencarian</label>
                    <div style="position:relative;">
                        <x-lucide-search style="position:absolute;left:10px;top:50%;transform:translateY(-50%);width:14px;height:14px;color:#94a3b8;pointer-events:none;" />
                        <input type="text" name="search" value="{{ request('search') }}" class="form-control"
                               placeholder="Cari no. pemakaian, pemakai, material..."
                               style="padding-left:32px;">
                    </div>
                </div>

                <div>
                    <label class="form-label">Gudang / Site</label>
                    <select name="warehouse_id" class="form-control">
                        <option value="">Semua Gudang</option>
                        @foreach($warehouses as $wh)
                        <option value="{{ $wh->id }}" {{ request('warehouse_id') == $wh->id ? 'selected' : '' }}>
                            {{ $wh->name }} {{ $wh->is_central ? '(Pusat)' : '' }}
                        </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="form-label">Dari Tanggal</label>
                    <input type="date" name="start_date" value="{{ request('start_date') }}" class="form-control">
                </div>

                <div>
                    <label class="form-label">Sampai Tanggal</label>
                    <input type="date" name="end_date" value="{{ request('end_date') }}" class="form-control">
                </div>

                <div style="display:flex;gap:6px;align-items:center;">
                    <button type="submit" class="btn btn-sm"
                            style="height:36px;padding:0 14px;background:#0f172a;color:#ffffff;border:none;border-radius:7px;font-size:12px;font-weight:600;display:inline-flex;align-items:center;gap:5px;">
                        <x-lucide-filter style="width:13px;height:13px;" />
                        <span>Terapkan</span>
                    </button>
                    @if(request()->hasAny(['search', 'warehouse_id', 'start_date', 'end_date']) && array_filter(request()->only(['search', 'warehouse_id', 'start_date', 'end_date'])))
                    <a href="{{ route('material-usages.index') }}" class="btn btn-sm"
                       style="height:36px;padding:0 12px;background:#ffffff;color:#475569;border:1px solid #cbd5e1;border-radius:7px;font-size:12px;font-weight:500;display:inline-flex;align-items:center;text-decoration:none;">
                        Reset
                    </a>
                    @endif
                </div>
            </form>
        </div>

        {{-- 3. Daftar Mingguan -> Harian -> Tabel Pemakaian --}}
        @forelse($groupedUsages as $weekLabel => $dailyGroups)
            @php
                $weekFlat = $dailyGroups->flatten(1);
                $weekUsagesCount = $weekFlat->count();
                $weekItemsCount = $weekFlat->sum(fn($u) => $u->items->count());
                $weekId = 'week-' . \Illuminate\Support\Str::slug($weekLabel);
                $isFirstWeek = $loop->first;
                $firstWeekDate = \Carbon\Carbon::parse($weekFlat->first()->usage_date);
                $weekStartParam = $firstWeekDate->copy()->startOfWeek(\Carbon\Carbon::MONDAY)->format('Y-m-d');
                $weekEndParam = $firstWeekDate->copy()->endOfWeek(\Carbon\Carbon::SUNDAY)->format('Y-m-d');
            @endphp

            <div class="usage-week-card">
                {{-- Header Minggu --}}
                <div class="usage-week-header" onclick="toggleWeekAccordion('{{ $weekId }}')">
                    <div>
                        <div style="font-weight:700;font-size:13.5px;color:#0f172a;">
                            {{ $weekLabel }}
                        </div>
                        <div style="font-size:11.5px;color:#64748b;margin-top:2px;">
                            {{ $weekUsagesCount }} Transaksi &middot; {{ $weekItemsCount }} Jenis Material
                        </div>
                    </div>

                    <div style="display:flex;align-items:center;gap:10px;">
                        <a href="{{ route('material-usages.export-weekly', array_filter(['week_start' => $weekStartParam, 'week_end' => $weekEndParam, 'warehouse_id' => request('warehouse_id'), 'search' => request('search')])) }}"
                           onclick="event.stopPropagation();"
                           title="Export Excel Minggu Ini"
                           style="background:#ffffff;color:#15803d;border:1px solid #bbf7d0;font-size:11.5px;padding:5px 11px;border-radius:6px;font-weight:600;display:inline-flex;align-items:center;gap:5px;text-decoration:none;">
                            <x-lucide-file-spreadsheet style="width:14px;height:14px;" />
                            <span>Export Excel</span>
                        </a>
                        <div id="icon-{{ $weekId }}" style="color:#64748b;transition:transform 0.2s ease;{{ $isFirstWeek ? '' : 'transform:rotate(-90deg);' }}">
                            <x-lucide-chevron-down style="width:18px;height:18px;" />
                        </div>
                    </div>
                </div>

                {{-- Body Minggu --}}
                <div id="body-{{ $weekId }}" style="{{ $isFirstWeek ? '' : 'display:none;' }}">
                    @foreach($dailyGroups as $dayLabel => $dayUsages)
                        <div class="usage-day-bar">
                            <span style="font-weight:600;color:#1e293b;">{{ $dayLabel }}</span>
                            <span style="font-size:11.5px;color:#64748b;">{{ $dayUsages->count() }} Transaksi</span>
                        </div>

                        <div style="overflow-x:auto;">
                            <table class="usage-table">
                                <thead>
                                    <tr>
                                        <th style="width:165px;">No. Pemakaian</th>
                                        <th style="min-width:170px;">Pemakai &amp; Pekerjaan</th>
                                        <th style="min-width:160px;">Gudang</th>
                                        <th style="min-width:230px;">Material Dikeluarkan</th>
                                        <th style="width:105px;text-align:center;">Status</th>
                                        <th style="width:150px;">Petugas</th>
                                        <th style="width:86px;text-align:center;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($dayUsages as $usage)
                                    @php
                                        $rowId = 'row-items-' . $usage->id;
                                        $firstItem = $usage->items->first();
                                        $extraCount = max(0, $usage->items->count() - 1);
                                    @endphp
                                    <tr class="usage-main-row" style="{{ $usage->status === 'cancelled' ? 'opacity:0.6;' : '' }}">
                                        <td>
                                            <a href="{{ route('material-usages.show', $usage) }}"
                                               style="font-weight:600;font-family:ui-monospace,SFMono-Regular,Consolas,monospace;font-size:12px;color:#0f172a;text-decoration:none;"
                                               class="hover:underline">
                                                {{ $usage->usage_number }}
                                            </a>
                                            @if($usage->materialRequest)
                                                <div style="font-size:11px;color:#64748b;margin-top:2px;">
                                                    MR: <a href="{{ route('material-requests.show', $usage->materialRequest) }}" style="color:#475569;text-decoration:underline;">#{{ $usage->materialRequest->request_number }}</a>
                                                </div>
                                            @endif
                                        </td>

                                        <td>
                                            <div style="font-weight:600;color:#0f172a;">{{ $usage->recipient_name }}</div>
                                            <div style="font-size:11px;color:#64748b;margin-top:1px;">
                                                {{ $usage->job_section ?: 'Pekerjaan Umum' }}
                                            </div>
                                        </td>

                                        <td style="color:#334155;">
                                            {{ $usage->warehouse?->name ?? '-' }}
                                        </td>

                                        <td>
                                            @if($firstItem)
                                                <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;">
                                                    <div>
                                                        <span style="font-weight:600;color:#0f172a;">{{ $firstItem->displayName() }}</span>
                                                        <span style="color:#475569;font-size:12px;margin-left:4px;font-variant-numeric:tabular-nums;">
                                                            ({{ format_quantity($firstItem->quantity) }} {{ $firstItem->displayUnit() }})
                                                        </span>
                                                    </div>
                                                    @if($extraCount > 0 || $usage->items->count() > 0)
                                                        <button type="button" onclick="toggleUsageItems('{{ $rowId }}')"
                                                                style="background:none;border:none;padding:2px 4px;font-size:11px;font-weight:600;color:#475569;cursor:pointer;display:inline-flex;align-items:center;gap:2px;white-space:nowrap;"
                                                                title="Lihat semua rincian item">
                                                            <span>{{ $extraCount > 0 ? "+{$extraCount} lainnya" : 'Rincian' }}</span>
                                                            <x-lucide-chevron-down id="icon-item-{{ $rowId }}" style="width:12px;height:12px;transition:transform 0.15s ease;" />
                                                        </button>
                                                    @endif
                                                </div>
                                            @else
                                                <span style="color:#94a3b8;">-</span>
                                            @endif
                                        </td>

                                        <td style="text-align:center;">
                                            @if($usage->status === 'cancelled')
                                                <span style="display:inline-block;padding:2px 8px;border-radius:4px;font-size:11px;font-weight:600;background:#fef2f2;color:#b91c1c;border:1px solid #fecaca;">
                                                    Dibatalkan
                                                </span>
                                            @else
                                                <span style="display:inline-block;padding:2px 8px;border-radius:4px;font-size:11px;font-weight:600;background:#f0fdf4;color:#15803d;border:1px solid #bbf7d0;">
                                                    Selesai
                                                </span>
                                            @endif
                                        </td>

                                        <td style="color:#64748b;font-size:12px;">
                                            {{ $usage->issuedBy?->name ?? '-' }}
                                        </td>

                                        <td style="text-align:center;">
                                            <div style="display:inline-flex;align-items:center;gap:4px;">
                                                <a href="{{ route('material-usages.show', $usage) }}"
                                                   class="btn btn-sm btn-light border"
                                                   title="Lihat Detail"
                                                   style="width:28px;height:28px;padding:0;border-radius:6px;display:inline-flex;align-items:center;justify-content:center;color:#334155;background:#ffffff;">
                                                    <x-lucide-eye style="width:13px;height:13px;" />
                                                </a>
                                                @if($usage->status !== 'cancelled')
                                                <a href="{{ route('material-usages.print', $usage) }}"
                                                   target="_blank"
                                                   class="btn btn-sm btn-light border"
                                                   title="Cetak Pemakaian Material"
                                                   style="width:28px;height:28px;padding:0;border-radius:6px;display:inline-flex;align-items:center;justify-content:center;color:#334155;background:#ffffff;">
                                                    <x-lucide-printer style="width:13px;height:13px;" />
                                                </a>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>

                                    {{-- Drawer Rincian Item (Flat Inset, Tanpa Nested Card) --}}
                                    <tr id="{{ $rowId }}" class="usage-drawer-row" style="display:none;">
                                        <td colspan="7">
                                            <div style="font-size:11.5px;font-weight:600;color:#475569;margin-bottom:6px;">
                                                Rincian Item (#{{ $usage->usage_number }})
                                            </div>
                                            <table style="width:100%;font-size:12px;border-collapse:collapse;">
                                                <thead>
                                                    <tr style="border-bottom:1px solid #cbd5e1;color:#64748b;text-align:left;font-size:11px;">
                                                        <th style="padding:4px 8px 4px 0;width:30px;">#</th>
                                                        <th style="padding:4px 8px;">Nama Material</th>
                                                        <th style="padding:4px 8px;text-align:right;width:140px;">Jumlah Keluar</th>
                                                        <th style="padding:4px 8px;">Keterangan</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach($usage->items as $idx => $it)
                                                    <tr style="border-bottom:1px dashed #e2e8f0;">
                                                        <td style="padding:5px 8px 5px 0;color:#94a3b8;">{{ $idx + 1 }}</td>
                                                        <td style="padding:5px 8px;font-weight:600;color:#0f172a;">
                                                            {{ $it->displayName() }}
                                                            @if($it->isCustom())
                                                                <span style="font-size:10px;font-weight:500;color:#64748b;margin-left:4px;">(Custom)</span>
                                                            @endif
                                                        </td>
                                                        <td style="padding:5px 8px;text-align:right;font-weight:600;color:#0f172a;font-variant-numeric:tabular-nums;">
                                                            {{ format_quantity($it->quantity) }} {{ $it->displayUnit() }}
                                                        </td>
                                                        <td style="padding:5px 8px;color:#64748b;">
                                                            {{ $it->notes ?: '-' }}
                                                        </td>
                                                    </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endforeach
                </div>
            </div>
        @empty
            <div style="background:#ffffff;border:1px solid #e2e8f0;border-radius:10px;text-align:center;padding:42px 16px;color:#64748b;">
                <x-lucide-inbox style="width:28px;height:28px;color:#94a3b8;margin:0 auto 8px;" />
                <div style="font-size:13.5px;font-weight:600;color:#334155;">Belum Ada Riwayat Pemakaian Material</div>
                <div style="font-size:12px;color:#94a3b8;margin-top:2px;">Gunakan tombol '+ Catat Pengeluaran' untuk memulai pencatatan baru.</div>
            </div>
        @endforelse

        @if($usages->hasPages())
        <div style="padding:10px 14px;background:#ffffff;border:1px solid #e2e8f0;border-radius:10px;">
            {{ $usages->links() }}
        </div>
        @endif
    </div>

    @push('scripts')
    <script>
        function toggleWeekAccordion(weekId) {
            const body = document.getElementById('body-' + weekId);
            const icon = document.getElementById('icon-' + weekId);
            if (!body || !icon) return;
            if (body.style.display === 'none') {
                body.style.display = 'block';
                icon.style.transform = 'rotate(0deg)';
            } else {
                body.style.display = 'none';
                icon.style.transform = 'rotate(-90deg)';
            }
        }

        function toggleUsageItems(rowId) {
            const row = document.getElementById(rowId);
            const icon = document.getElementById('icon-item-' + rowId);
            if (!row) return;
            if (row.style.display === 'none') {
                row.style.display = 'table-row';
                if (icon) icon.style.transform = 'rotate(180deg)';
            } else {
                row.style.display = 'none';
                if (icon) icon.style.transform = 'rotate(0deg)';
            }
        }
    </script>
    @endpush
</x-app-layout>
