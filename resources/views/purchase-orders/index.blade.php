<x-app-layout>
    <x-slot name="title">Purchase Order</x-slot>

    @php
        $canViewPrice = auth()->user() ? auth()->user()->canViewPoPrice() : false;
    @endphp

    <div class="flex justify-between items-center mb-4">
        <div>
            <h2 style="font-size:20px;font-weight:700;color:#0f172a;">Purchase Order</h2>
            <p class="text-muted" style="font-size:13px;">Manajemen Pesanan Pembelian</p>
        </div>
        <div class="flex gap-2 items-center">
            <button type="button" 
                    id="btnTriggerExportExcelPo"
                    onclick="openExportExcelPoModal()"
                    class="btn btn-secondary border shadow-sm flex items-center gap-1.5 font-semibold text-emerald-800"
                    style="background:#f0fdf4;border-color:#bbf7d0;cursor:pointer;border-radius:6px;padding:6px 12px;font-size:13px;"
                    title="Export Rekapitulasi Purchase Order ke Excel dengan Foto">
                <x-lucide-file-spreadsheet class="text-emerald-600 w-4 h-4" />
                <span>Export Excel PO</span>
            </button>

            <a href="{{ route('purchase-orders.weekly-report', array_filter(['project_id' => request('project_id')])) }}" 
               target="_blank" 
               class="btn btn-secondary border shadow-sm flex items-center gap-1.5 font-semibold text-slate-800"
               style="background:#f8fafc;border-color:#cbd5e1;border-radius:6px;padding:6px 12px;font-size:13px;"
               title="Cetak Rekapitulasi Surat PO Minggu Berjalan">
                <x-lucide-printer class="text-primary w-4 h-4" />
                <span>Cetak PO Minggu Ini</span>
                <span class="badge badge-primary text-xs ml-1" style="font-size:10.5px;padding:2px 6px;">W{{ \Carbon\Carbon::now()->weekOfMonth }}</span>
            </a>

            @can('create', App\Models\PurchaseOrder::class)
                <a href="{{ route('purchase-orders.create') }}" class="btn btn-primary" style="background:#ea580c;border-color:#ea580c;color:#ffffff;font-weight:600;display:inline-flex;align-items:center;gap:6px;border-radius:6px;padding:6px 14px;font-size:13px;box-shadow:0 2px 4px rgba(234,88,12,0.25);">
                    <x-lucide-plus class="w-4 h-4" /> Buat PO Baru
                </a>
            @endcan
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success mb-4" style="background:#ecfdf5;border:1px solid #10b981;color:#065f46;padding:12px 16px;border-radius:8px;">
            <x-lucide-circle-check class="me-2" />{{ session('success') }}
        </div>
    @endif

    <div class="card mb-4" style="padding:16px 20px;">
        <div class="mb-3">
            <span class="font-bold text-slate-800" style="font-size:16px;">
                <x-lucide-layers class="text-primary me-2" />Daftar Purchase Order per Tanggal
            </span>
            <p class="text-muted text-xs mb-0">Pesanan dikelompokkan berdasarkan tanggal pembuatan/order agar rapi dan tidak menumpuk.</p>
        </div>

        <form method="GET" class="flex flex-wrap gap-2 items-center w-full">
            <div class="flex items-center gap-2" style="flex:1;min-width:240px;">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari No. PO / Supplier / Barang..." class="form-control" style="flex:1;min-width:0;width:auto;padding:6px 10px;font-size:13px;">

                <button type="submit" class="btn btn-secondary btn-sm" title="Cari">
                    <x-lucide-search />
                </button>
            </div>

            <select name="project_id" class="form-control" style="width:185px;padding:6px 10px;font-size:13px;" onchange="this.form.submit()">
                <option value="">Semua Proyek</option>
                @foreach($projects as $proj)
                    <option value="{{ $proj->id }}" {{ request('project_id') == $proj->id ? 'selected' : '' }}>
                        {{ $proj->name }}
                    </option>
                @endforeach
            </select>

            <select name="status" class="form-control" style="width:175px;padding:6px 10px;font-size:13px;" onchange="this.form.submit()">
                <option value="">Semua Status</option>
                <option value="sent" {{ request('status') === 'sent' ? 'selected' : '' }}>Menunggu Pengiriman</option>
                <option value="partial_received" {{ request('status') === 'partial_received' ? 'selected' : '' }}>Sebagian Diterima</option>
                <option value="received" {{ request('status') === 'received' ? 'selected' : '' }}>Selesai</option>
                <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Draft</option>
                <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Disetujui</option>
                <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Dibatalkan</option>
            </select>

            <input type="date" name="date" value="{{ request('date') }}" class="form-control" style="width:160px;padding:6px 10px;font-size:13px;" title="Filter Tanggal Tertentu" onchange="this.form.submit()">

            @if(request('date') || request('status') || request('search') || request('project_id'))
                <a href="{{ route('purchase-orders.index') }}" class="btn btn-light btn-sm" title="Reset Filter">
                    <x-lucide-x class="me-1" /> Reset
                </a>
            @endif
        </form>
    </div>

    <!-- Grouped by Date View -->
    @if(isset($groupedPOs) && $groupedPOs->isNotEmpty())
        <div class="flex justify-end mb-3 gap-2">
            <button type="button" class="btn btn-sm btn-light" onclick="toggleAllGroups(true)">
                <x-lucide-maximize-2 class="me-1" /> Buka Semua
            </button>
            <button type="button" class="btn btn-sm btn-light" onclick="toggleAllGroups(false)">
                <x-lucide-minimize-2 class="me-1" /> Lipat Semua
            </button>
        </div>

        <div class="space-y-4">
            @foreach($groupedPOs as $dateKey => $poGroup)
                @php
                    $isNoDate = $dateKey === 'Tanpa Tanggal';
                    $carbonDate = !$isNoDate ? \Carbon\Carbon::parse($dateKey) : null;
                    $isToday = $carbonDate ? $carbonDate->isToday() : false;
                    $dateTitle = $carbonDate ? $carbonDate->translatedFormat('l, d F Y') : 'Tanggal Tidak Ditentukan';
                    $groupTotalAmount = $poGroup->sum('total_amount');
                    $groupTotalReceipts = $poGroup->sum(fn($p) => $p->receipts ? $p->receipts->sum('total_amount') : 0);
                    $groupId = 'group-' . md5($dateKey);
                @endphp

                <div class="card overflow-hidden" style="border:1px solid {{ $isToday ? '#bfdbfe' : '#e2e8f0' }};box-shadow:0 1px 3px rgba(0,0,0,0.04);">
                    <!-- Header Tanggal Grup -->
                    <div class="card-header flex flex-wrap justify-between items-center cursor-pointer select-none"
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
                                {{ $poGroup->count() }} PO
                            </span>
                        </div>

                        <div class="flex items-center gap-4 text-xs">
                            <div>
                                <span class="text-muted">Total Nilai:</span>
                                <strong class="text-primary font-semibold ms-1" style="font-size:13px;">
                                    @if($canViewPrice)
                                        Rp {{ number_format($groupTotalAmount, 0, ',', '.') }}
                                    @else
                                        Rp 0
                                    @endif
                                </strong>
                            </div>

                            @if($groupTotalReceipts > 0 && $canViewPrice)
                            <div class="hidden md:block">
                                <span class="text-muted">Nota:</span>
                                <strong class="text-success font-semibold ms-1">
                                    Rp {{ number_format($groupTotalReceipts, 0, ',', '.') }}
                                </strong>
                            </div>
                            @endif

                            <button type="button" class="btn btn-sm btn-icon text-muted" id="btn-{{ $groupId }}" style="width:28px;height:28px;">
                                <x-lucide-chevron-up class="transition-transform duration-200" id="icon-{{ $groupId }}" />
                            </button>
                        </div>
                    </div>

                    <!-- Tabel Item PO pada tanggal ini -->
                    <div id="{{ $groupId }}" class="table-wrap date-group-content">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th style="width:5%;">#</th>
                                    <th style="width:16%;">No. PO</th>
                                    <th style="width:18%;">Supplier</th>
                                    <th style="width:24%;">Rincian Barang yang Dipesan</th>
                                    <th style="width:13%;">Target Kirim</th>
                                    <th style="width:14%; text-align:right;">Total Nilai PO</th>
                                    <th style="width:10%; text-align:center;">Status</th>
                                    <th style="width:10%; text-align:center;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($poGroup as $j => $po)
                                <tr>
                                    <td class="text-muted">{{ $j + 1 }}</td>
                                    <td>
                                        <a href="{{ route('purchase-orders.show', $po) }}" class="font-semibold text-primary" style="text-decoration:none;">
                                            <code>{{ $po->po_number }}</code>
                                        </a>
                                        @if($po->procurementRequest)
                                            <div class="text-muted" style="font-size:10px;">
                                                PR: {{ $po->procurementRequest->pr_number }}
                                            </div>
                                        @endif
                                        @php
                                            $linkedMr = $po->materialRequest ?? $po->items->firstWhere('material_request_item_id', '!=', null)?->materialRequestItem?->materialRequest;
                                        @endphp
                                        @if($linkedMr)
                                            <div style="font-size:10px;margin-top:2px;">
                                                <a href="{{ route('material-requests.show', $linkedMr) }}" style="color:#1d4ed8;text-decoration:none;font-weight:600;" title="PO Lapangan">
                                                    <x-lucide-clipboard-check class="me-1" />#{{ $linkedMr->request_number }}
                                                </a>
                                            </div>
                                        @endif
                                    </td>
                                    <td>
                                        <strong>{{ $po->display_supplier_name }}</strong>
                                    </td>
                                    <td>
                                        <div class="space-y-1">
                                            @foreach($po->items->take(3) as $poItem)
                                                <div class="text-xs flex items-center gap-1">
                                                    <x-lucide-circle-check class="text-primary" style="font-size:9px;" />
                                                    <span>{{ $poItem->displayName() }}</span>
                                                    <span class="text-muted">({{ format_quantity($poItem->quantity) }} {{ $poItem->displayUnit() }})</span>
                                                    @if($poItem->material_request_item_id)
                                                        <span class="badge" style="background:#e0f2fe;color:#0369a1;font-size:9px;padding:1px 4px;">Dari MR</span>
                                                    @elseif($poItem->isCustom())
                                                        <span class="badge" style="background:#fef3c7;color:#92400e;font-size:9px;padding:1px 4px;">Barang Baru</span>
                                                    @endif
                                                </div>
                                            @endforeach
                                            @if($po->items->count() > 3)
                                                <div class="text-muted text-xs italic">
                                                    + {{ $po->items->count() - 3 }} barang lainnya...
                                                </div>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="text-xs">
                                        {{ $po->expected_delivery ? $po->expected_delivery->format('d M Y') : '-' }}
                                    </td>
                                    <td style="text-align:right;">
                                        @if($canViewPrice)
                                            <strong class="text-primary" style="font-size:13px;">
                                                Rp {{ number_format($po->total_amount, 0, ',', '.') }}
                                            </strong>
                                            @php
                                                $totalNota = $po->receipts ? $po->receipts->sum('total_amount') : 0;
                                                $poPaidVal = max((float) ($po->dp_amount ?? 0), (float) ($po->paid_amount ?? 0));
                                                $poRemainVal = max(0, (float) $po->total_amount - $poPaidVal);
                                            @endphp
                                            @if($totalNota > 0)
                                                <div class="text-success text-xs font-medium">
                                                    Nota: Rp {{ number_format($totalNota, 0, ',', '.') }}
                                                </div>
                                            @endif
                                            @if($po->status !== 'cancelled' && (float) $po->total_amount > 0)
                                                <div style="margin-top:2px; font-size:11px; font-weight:600;">
                                                    @if($po->payment_condition === 'paid')
                                                        <span style="color:#15803d;">Lunas</span>
                                                    @elseif($po->payment_condition === 'dp' && $poRemainVal > 0)
                                                        <span style="color:#d97706;">Kurang: Rp {{ number_format($poRemainVal, 0, ',', '.') }}</span>
                                                    @else
                                                        <span style="color:#b91c1c;">Belum Dibayar</span>
                                                    @endif
                                                </div>
                                            @endif
                                        @else
                                            <strong class="text-muted" style="font-size:13px;" title="Dirahasiakan untuk role lapangan">
                                                Rp 0
                                            </strong>
                                        @endif
                                    </td>
                                    <td style="text-align:center;">
                                        <span class="badge badge-{{ $po->status_color }}">{{ $po->status_label }}</span>
                                        @php
                                            $totalOrdered = (float) $po->items->sum('quantity');
                                            $totalRecv = (float) $po->items->sum('received_qty');
                                            $hasConfirmedGr = $po->goodsReceipts ? $po->goodsReceipts->where('status', 'confirmed')->isNotEmpty() : false;
                                        @endphp
                                        @if($totalRecv >= $totalOrdered && $totalOrdered > 0)
                                            <div class="mt-1">
                                                <span class="badge" style="background:#ecfdf5;color:#047857;border:1px solid #a7f3d0;font-size:9.5px;padding:1px 5px;" title="Barang fisik telah lengkap diterima di proyek">
                                                    <x-lucide-package-check style="font-size:9px;" class="me-1" /> Fisik Lengkap
                                                </span>
                                            </div>
                                        @elseif($totalRecv > 0)
                                            <div class="mt-1">
                                                <span class="badge" style="background:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe;font-size:9.5px;padding:1px 5px;" title="Sebagian fisik barang telah diterima di proyek">
                                                    <x-lucide-package-plus style="font-size:9px;" class="me-1" /> Fisik Sebagian
                                                </span>
                                            </div>
                                        @elseif($hasConfirmedGr)
                                            <div class="mt-1">
                                                <span class="badge" style="background:#f0fdf4;color:#166534;border:1px solid #bbf7d0;font-size:9.5px;padding:1px 5px;">
                                                    Ada GR
                                                </span>
                                            </div>
                                        @endif
                                    </td>
                                     <td style="text-align:center;">
                                        <div class="flex justify-center gap-1">
                                            <a href="{{ route('purchase-orders.show', $po) }}" class="btn btn-sm btn-secondary btn-icon" title="Detail PO">
                                                <x-lucide-eye />
                                            </a>
                                            @can('update', $po)
                                                @if(!in_array($po->status, ['cancelled', 'closed', 'received']) && !$po->hasConfirmedGoodsReceipt())
                                                    <a href="{{ route('purchase-orders.edit', $po) }}" class="btn btn-sm btn-outline-warning btn-icon" title="Edit PO">
                                                        <x-lucide-pencil />
                                                    </a>
                                                @endif
                                            @endcan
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

        @if($pos->hasPages())
        <div class="card-footer mt-4" style="background:#fff;border:1px solid #e2e8f0;border-radius:8px;padding:12px 16px;">
            {{ $pos->links() }}
        </div>
        @endif
    @else
        <div class="card text-center py-8" style="padding:40px 20px;">
            <x-lucide-receipt class="text-muted mb-3" style="font-size:36px;color:#94a3b8;" />
            <h4 class="font-semibold text-slate-700 mb-1">Belum Ada Purchase Order</h4>
            <p class="text-muted text-sm mb-4">Tidak ada PO yang sesuai dengan filter atau belum ada PO yang dibuat.</p>
            @can('create', App\Models\PurchaseOrder::class)
                <div>
                    <a href="{{ route('purchase-orders.create') }}" class="btn btn-primary" style="background:#ea580c;border-color:#ea580c;color:#ffffff;font-weight:600;display:inline-flex;align-items:center;gap:6px;border-radius:6px;padding:8px 16px;font-size:13px;box-shadow:0 2px 4px rgba(234,88,12,0.25);">
                        <x-lucide-plus class="w-4 h-4" /> Buat PO Pertama
                    </a>
                </div>
            @endcan
        </div>
    @endif

    <!-- Modal Export Excel Mingguan PO -->
    <div class="modal-overlay" id="modalExportExcelPo" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,0.65);backdrop-filter:blur(4px);z-index:9999;align-items:center;justify-content:center;padding:16px;">
        <div class="modal-box" style="background:#ffffff;border-radius:14px;width:100%;max-width:520px;max-height:90vh;overflow-y:auto;box-shadow:0 25px 50px -12px rgba(0,0,0,0.25);border:1px solid #e2e8f0;">
            <div class="modal-header" style="padding:18px 22px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;gap:12px;">
                <div style="background:#dcfce7;color:#059669;width:38px;height:38px;border-radius:10px;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                    <x-lucide-file-spreadsheet style="width:20px;height:20px;" />
                </div>
                <div style="flex:1;">
                    <h3 class="modal-title" style="margin:0;font-size:16px;font-weight:700;color:#0f172a;">Export Rekap PO ke Excel</h3>
                    <p style="font-size:12px;color:#64748b;margin:2px 0 0 0;">Dikelompokkan per 1 minggu & dilengkapi foto lampiran</p>
                </div>
                <button type="button" class="btn-close-modal" onclick="closeExportExcelPoModal()" style="background:none;border:none;cursor:pointer;color:#94a3b8;font-size:18px;padding:4px 8px;line-height:1;">
                    <x-lucide-x />
                </button>
            </div>

            <form action="{{ route('purchase-orders.export-weekly-excel') }}" method="GET" target="_blank">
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
                        <p style="font-size:11.5px;color:#94a3b8;margin-top:4px;margin-bottom:0;">Sistem otomatis mengambil bulan dan memecahnya ke dalam kelompok mingguan.</p>
                    </div>

                    <div>
                        <label class="form-label" style="font-weight:600;font-size:13px;color:#334155;margin-bottom:6px;display:block;">Filter Proyek</label>
                        <select name="project_id" class="form-control" style="width:100%;padding:8px 12px;font-size:13px;border-radius:6px;border:1px solid #cbd5e1;background:#fff;">
                            <option value="">Semua Proyek</option>
                            @if(isset($projects))
                                @foreach($projects as $p)
                                    <option value="{{ $p->id }}" {{ request('project_id') == $p->id ? 'selected' : '' }}>{{ $p->name }}</option>
                                @endforeach
                            @endif
                        </select>
                    </div>

                    <div>
                        <label class="form-label" style="font-weight:600;font-size:13px;color:#334155;margin-bottom:6px;display:block;">Filter Status PO</label>
                        <select name="status" class="form-control" style="width:100%;padding:8px 12px;font-size:13px;border-radius:6px;border:1px solid #cbd5e1;background:#fff;">
                            <option value="">Semua Status PO</option>
                            <option value="sent">Menunggu Pengiriman</option>
                            <option value="partial_received">Sebagian Diterima</option>
                            <option value="received">Selesai (Received)</option>
                            <option value="approved">Disetujui (Approved)</option>
                            <option value="draft">Draft</option>
                            <option value="closed">Ditutup (Short Close)</option>
                            <option value="cancelled">Dibatalkan</option>
                        </select>
                    </div>

                    @if($canViewPrice)
                        <div>
                            <label class="form-label" style="font-weight:600;font-size:13px;color:#334155;margin-bottom:6px;display:block;">Kerahasiaan Harga</label>
                            <select name="mode" class="form-control" style="width:100%;padding:8px 12px;font-size:13px;border-radius:6px;border:1px solid #cbd5e1;background:#fff;">
                                <option value="official" selected>Resmi (Tampilkan Harga Satuan, Subtotal & Total)</option>
                                <option value="blind">Blind PO (Samarkan Seluruh Nominal Harga)</option>
                            </select>
                        </div>
                    @else
                        <input type="hidden" name="mode" value="blind">
                    @endif
                </div>

                <div class="modal-footer" style="padding:16px 22px;border-top:1px solid #f1f5f9;display:flex;justify-content:flex-end;gap:10px;background:#f8fafc;border-bottom-left-radius:14px;border-bottom-right-radius:14px;">
                    <button type="button" onclick="closeExportExcelPoModal()" class="btn btn-secondary" style="height:36px;padding:0 16px;border-radius:6px;font-size:13px;">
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
        function openExportExcelPoModal() {
            var modal = document.getElementById('modalExportExcelPo');
            if (modal) {
                modal.style.setProperty('display', 'flex', 'important');
                modal.classList.add('show');
            }
        }

        function closeExportExcelPoModal() {
            var modal = document.getElementById('modalExportExcelPo');
            if (modal) {
                modal.style.setProperty('display', 'none', 'important');
                modal.classList.remove('show');
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            var modal = document.getElementById('modalExportExcelPo');
            if (modal) {
                modal.addEventListener('click', function(e) {
                    if (e.target === modal) {
                        closeExportExcelPoModal();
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
