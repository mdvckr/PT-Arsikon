<x-app-layout>
    <x-slot name="title">PO Lapangan</x-slot>

    <div class="flex flex-wrap justify-between items-center gap-3 mb-4">
        <div>
            <h2 style="font-size:20px;font-weight:700;color:#0f172a;">PO Lapangan</h2>
            <p class="text-muted" style="font-size:13px;">Pengajuan dan approval PO Lapangan dari proyek ke gudang pusat</p>
        </div>
        <div class="flex flex-wrap gap-2 items-center">
            <button type="button"
                    id="btnTriggerExportExcelMr"
                    onclick="openExportExcelMrModal()"
                    class="btn btn-secondary border shadow-sm flex items-center gap-1.5 font-semibold text-emerald-800"
                    style="background:#f0fdf4;border-color:#bbf7d0;cursor:pointer;border-radius:6px;padding:6px 11px;font-size:12.5px;"
                    title="Export Rekapitulasi PO Lapangan ke Excel per Minggu">
                <x-lucide-file-spreadsheet class="text-emerald-600 w-4 h-4" />
                <span>Export Excel</span>
            </button>

            <a href="{{ route('material-requests.weekly-report', array_filter(['project_id' => request('project_id')])) }}"
               target="_blank"
               class="btn btn-secondary border shadow-sm flex items-center gap-1.5 font-semibold text-slate-800"
               style="background:#f8fafc;border-color:#cbd5e1;border-radius:6px;padding:6px 11px;font-size:12.5px;"
               title="Cetak Rekapitulasi PO Lapangan Minggu Berjalan">
                <x-lucide-printer class="text-primary w-4 h-4" />
                <span>Cetak PO Lapangan Minggu Ini</span>
                <span class="badge badge-primary text-xs ml-1" style="font-size:10.5px;padding:2px 6px;">W{{ \Carbon\Carbon::now('Asia/Jakarta')->weekOfMonth }}</span>
            </a>

            @can('create material requests')
                <a href="{{ route('material-requests.create') }}" class="btn btn-primary" style="background:#ea580c;border-color:#ea580c;color:#ffffff;font-weight:600;display:inline-flex;align-items:center;gap:6px;border-radius:6px;padding:6px 13px;font-size:12.5px;box-shadow:0 2px 4px rgba(234,88,12,0.25);">
                    <x-lucide-plus class="w-4 h-4" /> Buat PO Lapangan
                </a>
            @endcan
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success mb-4" style="background:#ecfdf5;border:1px solid #10b981;color:#065f46;padding:12px 16px;border-radius:8px;">
            <x-lucide-circle-check class="me-2" />{{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger mb-4" style="background:#fef2f2;border:1px solid #ef4444;color:#991b1b;padding:12px 16px;border-radius:8px;">
            <x-lucide-circle-alert class="me-2" />{{ session('error') }}
        </div>
    @endif

    <div class="card mb-4" style="padding:16px 20px;">
        <div class="mb-3">
            <span class="font-bold text-slate-800" style="font-size:16px;">
                <x-lucide-layers class="text-primary me-2" />Daftar PO Lapangan per Tanggal
            </span>
            <p class="text-muted text-xs mb-0">Permintaan dikelompokkan berdasarkan tanggal pembuatan/order agar rapi dan tidak menumpuk.</p>
        </div>

        <form method="GET" class="flex flex-wrap gap-2 items-center w-full">
            <div class="flex items-center gap-2" style="flex:1;min-width:240px;">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari No. PO / Pemohon / Barang..." class="form-control" style="flex:1;min-width:0;width:auto;padding:6px 10px;font-size:13px;">

                <button type="submit" class="btn btn-secondary btn-sm" title="Cari">
                    <x-lucide-search />
                </button>
            </div>

            <select name="project_id" class="form-control" style="width:auto;min-width:185px;max-width:260px;padding:6px 10px;font-size:13px;" onchange="this.form.submit()">
                @if($projects->count() !== 1)
                    <option value="">Semua Proyek</option>
                @endif
                @foreach($projects as $proj)
                    <option value="{{ $proj->id }}" {{ ($projects->count() === 1 || request('project_id') == $proj->id) ? 'selected' : '' }}>
                        {{ $proj->name }}
                    </option>
                @endforeach
            </select>

            <select name="status" class="form-control" style="width:175px;padding:6px 10px;font-size:13px;" onchange="this.form.submit()">
                <option value="">Semua Status</option>
                <option value="submitted" {{ request('status') === 'submitted' ? 'selected' : '' }}>Menunggu Persetujuan</option>
                <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Disetujui</option>
                <option value="partially_fulfilled" {{ request('status') === 'partially_fulfilled' ? 'selected' : '' }}>Sebagian Terpenuhi</option>
                <option value="fulfilled" {{ request('status') === 'fulfilled' ? 'selected' : '' }}>Selesai / Terpenuhi</option>
                <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Ditolak</option>
                <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Dibatalkan</option>
            </select>

            <input type="date" name="date" value="{{ request('date') }}" class="form-control" style="width:155px;padding:6px 10px;font-size:13px;" title="Filter Tanggal Tertentu" onchange="this.form.submit()">

            @if(request('date') || request('status') || request('search') || ($projects->count() > 1 && request('project_id')) || request('overdue'))
                <a href="{{ route('material-requests.index') }}" class="btn btn-light btn-sm" title="Reset Filter">
                    <x-lucide-x class="me-1" /> Reset
                </a>
            @endif
        </form>
    </div>

    {{-- Grouped by Date View --}}
    @if(isset($groupedRequests) && $groupedRequests->isNotEmpty())
        <div class="flex justify-end mb-3 gap-2">
            <button type="button" class="btn btn-sm btn-light" onclick="toggleAllGroups(true)">
                <x-lucide-maximize-2 class="me-1" /> Buka Semua
            </button>
            <button type="button" class="btn btn-sm btn-light" onclick="toggleAllGroups(false)">
                <x-lucide-minimize-2 class="me-1" /> Lipat Semua
            </button>
        </div>

        <div class="space-y-4">
            @foreach($groupedRequests as $dateKey => $mrGroup)
                @php
                    $isNoDate = $dateKey === 'Tanpa Tanggal';
                    $carbonDate = !$isNoDate ? \Carbon\Carbon::parse($dateKey, 'Asia/Jakarta') : null;
                    $isToday = $carbonDate ? $carbonDate->isToday() : false;
                    $dateTitle = $carbonDate ? $carbonDate->translatedFormat('l, d F Y') : 'Tanggal Tidak Ditentukan';

                    $groupId = 'group-' . md5($dateKey);
                    $waitingCount = $mrGroup->where('status', 'submitted')->count();
                    $approvedCount = $mrGroup->whereIn('status', ['approved', 'partially_fulfilled'])->count();
                    $doneCount = $mrGroup->where('status', 'fulfilled')->count();
                @endphp

                <div class="card overflow-hidden" style="border:1px solid {{ $isToday ? '#bfdbfe' : '#e2e8f0' }};box-shadow:0 1px 3px rgba(0,0,0,0.04);">
                    <!-- Header Tanggal Grup -->
                    <div class="card-header flex flex-wrap justify-between items-center cursor-pointer select-none gap-2"
                         style="background: {{ $isToday ? '#eff6ff' : '#f8fafc' }}; padding: 12px 18px; border-bottom: 1px solid #e2e8f0;"
                         onclick="toggleDateGroup('{{ $groupId }}')">

                        <div class="flex items-center gap-3">
                            <span class="text-primary font-bold" style="font-size:15px;">
                                <x-lucide-calendar-days class="me-2 text-primary" />{{ $dateTitle }}
                            </span>
                            @if($isToday)
                                <span class="badge badge-primary" style="font-size:11px;">Hari Ini</span>
                            @endif
                            <span class="badge badge-secondary" style="font-size:11px;">
                                {{ $mrGroup->count() }} PO Lapangan
                            </span>
                        </div>

                        <div class="flex items-center gap-4 text-xs">
                            @if($waitingCount > 0)
                                <div>
                                    <span class="text-muted">Menunggu:</span>
                                    <strong class="ms-1" style="color:#b45309;">{{ $waitingCount }}</strong>
                                </div>
                            @endif
                            <div>
                                <span class="text-muted">Diproses/Kirim:</span>
                                <strong class="text-primary font-semibold ms-1">{{ $approvedCount }}</strong>
                            </div>
                            <div>
                                <span class="text-muted">Selesai:</span>
                                <strong class="text-success font-semibold ms-1">{{ $doneCount }}</strong>
                            </div>

                            <button type="button" class="btn btn-sm btn-icon text-muted" id="btn-{{ $groupId }}" style="width:28px;height:28px;">
                                <x-lucide-chevron-up class="transition-transform duration-200" id="icon-{{ $groupId }}" />
                            </button>
                        </div>
                    </div>

                    <!-- Tabel PO Lapangan pada tanggal ini -->
                    <div id="{{ $groupId }}" class="table-wrap date-group-content">
                        <table class="data-table mb-0" style="font-size:12px;">
                            <thead>
                                <tr>
                                    <th style="width:4%;">#</th>
                                    <th style="width:16%;">No. PO Lapangan</th>
                                    <th style="width:14%;">Pemohon / ACC</th>
                                    <th style="width:19%;">Sumber → Proyek</th>
                                    <th style="width:23%;">Rincian Barang</th>
                                    <th style="width:10%;">Tgl Dibutuhkan</th>
                                    <th style="width:10%;text-align:center;">Status</th>
                                    <th style="width:4%;text-align:center;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($mrGroup as $j => $req)
                                <tr>
                                    <td class="text-muted">{{ $j + 1 }}</td>
                                    <td>
                                        <a href="{{ route('material-requests.show', $req) }}" class="font-semibold text-primary" style="text-decoration:none;font-size:12px;">
                                            <code>{{ $req->request_number }}</code>
                                        </a>
                                        <div class="text-muted" style="font-size:10.5px;margin-top:2px;">
                                            Order: {{ $req->created_at ? $req->created_at->timezone('Asia/Jakarta')->format('d/m/Y') : '-' }}
                                        </div>
                                        @if($req->purchaseOrders && $req->purchaseOrders->isNotEmpty())
                                            <div style="font-size:10px;margin-top:1px;color:#1d4ed8;font-weight:600;">
                                                PO: {{ $req->purchaseOrders->pluck('po_number')->implode(', ') }}
                                            </div>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="font-semibold" style="color:#0f172a;font-size:12px;">{{ $req->requestedBy?->name ?? '-' }}</div>
                                        <div class="text-muted" style="font-size:10.5px;margin-top:2px;">
                                            ACC: {{ $req->approvedBy?->name ?? '-' }}
                                        </div>
                                    </td>
                                    <td>
                                        <div style="font-size:11.5px;color:#334155;">{{ $req->fromWarehouse?->name ?? 'Pengadaan' }}</div>
                                        @if($req->toWarehouse)
                                            <div class="text-muted" style="font-size:10.5px;">→ {{ $req->toWarehouse->display_name }}</div>
                                            @if($req->toWarehouse->project)
                                                <div style="margin-top:2px;">
                                                    <span class="badge" style="background:#fff7ed;color:#c2410c;border:1px solid #fed7aa;font-size:10px;padding:1px 6px;border-radius:4px;display:inline-block;font-weight:600;">
                                                        🏢 {{ $req->toWarehouse->project->name }}
                                                    </span>
                                                </div>
                                            @endif
                                        @endif
                                    </td>
                                    <td>
                                        <div class="space-y-1">
                                            @foreach($req->items->take(3) as $mrItem)
                                                <div class="text-xs flex items-center gap-1" style="white-space:nowrap;">
                                                    <x-lucide-circle-check class="text-primary flex-shrink-0" style="font-size:9px;" />
                                                    <span>{{ $mrItem->displayName() }}</span>
                                                    <span class="text-muted">({{ format_quantity($mrItem->qty_requested) }} {{ $mrItem->displayUnit() }})</span>
                                                </div>
                                            @endforeach
                                            @if($req->items->count() > 3)
                                                <div class="text-muted text-xs italic">
                                                    + {{ $req->items->count() - 3 }} barang lainnya...
                                                </div>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="text-xs" style="color:#334155;white-space:nowrap;">
                                        <div>{{ $req->needed_at ? \Carbon\Carbon::parse($req->needed_at)->format('d/m/Y') : '-' }}</div>
                                        @if($req->is_overdue)
                                            <span class="badge" style="background:#fef2f2;color:#b91c1c;border:1px solid #fecaca;font-size:9.5px;padding:1px 5px;border-radius:4px;display:inline-block;margin-top:2px;font-weight:600;">
                                                <x-lucide-triangle-alert class="me-1" />Terlambat
                                            </span>
                                        @endif
                                    </td>
                                    <td class="text-center" style="white-space:nowrap;">
                                        @if($req->status === 'draft')
                                            <span class="badge" style="background:#f1f5f9;color:#64748b;border:1px solid #cbd5e1;font-size:10.5px;padding:2px 7px;border-radius:12px;font-weight:600;"><x-lucide-file class="me-1" style="font-size:9px;" />Draft</span>
                                        @elseif($req->status === 'submitted')
                                            <span class="badge" style="background:#fffbeb;color:#b45309;border:1px solid #fde68a;font-size:10.5px;padding:2px 7px;border-radius:12px;font-weight:600;"><x-lucide-clock class="me-1" style="font-size:9px;" />Menunggu</span>
                                        @elseif($req->status === 'approved')
                                            @if($req->purchaseOrders && $req->purchaseOrders->isNotEmpty())
                                                <span class="badge" style="background:#fffbeb;color:#b45309;border:1px solid #fde68a;font-size:10.5px;padding:2px 7px;border-radius:12px;font-weight:600;" title="PO Vendor sudah terbit, menunggu kedatangan barang"><x-lucide-clock class="me-1" style="font-size:9px;" />Menunggu Kiriman</span>
                                            @else
                                                <span class="badge" style="background:#ecfdf5;color:#047857;border:1px solid #a7f3d0;font-size:10.5px;padding:2px 7px;border-radius:12px;font-weight:600;"><x-lucide-check class="me-1" style="font-size:9px;" />Disetujui</span>
                                            @endif
                                        @elseif($req->status === 'partially_fulfilled')
                                            <span class="badge" style="background:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe;font-size:10.5px;padding:2px 7px;border-radius:12px;font-weight:600;"><x-lucide-truck class="me-1" style="font-size:9px;" />Sebagian</span>
                                        @elseif($req->status === 'fulfilled')
                                            <span class="badge" style="background:#ecfdf5;color:#047857;border:1px solid #a7f3d0;font-size:10.5px;padding:2px 7px;border-radius:12px;font-weight:600;"><x-lucide-check-check class="me-1" style="font-size:9px;" />Selesai</span>
                                        @elseif($req->status === 'rejected')
                                            <span class="badge" style="background:#fef2f2;color:#b91c1c;border:1px solid #fecaca;font-size:10.5px;padding:2px 7px;border-radius:12px;font-weight:600;"><x-lucide-x class="me-1" style="font-size:9px;" />Ditolak</span>
                                        @elseif($req->status === 'cancelled')
                                            <span class="badge" style="background:#f1f5f9;color:#64748b;border:1px solid #cbd5e1;font-size:10.5px;padding:2px 7px;border-radius:12px;font-weight:600;"><x-lucide-ban class="me-1" style="font-size:9px;" />Dibatalkan</span>
                                        @else
                                            <span class="badge" style="background:#f1f5f9;color:#64748b;border:1px solid #cbd5e1;font-size:10.5px;padding:2px 7px;border-radius:12px;font-weight:600;">{{ $req->status }}</span>
                                        @endif
                                    </td>
                                    <td class="text-center" style="white-space:nowrap;">
                                        <div class="flex justify-center gap-1">
                                            <a href="{{ route('material-requests.show', $req) }}" class="btn btn-sm btn-secondary btn-icon" title="Lihat Detail">
                                                <x-lucide-eye />
                                            </a>
                                            @if(!auth()->user()->hasRole('Owner') && in_array($req->status, ['submitted', 'draft']) && ($req->requested_by_user_id === auth()->id() || auth()->user()->hasRole('Admin Pusat')))
                                                <a href="{{ route('material-requests.edit', $req) }}" class="btn btn-sm btn-outline-warning btn-icon" title="Edit PO Lapangan">
                                                    <x-lucide-pencil />
                                                </a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endforeach
        </div>

        @if($requests->hasPages())
            <div class="card-footer mt-4" style="background:#fff;border:1px solid #e2e8f0;border-radius:8px;padding:12px 16px;">
                {{ $requests->links() }}
            </div>
        @endif
    @else
        <div class="card text-center py-8" style="padding:40px 20px;">
            <x-lucide-file-plus class="text-muted mb-3" style="font-size:36px;color:#94a3b8;" />
            <h4 class="font-semibold text-slate-700 mb-1">Belum Ada PO Lapangan</h4>
            <p class="text-muted text-sm mb-4">Tidak ada PO Lapangan yang sesuai dengan filter atau belum ada pengajuan yang dibuat.</p>
            @can('create material requests')
                <div>
                    <a href="{{ route('material-requests.create') }}" class="btn btn-primary" style="background:#ea580c;border-color:#ea580c;color:#ffffff;font-weight:600;display:inline-flex;align-items:center;gap:6px;border-radius:6px;padding:8px 16px;font-size:13px;box-shadow:0 2px 4px rgba(234,88,12,0.25);">
                        <x-lucide-plus class="w-4 h-4" /> Buat PO Lapangan Pertama
                    </a>
                </div>
            @endcan
        </div>
    @endif

    <!-- Modal Export Excel Mingguan PO Lapangan -->
    <div class="modal-overlay" id="modalExportExcelMr" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,0.65);backdrop-filter:blur(4px);z-index:9999;align-items:center;justify-content:center;padding:16px;">
        <div class="modal-box" style="background:#ffffff;border-radius:14px;width:100%;max-width:520px;max-height:90vh;overflow-y:auto;box-shadow:0 25px 50px -12px rgba(0,0,0,0.25);border:1px solid #e2e8f0;">
            <div class="modal-header" style="padding:18px 22px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;gap:12px;">
                <div style="background:#dcfce7;color:#059669;width:38px;height:38px;border-radius:10px;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                    <x-lucide-file-spreadsheet style="width:20px;height:20px;" />
                </div>
                <div style="flex:1;">
                    <h3 class="modal-title" style="margin:0;font-size:16px;font-weight:700;color:#0f172a;">Export Rekap PO Lapangan ke Excel</h3>
                    <p style="font-size:12px;color:#64748b;margin:2px 0 0 0;">Dikelompokkan per minggu (W1, W2, W3...) secara rapi</p>
                </div>
                <button type="button" class="btn-close-modal" onclick="closeExportExcelMrModal()" style="background:none;border:none;cursor:pointer;color:#94a3b8;font-size:18px;padding:4px 8px;line-height:1;">
                    <x-lucide-x />
                </button>
            </div>

            <form action="{{ route('material-requests.export-weekly-excel') }}" method="GET" target="_blank">
                <div class="modal-body" style="padding:22px;display:flex;flex-direction:column;gap:16px;">
                    <div>
                        <label class="form-label" style="font-weight:600;font-size:13px;color:#334155;margin-bottom:6px;display:block;">Cakupan Periode Rekap</label>
                        <select name="scope" class="form-control" style="width:100%;padding:8px 12px;font-size:13px;border-radius:6px;border:1px solid #cbd5e1;background:#fff;">
                            <option value="month" selected>1 Bulan Penuh (Dikelompokkan per Minggu: W1, W2, W3...)</option>
                            <option value="single_week">1 Minggu Tertentu Saja</option>
                        </select>
                    </div>

                    <div>
                        <label class="form-label" style="font-weight:600;font-size:13px;color:#334155;margin-bottom:6px;display:block;">Tanggal / Bulan Acuan</label>
                        <input type="date" name="date" value="{{ date('Y-m-d') }}" class="form-control" style="width:100%;padding:8px 12px;font-size:13px;border-radius:6px;border:1px solid #cbd5e1;background:#fff;" required>
                        <p style="font-size:11.5px;color:#94a3b8;margin-top:4px;margin-bottom:0;">Sistem otomatis mengambil periode minggu atau bulan dari tanggal ini.</p>
                    </div>

                    <div>
                        <label class="form-label" style="font-weight:600;font-size:13px;color:#334155;margin-bottom:6px;display:block;">Filter Proyek</label>
                        <select name="project_id" class="form-control" style="width:100%;padding:8px 12px;font-size:13px;border-radius:6px;border:1px solid #cbd5e1;background:#fff;">
                            @if($projects->count() !== 1)
                                <option value="">Semua Proyek</option>
                            @endif
                            @foreach($projects as $p)
                                <option value="{{ $p->id }}" {{ ($projects->count() === 1 || request('project_id') == $p->id) ? 'selected' : '' }}>{{ $p->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="form-label" style="font-weight:600;font-size:13px;color:#334155;margin-bottom:6px;display:block;">Filter Status PO Lapangan</label>
                        <select name="status" class="form-control" style="width:100%;padding:8px 12px;font-size:13px;border-radius:6px;border:1px solid #cbd5e1;background:#fff;">
                            <option value="">Semua Status</option>
                            <option value="submitted">Menunggu Persetujuan</option>
                            <option value="approved">Disetujui</option>
                            <option value="partially_fulfilled">Sebagian Terpenuhi</option>
                            <option value="fulfilled">Selesai / Terpenuhi</option>
                            <option value="rejected">Ditolak</option>
                            <option value="cancelled">Dibatalkan</option>
                        </select>
                    </div>
                </div>

                <div class="modal-footer" style="padding:16px 22px;border-top:1px solid #f1f5f9;display:flex;justify-content:flex-end;gap:10px;background:#f8fafc;border-bottom-left-radius:14px;border-bottom-right-radius:14px;">
                    <button type="button" onclick="closeExportExcelMrModal()" class="btn btn-secondary" style="height:36px;padding:0 16px;border-radius:6px;font-size:13px;">
                        Batal
                    </button>
                    <button type="submit" class="btn btn-primary" style="background:#059669;border-color:#059669;color:#ffffff;font-weight:600;height:36px;padding:0 18px;border-radius:6px;display:inline-flex;align-items:center;gap:6px;font-size:13px;">
                        <x-lucide-download style="width:15px;height:15px;" /> Unduh File Excel (.xlsx)
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openExportExcelMrModal() {
            var modal = document.getElementById('modalExportExcelMr');
            if (modal) {
                modal.style.setProperty('display', 'flex', 'important');
                modal.classList.add('show');
            }
        }

        function closeExportExcelMrModal() {
            var modal = document.getElementById('modalExportExcelMr');
            if (modal) {
                modal.style.setProperty('display', 'none', 'important');
                modal.classList.remove('show');
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            var modal = document.getElementById('modalExportExcelMr');
            if (modal) {
                modal.addEventListener('click', function(e) {
                    if (e.target === modal) {
                        closeExportExcelMrModal();
                    }
                });
            }
        });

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
            document.querySelectorAll('[id^="icon-group-"]').forEach(function(icon) {
                icon.style.transform = show ? 'rotate(0deg)' : 'rotate(180deg)';
            });
        }
    </script>
</x-app-layout>
