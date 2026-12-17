<x-app-layout>
    <x-slot name="title">Detail PO: {{ $purchaseOrder->po_number }}</x-slot>

    @php
        $canViewPrice = $userCanViewPrice ?? (auth()->user() ? auth()->user()->canViewPoPrice() : false);
        $canSettlePo = auth()->user()
            && !auth()->user()->hasRole('Owner')
            && !auth()->user()->hasAnyRole(['Admin Pengadaan Proyek'])
            && (
                auth()->user()->can('approve purchase orders')
                || auth()->user()->can('edit purchase orders')
                || auth()->user()->hasAnyRole(['Admin Pusat', 'Admin', 'admin_pusat', 'Admin Pengadaan'])
            );
        $poTotalVal   = (float) $purchaseOrder->total_amount;
        $poAlreadyVal = max((float) ($purchaseOrder->dp_amount ?? 0), (float) ($purchaseOrder->paid_amount ?? 0));
        $poRemainVal  = max(0, $poTotalVal - $poAlreadyVal);
    @endphp

    <div class="flex justify-between items-center mb-4">
        <div>
            <a href="{{ route('purchase-orders.index') }}" class="text-muted" style="font-size:13px;">
                <x-lucide-arrow-left class="me-1" /> Kembali ke Daftar PO
            </a>
            <h2 style="font-size:20px;font-weight:700;color:#0f172a;margin-top:4px;">
                Purchase Order {{ $purchaseOrder->po_number }}
            </h2>
            <p class="text-muted" style="font-size:13px;">Supplier: <strong>{{ $purchaseOrder->display_supplier_name }}</strong></p>
        </div>

        <div class="flex gap-2 items-center flex-wrap">
            @if($canViewPrice)
                {{-- Opsi Cetak Ganda untuk Admin Pengadaan / Admin Pusat / Owner --}}
                <a href="{{ route('purchase-orders.print', ['purchaseOrder' => $purchaseOrder->id, 'mode' => 'official']) }}" target="_blank"
                   class="btn" style="background:#0f766e;color:#fff;font-weight:600;" title="Cetak PO Resmi dengan harga untuk Supplier / Keuangan">
                    <x-lucide-file-spreadsheet class="me-1" /> Cetak PO Resmi (Harga)
                </a>
                <a href="{{ route('purchase-orders.print', ['purchaseOrder' => $purchaseOrder->id, 'mode' => 'blind']) }}" target="_blank"
                   class="btn" style="background:#475569;color:#fff;font-weight:600;" title="Cetak PO Lapangan / Gudang tanpa harga (Rp 0) untuk bagian penerimaan barang di proyek">
                    <x-lucide-shield-check class="me-1" /> Cetak PO Lapangan (Tanpa Harga)
                </a>
            @else
                <a href="{{ route('purchase-orders.print', ['purchaseOrder' => $purchaseOrder->id, 'mode' => 'blind']) }}" target="_blank"
                   class="btn" style="background:#475569;color:#fff;font-weight:600;" title="Cetak PO Lapangan (Tanpa Harga)">
                    <x-lucide-printer class="me-1" /> Cetak PO Lapangan
                </a>
            @endif

            @can('update', $purchaseOrder)
                @if(!in_array($purchaseOrder->status, ['cancelled', 'closed', 'received']) && !$purchaseOrder->hasConfirmedGoodsReceipt())
                    <a href="{{ route('purchase-orders.edit', $purchaseOrder) }}" class="btn" style="background:#fef3c7;border:1px solid #fde68a;color:#92400e;font-weight:600;" title="Edit Purchase Order">
                        <x-lucide-pencil class="me-1" /> Edit PO
                    </a>
                @endif
            @endcan

            @php
                $canApproveRole = auth()->user()->can('approve purchase orders') || auth()->user()->hasAnyRole(['Admin Pusat', 'Admin', 'Admin Pengadaan']);
                $isBlockedSelfApprove = ($purchaseOrder->created_by === auth()->id()) && !auth()->user()->hasAnyRole(['Owner', 'Super Admin', 'Admin Pusat']);
                $canShowApprovePo = ($purchaseOrder->status === 'draft')
                    && !session('po_just_updated')
                    && $canApproveRole
                    && !$isBlockedSelfApprove;
            @endphp
            @if($canShowApprovePo)
                <form action="{{ route('purchase-orders.approve', $purchaseOrder) }}" method="POST"
                      data-confirm="Setujui Purchase Order (PO) ini?"
                      data-confirm-title="Konfirmasi Persetujuan PO"
                      data-confirm-btn="Ya, Setujui PO">
                    @csrf
                    <button type="submit" class="btn btn-success">
                        <x-lucide-check class="me-1" /> Setujui PO
                    </button>
                </form>
            @endif

            @if($purchaseOrder->status === 'approved')
                <form action="{{ route('purchase-orders.send', $purchaseOrder) }}" method="POST"
                      data-confirm="Kirim PO ini ke Supplier secara resmi?"
                      data-confirm-title="Kirim ke Supplier"
                      data-confirm-btn="Ya, Kirim Sekarang">
                    @csrf
                    <button type="submit" class="btn btn-primary">
                        <x-lucide-send class="me-1" /> Kirim ke Supplier
                    </button>
                </form>
            @endif

            @if(in_array($purchaseOrder->status, ['draft', 'approved', 'sent']))
                <form action="{{ route('purchase-orders.cancel', $purchaseOrder) }}" method="POST"
                      data-confirm="Batalkan Purchase Order (PO) ini?"
                      data-confirm-title="Konfirmasi Pembatalan PO"
                      data-confirm-btn="Ya, Batalkan"
                      data-confirm-danger="true">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger">
                        Batalkan
                    </button>
                </form>
            @endif

            @if(in_array($purchaseOrder->status, ['sent', 'partial_received']) && $purchaseOrder->outstanding > 0)
                @if((auth()->user()->can('close purchase orders') || auth()->user()->hasRole(['Admin Pusat', 'Admin'])) && $purchaseOrder->created_by !== auth()->id())
                    <button type="button" class="btn btn-outline-warning" onclick="promptShortClose()">
                        <x-lucide-ban class="me-1" /> Short Close
                    </button>
                    <form id="shortCloseForm" action="{{ route('purchase-orders.close', $purchaseOrder) }}" method="POST" style="display:none;">
                        @csrf
                        <input type="hidden" name="reason" id="shortCloseReason">
                    </form>
                    <script>
                        function promptShortClose() {
                            let reason = prompt('Masukkan alasan penutupan (Short Close) PO:');
                            if (reason && reason.trim().length > 0) {
                                document.getElementById('shortCloseReason').value = reason.trim();
                                document.getElementById('shortCloseForm').submit();
                            }
                        }
                    </script>
                @endif
            @endif
        </div>
    </div>

    @if(session('error'))
        <div class="alert alert-danger mb-4" style="background:#fef2f2;border:1px solid #ef4444;color:#991b1b;padding:12px 16px;border-radius:8px;">
            <x-lucide-circle-alert class="me-2" />{{ session('error') }}
        </div>
    @endif

    @if(session('success'))
        <div class="alert alert-success mb-4" style="background:#ecfdf5;border:1px solid #10b981;color:#065f46;padding:12px 16px;border-radius:8px;">
            <x-lucide-circle-check class="me-2" />{{ session('success') }}
        </div>
    @endif

    @if($canViewPrice && $purchaseOrder->status !== 'cancelled' && $purchaseOrder->payment_condition !== 'paid' && $poRemainVal > 0)
        <div class="mb-4" style="background:#fffbeb; border:1px solid #fde68a; border-radius:8px; padding:12px 16px; display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap;">
            <div style="display:flex; align-items:center; gap:10px; color:#92400e; font-size:13px;">
                <x-lucide-triangle-alert style="width:18px; height:18px; color:#d97706; flex-shrink:0;" />
                <div>
                    <strong>Peringatan Pembayaran:</strong>
                    @if($purchaseOrder->payment_condition === 'dp')
                        PO ini baru dibayar sebagian (DP: <strong>Rp {{ number_format($poAlreadyVal, 0, ',', '.') }}</strong>). Sisa tagihan yang harus dilunasi: <strong>Rp {{ number_format($poRemainVal, 0, ',', '.') }}</strong>.
                    @else
                        PO ini berstatus <strong>Belum Dibayar</strong> dengan total tagihan <strong>Rp {{ number_format($poRemainVal, 0, ',', '.') }}</strong>.
                    @endif
                </div>
            </div>
            @if($canSettlePo)
                <button type="button" onclick="document.getElementById('poSettleModal').style.display='flex'" class="btn btn-sm" style="background:#d97706; color:#fff; border:none; font-size:12px; font-weight:600; padding:6px 12px; border-radius:6px; white-space:nowrap;">
                    Lunasi Sekarang
                </button>
            @endif
        </div>
    @endif

    <!-- Section Header PO -->
    <div class="card mb-4" style="padding:20px;">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4" style="font-size:14px;">
            <div>
                <span class="text-muted block text-xs">No. PO:</span>
                <code>{{ $purchaseOrder->po_number }}</code>
            </div>
            <div>
                <span class="text-muted block text-xs">Tanggal Order:</span>
                <strong>{{ $purchaseOrder->order_date ? $purchaseOrder->order_date->format('d M Y') : '-' }}</strong>
            </div>
            <div>
                <span class="text-muted block text-xs">Status PO:</span>
                <span class="badge badge-{{ $purchaseOrder->status_color }}">{{ $purchaseOrder->status_label }}</span>
                @if(in_array($purchaseOrder->status, ['approved', 'sent', 'partial_received', 'received']) && $purchaseOrder->approver)
                    <span class="block text-xs text-muted mt-1">Disetujui: <strong>{{ $purchaseOrder->approver->name }}</strong> ({{ $purchaseOrder->approved_at?->format('d/m/Y H:i') }})</span>
                @endif
            </div>
            <div>
                <span class="text-muted block text-xs">Total Nilai PO:</span>
                @if($canViewPrice)
                    <strong class="text-primary" style="font-size:16px;">Rp {{ number_format($purchaseOrder->total_amount, 0, ',', '.') }}</strong>
                    <span class="block text-xs text-muted mt-0.5">
                        @if($purchaseOrder->hasTaxableItems())
                            (Subtotal Rp {{ number_format($purchaseOrder->effective_subtotal_amount, 0, ',', '.') }} | PPN {{ $purchaseOrder->ppn_rate_summary_label }}: Rp {{ number_format($purchaseOrder->ppn_amount ?? 0, 0, ',', '.') }})
                        @else
                            (Tidak Dikenakan PPN)
                        @endif
                    </span>
                @else
                    <strong class="text-muted" style="font-size:16px;">Rp 0 <span style="font-size:11px;font-weight:normal;">(Dirahasiakan)</span></strong>
                @endif
            </div>
            <div>
                <span class="text-muted block text-xs">Gudang Tujuan Pengiriman:</span>
                <strong>{{ $purchaseOrder->deliveryWarehouse ? $purchaseOrder->deliveryWarehouse->name . ($purchaseOrder->deliveryWarehouse->project ? ' - ' . $purchaseOrder->deliveryWarehouse->project->name : '') : 'Gudang Pusat' }}</strong>
            </div>
            <div>
                <span class="text-muted block text-xs">Penanggung Risiko Pengiriman:</span>
                @if($purchaseOrder->risk_bearer === 'buyer')
                    <span class="badge" style="background:#fee2e2;color:#991b1b;font-weight:600;font-size:11.5px;">
                        <x-lucide-shield class="me-1" /> Pembeli (PT Arsikon)
                    </span>
                @else
                    <span class="badge" style="background:#ecfdf5;color:#065f46;font-weight:600;font-size:11.5px;">
                        <x-lucide-truck class="me-1" /> Vendor / Supplier
                    </span>
                @endif
            </div>
            <div>
                <span class="text-muted block text-xs">Estimasi Tiba:</span>
                <span>{{ $purchaseOrder->expected_delivery ? $purchaseOrder->expected_delivery->format('d M Y') : '-' }}</span>
            </div>
            <div>
                <span class="text-muted block text-xs">Dibuat Oleh:</span>
                <span>{{ $purchaseOrder->creator?->name ?? '-' }}</span>
            </div>
            <div>
                <span class="text-muted block text-xs">Contact Person (CP):</span>
                <span>{{ $purchaseOrder->contact_person ?: ($purchaseOrder->creator?->name ?? '-') }}</span>
            </div>
            @php
                $linkedMr = $purchaseOrder->materialRequest ?? $purchaseOrder->items->pluck('materialRequestItem.materialRequest')->filter()->first();
            @endphp
            @if($linkedMr)
            <div>
                <span class="text-muted block text-xs">Dari PO Lapangan:</span>
                <a href="{{ route('material-requests.show', $linkedMr) }}" style="color:#2563eb;text-decoration:none;font-weight:700;">
                    <x-lucide-clipboard-check class="me-1" />#{{ $linkedMr->request_number }}
                </a>
                <span class="block text-xs text-muted">{{ $linkedMr->toWarehouse?->project?->name ?? $linkedMr->toWarehouse?->name }}</span>
            </div>
            @endif
        </div>
    </div>

    <!-- Card Bukti Lampiran Foto / Dokumen PO -->
    <div class="card mb-4" style="padding:16px 20px; border:1px solid #e2e8f0; background:#ffffff; border-radius:8px;">
        <div class="flex items-center justify-between flex-wrap gap-2">
            <div class="flex items-center gap-2">
                <x-lucide-file-text class="text-primary" style="width:18px;height:18px;" />
                <h4 style="font-size:14px;font-weight:700;color:#1e293b;margin:0;">Berkas Bukti Foto / Dokumen PO</h4>
            </div>
            @if($purchaseOrder->attachment_path)
                <div>
                    <a href="{{ route('purchase-orders.file', $purchaseOrder) }}" target="_blank" class="btn btn-sm btn-primary" style="font-size:12px;padding:6px 12px;display:inline-flex;align-items:center;gap:6px;">
                        <x-lucide-external-link style="width:14px;height:14px;" /> Buka / Unduh Lampiran
                    </a>
                </div>
            @endif
        </div>
        <div class="mt-3">
            @if($purchaseOrder->attachment_path)
                @php
                    $isImage = in_array(strtolower(pathinfo($purchaseOrder->attachment_path, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'webp', 'gif']);
                @endphp
                @if($isImage)
                    <div class="p-3 bg-slate-50 border border-slate-200 rounded-lg inline-block">
                        <a href="{{ route('purchase-orders.file', $purchaseOrder) }}" target="_blank" title="Klik untuk memperbesar">
                            <img src="{{ route('purchase-orders.file', $purchaseOrder) }}" alt="Foto Lampiran PO" class="rounded shadow-xs max-h-60 max-w-sm hover:opacity-95 transition" style="object-fit:cover;">
                        </a>
                        <p class="text-xs text-muted mt-2 text-center">Foto Bukti PO Fisik (Klik gambar untuk membuka ukuran penuh)</p>
                    </div>
                @else
                    <div class="flex items-center gap-3 p-3 bg-slate-50 border border-slate-200 rounded-lg max-w-md">
                        <x-lucide-file-text class="text-danger" style="width:28px;height:28px;" />
                        <div>
                            <div class="text-xs font-bold text-slate-800">Dokumen Lampiran PO (PDF)</div>
                            <div class="text-[11px] text-slate-500">Berkas tersimpan aman di server private</div>
                        </div>
                        <a href="{{ route('purchase-orders.file', $purchaseOrder) }}" target="_blank" class="ms-auto btn btn-xs btn-outline-secondary">
                            Lihat Dokumen
                        </a>
                    </div>
                @endif
            @else
                <p class="text-xs text-muted italic mb-0">Tidak ada bukti foto atau lampiran dokumen PO yang diunggah.</p>
            @endif
        </div>
    </div>

    @if($purchaseOrder->receipts && $purchaseOrder->receipts->count() > 0)
        {{-- Jika PO terhubung Nota Pembelian, ringkasan finansial & riwayat pembayaran dipindahkan ke halaman Nota Pembelian --}}
        <div class="card mb-6" style="padding:16px 20px; border:1px solid #cbd5e1; background:#f8fafc; border-radius:8px;">
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
                <div style="font-size:13px; color:#1e293b;">
                    <x-lucide-receipt class="text-primary me-2" />
                    PO ini terhubung dengan <strong>{{ $purchaseOrder->receipts->count() }} Nota Pembelian Fisik</strong>.
                    Ringkasan finansial dan riwayat pembayaran ditampilkan langsung pada halaman Nota Pembelian.
                </div>
                <div class="flex gap-2">
                    @foreach($purchaseOrder->receipts as $rc)
                        <a href="{{ route('purchase-receipts.show', $rc) }}" class="btn btn-sm btn-primary" style="font-size:12px; font-weight:600;">
                            <x-lucide-receipt class="me-1" /> Buka Nota #{{ $rc->receipt_number ?? $rc->id }}
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
    @else
    @if($canViewPrice)
    <!-- SECTION FINANSIAL & PEMBAYARAN PO (Nilai Sah, Nilai Tertahan, Status Bayar) -->
    @php
        $poNilaiSah = (float) $purchaseOrder->nilai_sah;
        $poVerifiedPaid = (float) $purchaseOrder->verified_payment_amount;
        $poPendingPaid = (float) $purchaseOrder->pending_payment_amount;
        $poPayableRemaining = (float) $purchaseOrder->payable_remaining_amount;
        $withheldData = $purchaseOrder->withheld_summary;
        $poTotalWithheld = (float) $withheldData['total_withheld'];
        $hasConfirmedGr = $purchaseOrder->hasConfirmedGoodsReceipt();
        $hasPayableProof = $purchaseOrder->hasPayableProof();
    @endphp
    <div class="card mb-6" style="padding:20px; border:1.5px solid #cbd5e1; background:#ffffff;">
        <div class="flex justify-between items-center mb-4 flex-wrap gap-3">
            <div>
                <h3 style="font-size:16px; font-weight:700; color:#0f172a;" class="flex items-center gap-2">
                    <x-lucide-coins class="text-primary" /> Ringkasan Finansial & Nilai Sah Tagihan PO
                </h3>
                <p class="text-muted" style="font-size:12.5px; margin-top:2px;">
                    Pembayaran tagihan dihitung berdasarkan nilai sah barang yang telah diterima di gudang (GR) atau bukti nota fisik lapangan.
                </p>
            </div>
            <div>
                @php
                    $canSettlePo = auth()->user()
                        && !auth()->user()->hasRole('Owner')
                        && !auth()->user()->hasAnyRole(['Admin Pengadaan Proyek'])
                        && (
                            auth()->user()->can('approve purchase orders')
                            || auth()->user()->can('edit purchase orders')
                            || auth()->user()->hasAnyRole(['Admin Pusat', 'Admin', 'admin_pusat', 'Admin Pengadaan'])
                        );
                    $poSupplierDebt = (float) $purchaseOrder->supplier_debt_amount;
                @endphp

                @if($purchaseOrder->payment_condition === 'paid')
                    <span class="badge" style="background:#dcfce7; color:#15803d; font-size:11.5px; padding:6px 12px; border:1px solid #bbf7d0;">
                        <x-lucide-check-check class="me-1" /> Status Pembayaran: Lunas
                    </span>
                @elseif($purchaseOrder->status !== 'cancelled' && $canSettlePo)
                    <button type="button" onclick="document.getElementById('poSettleModal').style.display='flex'" class="btn btn-primary" style="font-size:12.5px; font-weight:700; padding:7px 14px; border-radius:6px;">
                        <x-lucide-credit-card class="me-1" /> Lunasi Pembayaran
                    </button>
                @else
                    <span class="badge badge-{{ $purchaseOrder->payment_condition_color }}" style="font-size:11.5px; padding:6px 12px;">
                        {{ $purchaseOrder->payment_condition_label }}
                    </span>
                @endif
            </div>
        </div>

        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); gap:12px; margin-bottom:16px;">
            <div style="background:#f8fafc; padding:12px; border-radius:8px; border:1px solid #e2e8f0; text-align:center;">
                <div style="font-size:10.5px; font-weight:700; color:#64748b; text-transform:uppercase;">TOTAL NILAI PO</div>
                <div style="font-size:15px; font-weight:800; color:#0f172a; margin-top:4px;">
                    Rp {{ number_format($purchaseOrder->total_amount, 0, ',', '.') }}
                </div>
            </div>
            <div style="background:#eff6ff; padding:12px; border-radius:8px; border:1px solid #bfdbfe; text-align:center;">
                <div style="font-size:10.5px; font-weight:700; color:#1e40af; text-transform:uppercase;">NILAI SAH SAAT INI</div>
                <div style="font-size:15px; font-weight:800; color:#1d4ed8; margin-top:4px;">
                    Rp {{ number_format($poNilaiSah, 0, ',', '.') }}
                </div>
            </div>
            <div style="background:#f0fdf4; padding:12px; border-radius:8px; border:1px solid #bbf7d0; text-align:center;">
                <div style="font-size:10.5px; font-weight:700; color:#166534; text-transform:uppercase;">SUDAH DIBAYAR</div>
                <div style="font-size:15px; font-weight:800; color:#15803d; margin-top:4px;">
                    Rp {{ number_format($poVerifiedPaid, 0, ',', '.') }}
                </div>
            </div>
            <div style="background:#fffbeb; padding:12px; border-radius:8px; border:1px solid #fde68a; text-align:center;">
                <div style="font-size:10.5px; font-weight:700; color:#b45309; text-transform:uppercase;">PENDING VERIFIKASI</div>
                <div style="font-size:15px; font-weight:800; color:#d97706; margin-top:4px;">
                    Rp {{ number_format($poPendingPaid, 0, ',', '.') }}
                </div>
            </div>
            <div style="background:#ecfdf5; padding:12px; border-radius:8px; border:1px solid #a7f3d0; text-align:center;">
                <div style="font-size:10.5px; font-weight:700; color:#065f46; text-transform:uppercase;">SISA BISA DIBAYAR</div>
                <div style="font-size:15px; font-weight:800; color:#059669; margin-top:4px;">
                    Rp {{ number_format($poPayableRemaining, 0, ',', '.') }}
                </div>
            </div>
            <div style="background:#fef2f2; padding:12px; border-radius:8px; border:1px solid #fecaca; text-align:center;">
                <div style="font-size:10.5px; font-weight:700; color:#991b1b; text-transform:uppercase;">NILAI TERTAHAN</div>
                <div style="font-size:15px; font-weight:800; color:#b91c1c; margin-top:4px;">
                    Rp {{ number_format($poTotalWithheld, 0, ',', '.') }}
                </div>
            </div>
        </div>

        @if(!empty($withheldData['items']))
            <div class="mt-3" style="background:#fff5f5; border:1px solid #fed7d7; border-radius:8px; padding:12px 14px;">
                <div style="font-size:12px; font-weight:700; color:#991b1b; margin-bottom:6px;" class="flex items-center gap-1">
                    <x-lucide-circle-alert /> Rincian Nilai Tertahan (Unresolved / Rusak / Tanggungan Vendor / Belum Tiba):
                </div>
                <div style="display:flex; flex-direction:column; gap:6px;">
                    @foreach($withheldData['items'] as $wh)
                        <div style="display:flex; justify-content:space-between; align-items:center; font-size:12px; padding:4px 0; border-bottom:1px dashed #fecaca;">
                            <div>
                                <strong>{{ $wh['item_name'] }}</strong>
                                <span class="text-muted">({{ format_quantity($wh['qty']) }} {{ $wh['unit'] }})</span>
                                &mdash; <span style="color:#7f1d1d;">{{ $wh['reason'] }}</span>
                            </div>
                            <div style="font-weight:700; color:#b91c1c;">
                                Rp {{ number_format($wh['value'], 0, ',', '.') }}
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Tabel Riwayat Pembayaran --}}
        @if($purchaseOrder->payments && $purchaseOrder->payments->count() > 0)
            <div class="mt-4 pt-3" style="border-top:1px solid #e2e8f0;">
                <h4 style="font-size:13.5px; font-weight:700; color:#334155; margin-bottom:10px;">
                    <x-lucide-history class="me-1" /> Riwayat Pembayaran PO:
                </h4>
                <div class="table-wrap">
                    <table class="data-table" style="background:#fff; font-size:12px;">
                        <thead>
                            <tr>
                                <th>No. Pembayaran</th>
                                <th>Tanggal</th>
                                <th>Nominal</th>
                                <th>Metode</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($purchaseOrder->payments as $pmt)
                                <tr>
                                    <td><code>{{ $pmt->payment_number }}</code></td>
                                    <td>{{ $pmt->payment_date ? $pmt->payment_date->format('d/m/Y') : '-' }}</td>
                                    <td><strong>Rp {{ number_format($pmt->amount, 0, ',', '.') }}</strong></td>
                                    <td>{{ ucfirst(str_replace('_', ' ', $pmt->payment_method)) }}</td>
                                    <td>
                                        <span class="badge badge-{{ $pmt->status_color }}">
                                            {{ $pmt->status_label }}
                                        </span>
                                    </td>
                                    <td>
                                        <a href="{{ route('payments.show', $pmt) }}" class="btn btn-xs btn-secondary">
                                            <x-lucide-eye /> Detail
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
    @endif
    @endif

    <!-- Section Barang yang Dipesan -->
    <div class="card mb-6" style="padding:20px;">
        <h3 style="font-size:16px;font-weight:600;margin-bottom:16px;color:#1e293b;">Barang yang Dipesan (Item PO)</h3>
        @if($purchaseOrder->notes)
            <div class="mb-4" style="background:#f8fafc;border-left:4px solid #64748b;padding:10px 14px;border-radius:4px;font-size:13px;white-space:pre-line;">
                <span class="text-muted block font-semibold text-xs mb-1">Catatan Dokumen / Riwayat Short Close:</span>
                {{ $purchaseOrder->notes }}
            </div>
        @endif
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Material</th>
                        <th class="text-center">Jumlah Dipesan</th>
                        @if($purchaseOrder->status !== 'draft')
                            <th class="text-center">Kesesuaian Fisik (Diterima)</th>
                        @endif
                        <th class="text-end" style="white-space:nowrap;">Harga Satuan</th>
                        <th class="text-end" style="white-space:nowrap;">Subtotal</th>
                        @if($canViewPrice)
                            <th>Pajak (PPN)</th>
                            <th class="text-end" style="white-space:nowrap;">Total Item</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @foreach($purchaseOrder->items as $idx => $item)
                    <tr>
                        <td class="text-muted">{{ $idx + 1 }}</td>
                        <td>
                            <div>
                                <strong>{{ $item->displayName() }}</strong>
                                <span class="text-muted text-xs ms-1">({{ $item->displayUnit() }})</span>
                            </div>
                            @if($item->materialRequestItem && $item->materialRequestItem->materialRequest)
                                <div class="mt-1">
                                    <span class="badge" style="background:#e0f2fe;color:#0369a1;font-size:11px;font-weight:500;">
                                        <x-lucide-link class="me-1" /> Dari Permintaan: #{{ $item->materialRequestItem->materialRequest->request_number }} ({{ $item->materialRequestItem->materialRequest->fromWarehouse?->name }})
                                    </span>
                                </div>
                            @elseif($item->isCustom())
                                <div class="mt-1">
                                    <span class="badge" style="background:#fef3c7;color:#92400e;font-size:11px;font-weight:500;">
                                        <x-lucide-tag class="me-1" /> Barang Baru / Pengadaan Khusus
                                    </span>
                                </div>
                            @endif

                            @if($item->displayNotes())
                                <div class="mt-1" style="font-size:11.5px;color:#475569;">
                                    <x-lucide-sticky-note class="text-amber-600 me-1" /> Catatan: <em>{{ $item->displayNotes() }}</em>
                                </div>
                            @endif

                            @if($item->deliverySchedules && $item->deliverySchedules->count() > 0)
                                <div class="mt-2" style="font-size:11px; background:#f8fafc; padding:6px 10px; border-radius:6px; border:1px solid #e2e8f0;">
                                    <span style="color:#475569; font-weight:600;"><x-lucide-calendar-days class="me-1" /> Jadwal Kedatangan:</span>
                                    <div class="mt-1" style="display:flex; flex-direction:column; gap:3px;">
                                        @foreach($item->deliverySchedules as $sch)
                                            <div style="display:flex; align-items:center; justify-content:space-between; gap:6px;">
                                                <span>
                                                    <strong>{{ $sch->stage_label }}:</strong>
                                                    {{ format_quantity($sch->planned_qty) }} {{ $item->displayUnit() }}
                                                    (Rencana: {{ $sch->planned_date ? $sch->planned_date->format('d/m/Y') : '-' }})
                                                </span>
                                                <span>
                                                    <span class="text-success fw-semibold">{{ format_quantity($sch->received_qty) }} tiba</span>
                                                    @if($sch->status === 'received')
                                                        <span class="badge" style="background:#dcfce7;color:#166534;font-size:9.5px;">Tuntas</span>
                                                    @elseif($sch->is_late)
                                                        <span class="badge" style="background:#fee2e2;color:#991b1b;font-size:9.5px;">Terlambat</span>
                                                    @else
                                                        <span class="badge" style="background:#e0f2fe;color:#0369a1;font-size:9.5px;">Menunggu</span>
                                                    @endif
                                                </span>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </td>
                        <td class="text-center">
                            {{ format_quantity($item->quantity) }} {{ $item->displayUnit() }}
                        </td>
                        @if($purchaseOrder->status !== 'draft')
                            @php
                                $orderedQty = (float) $item->quantity;
                                $receivedQty = (float) $item->received_qty;
                                $lostQty = (float) ($item->lost_qty ?? 0);
                                $closedQty = (float) ($item->short_closed_qty ?? 0);
                                $remainingQty = max(0, $orderedQty - $receivedQty - $lostQty - $closedQty);
                            @endphp
                            <td class="text-center">
                                <div style="display:flex;flex-direction:column;align-items:center;gap:3px;">
                                    @if($receivedQty >= $orderedQty && $orderedQty > 0)
                                        <span class="badge" style="background:#ecfdf5;color:#047857;border:1px solid #a7f3d0;font-size:11px;font-weight:700;">
                                            <x-lucide-check class="me-1" /> Sesuai Penuh ({{ format_quantity($receivedQty) }})
                                        </span>
                                    @elseif($receivedQty > 0)
                                        <span class="badge" style="background:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe;font-size:11px;font-weight:700;">
                                            Sebagian ({{ format_quantity($receivedQty) }}/{{ format_quantity($orderedQty) }})
                                        </span>
                                        <span class="text-muted" style="font-size:10.5px;">Sisa: {{ format_quantity($remainingQty) }} {{ $item->displayUnit() }}</span>
                                    @else
                                        <span class="badge" style="background:#f1f5f9;color:#64748b;border:1px solid #cbd5e1;font-size:10.5px;font-weight:600;">
                                            Belum Diterima
                                        </span>
                                    @endif

                                    @if($lostQty > 0)
                                        <span class="badge" style="background:#fef2f2;color:#b91c1c;border:1px solid #fecaca;font-size:10px;">
                                            Selisih Rusak/Hilang: {{ format_quantity($lostQty) }}
                                        </span>
                                    @endif
                                    @if($closedQty > 0)
                                        <span class="badge" style="background:#fef3c7;color:#92400e;border:1px solid #fde68a;font-size:10px;">
                                            Ditutup: {{ format_quantity($closedQty) }}
                                        </span>
                                    @endif
                                </div>
                            </td>
                        @endif
                        <td class="text-end" style="white-space:nowrap;">
                            @if($canViewPrice)
                                Rp {{ number_format($item->unit_price, 0, ',', '.') }}
                            @else
                                <span class="text-muted">Rp 0</span>
                            @endif
                        </td>
                        <td class="text-end" style="white-space:nowrap;">
                            @if($canViewPrice)
                                <strong>Rp {{ number_format($item->subtotal, 0, ',', '.') }}</strong>
                            @else
                                <span class="text-muted">Rp 0</span>
                            @endif
                        </td>
                        @if($canViewPrice)
                            <td style="font-size:12px;">
                                @php
                                    $itemIsTaxed = (bool) ($item->is_ppn ?? false) && ($item->ppn_method ?? 'none') !== 'none';
                                @endphp
                                @if($itemIsTaxed)
                                    <span class="badge" style="background:#fef3c7;color:#92400e;font-size:10.5px;font-weight:600;">
                                        PPN {{ format_quantity($item->ppn_rate) }}% ({{ $item->ppn_method === 'include' ? 'Termasuk' : 'Belum Termasuk' }})
                                    </span>
                                    <div class="text-muted mt-1" style="font-size:11px;">
                                        DPP: Rp {{ number_format($item->dpp_amount ?? 0, 0, ',', '.') }} &bull; PPN: Rp {{ number_format($item->ppn_amount ?? 0, 0, ',', '.') }}
                                    </div>
                                @else
                                    <span class="badge" style="background:#f1f5f9;color:#475569;font-size:10.5px;">Tidak Dikenakan PPN</span>
                                    <div class="text-muted mt-1" style="font-size:11px;">PPN: Rp 0</div>
                                @endif
                            </td>
                            <td class="text-end" style="white-space:nowrap;">
                                <strong class="text-primary">Rp {{ number_format($item->effective_total_price, 0, ',', '.') }}</strong>
                            </td>
                        @endif
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if($canViewPrice)
            @php
                $showSubtotal = $purchaseOrder->effective_subtotal_amount;
                $showDpp      = $purchaseOrder->effective_dpp_amount;
                $showRateStr  = $purchaseOrder->ppn_rate_summary_label;
                $showPpn      = (float) ($purchaseOrder->ppn_amount ?? 0);
                $showNonPpn   = $purchaseOrder->effective_non_ppn_subtotal;
                $showTotal    = (float) ($purchaseOrder->total_amount ?? 0);
            @endphp
            <div class="mt-4 pt-4 flex justify-end" style="border-top:1px solid #e2e8f0;">
                <div style="width:100%; max-width:480px; background:#f8fafc; border:1px solid #cbd5e1; border-radius:8px; padding:14px 16px;">
                    <div class="flex items-center justify-between mb-2 pb-2" style="border-bottom:1px solid #e2e8f0;">
                        <span style="font-size:13px; font-weight:700; color:#0f172a;">Ringkasan Pembayaran PO</span>
                        <span class="badge badge-secondary" style="font-size:10.5px;">{{ $purchaseOrder->ppn_method_label }}</span>
                    </div>
                    <div class="space-y-1.5 text-sm">
                        <div class="flex justify-between">
                            <span class="text-slate-600">Total Subtotal Seluruh Barang</span>
                            <strong class="text-slate-800">Rp {{ number_format($showSubtotal, 0, ',', '.') }}</strong>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-600">Total DPP Barang yang Dikenakan PPN</span>
                            <strong class="text-slate-800">Rp {{ number_format($showDpp, 0, ',', '.') }}</strong>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-600">Tarif PPN yang Digunakan</span>
                            <strong class="text-slate-800">{{ $showRateStr }}</strong>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-600">Total PPN</span>
                            <strong class="text-amber-700">Rp {{ number_format($showPpn, 0, ',', '.') }}</strong>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-600">Total Barang yang Tidak Dikenakan PPN</span>
                            <strong class="text-slate-700">Rp {{ number_format($showNonPpn, 0, ',', '.') }}</strong>
                        </div>
                        <div class="flex justify-between pt-2 mt-1" style="border-top:1.5px solid #cbd5e1;">
                            <span style="font-weight:700; color:#0f172a;">Total Keseluruhan Purchase Order</span>
                            <strong style="font-size:16px; color:#0f766e;">Rp {{ number_format($showTotal, 0, ',', '.') }}</strong>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>

    <!-- SECTION BARU: Verifikasi Penerimaan Barang Fisik Lapangan (Goods Receipts / GR) -->
    <div class="card mb-6" style="padding:20px;border:2px solid #bfdbfe;background:#ffffff;">
        <div class="flex justify-between items-center mb-4 flex-wrap gap-2">
            <div>
                <h3 style="font-size:17px;font-weight:700;color:#1e3a8a;" class="flex items-center gap-2">
                    <x-lucide-package-check class="text-blue-600" /> Verifikasi Penerimaan Barang Fisik Lapangan (Goods Receipts / GR)
                </h3>
                <p class="text-muted" style="font-size:13px;">Dokumen Berita Acara Penerimaan Barang yang dicatat dan diverifikasi oleh tim gudang proyek.</p>
            </div>
            @if(isset($allGoodsReceipts) && $allGoodsReceipts->isNotEmpty())
                <span class="badge" style="background:#eff6ff;color:#1d4ed8;font-size:12px;font-weight:700;padding:6px 12px;border-radius:20px;border:1px solid #bfdbfe;">
                    Total {{ $allGoodsReceipts->count() }} Dokumen Penerimaan
                </span>
            @endif
        </div>

        <div class="table-wrap">
            <table class="data-table" style="background:#fff;">
                <thead>
                    <tr>
                        <th style="width: 14%;">No. GR</th>
                        <th style="width: 11%;">Tgl Terima</th>
                        <th style="width: 14%;">Gudang Tujuan</th>
                        <th style="width: 15%;">No. Surat Jalan Vendor</th>
                        <th style="width: 13%; text-align:center;">Bukti Fisik / SJ</th>
                        <th style="width: 13%;">Penerima Fisik</th>
                        <th style="width: 10%; text-align:center;">Status GR</th>
                        <th style="width: 10%; text-align:center;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($allGoodsReceipts ?? [] as $gr)
                    <tr>
                        <td>
                            <a href="{{ route('goods-receipts.show', $gr) }}" style="font-weight:700;color:#2563eb;text-decoration:none;">
                                <code>{{ $gr->receipt_number }}</code>
                            </a>
                        </td>
                        <td><strong>{{ $gr->receipt_date ? \Carbon\Carbon::parse($gr->receipt_date)->format('d M Y') : '-' }}</strong></td>
                        <td>
                            <span style="font-weight:600;color:#0f172a;">{{ $gr->warehouse?->name ?? '-' }}</span>
                            @if($gr->warehouse?->is_central)
                                <span class="badge" style="background:#eff6ff;color:#2563eb;border:1px solid #bfdbfe;font-size:9.5px;padding:1px 5px;">Pusat</span>
                            @else
                                <span class="badge" style="background:#fff7ed;color:#c2410c;border:1px solid #fed7aa;font-size:9.5px;padding:1px 5px;">Proyek</span>
                            @endif
                        </td>
                        <td>
                            @if($gr->invoice_number)
                                <code style="font-size:11.5px;background:#f8fafc;color:#334155;padding:2px 6px;border-radius:4px;border:1px solid #e2e8f0;">
                                    {{ $gr->invoice_number }}
                                </code>
                            @else
                                <span class="text-muted" style="font-size:12px;">—</span>
                            @endif
                        </td>
                        <td style="text-align:center;">
                            @if($gr->attachment_path)
                                <a href="{{ $gr->attachment_url }}" target="_blank" class="btn btn-xs btn-outline-info" style="font-size:11px;padding:3px 8px;border-radius:5px;display:inline-flex;align-items:center;gap:4px;">
                                    <x-lucide-file-image class="text-blue-600" style="font-size:12px;" /> Lihat Foto
                                </a>
                            @else
                                <span class="text-muted" style="font-size:11.5px;">Tanpa Foto</span>
                            @endif
                        </td>
                        <td>
                            <div style="font-size:12px;font-weight:600;color:#0f172a;">
                                {{ $gr->received_by_name ?? $gr->receivedBy?->name ?? '-' }}
                            </div>
                            <div style="font-size:10.5px;color:#64748b;">
                                Input: {{ $gr->creator?->name ?? '-' }}
                            </div>
                        </td>
                        <td style="text-align:center;">
                            @if($gr->isConfirmed())
                                <span class="badge" style="background:#ecfdf5;color:#047857;border:1px solid #a7f3d0;font-size:10.5px;padding:3px 8px;border-radius:10px;">
                                    <x-lucide-check class="me-1" /> Terkonfirmasi
                                </span>
                            @else
                                <span class="badge" style="background:#fffbeb;color:#b45309;border:1px solid #fde68a;font-size:10.5px;padding:3px 8px;border-radius:10px;">
                                    <x-lucide-clock class="me-1" /> Draft
                                </span>
                            @endif
                        </td>
                        <td style="text-align:center;">
                            <a href="{{ route('goods-receipts.show', $gr) }}" class="btn btn-sm btn-secondary btn-icon" title="Buka Detail Penerimaan">
                                <x-lucide-eye />
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">
                            <div style="display:flex;flex-direction:column;align-items:center;gap:6px;">
                                <x-lucide-package-open style="font-size:24px;color:#94a3b8;" />
                                <span>Belum ada fisik barang yang diterima di gudang/proyek untuk PO ini.</span>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- SECTION UTAMA: Riwayat Nota Pembelian Harian (Hari 1, Hari 2, dst) -->
    <div class="card mb-6" style="padding:20px;border:2px solid #e0f2fe;background:#f8fafc;">
        <div class="flex justify-between items-center mb-4">
            <div>
                <h3 style="font-size:17px;font-weight:700;color:#0369a1;" class="flex items-center gap-2">
                    <x-lucide-receipt class="text-sky-600" /> Riwayat Nota Pembelian Harian (Hari 1, Hari 2, dst.)
                </h3>
                <p class="text-muted" style="font-size:13px;">Daftar pengeluaran dan nota fisik harian yang dicatat untuk PO ini.</p>
            </div>
            <a href="{{ route('purchase-receipts.create', ['po_id' => $purchaseOrder->id]) }}" class="btn btn-sm btn-primary">
                <x-lucide-plus class="me-1" /> Tambah Nota Hari Ini
            </a>
        </div>

        <div class="table-wrap">
            <table class="data-table" style="background:#fff;">
                <thead>
                    <tr>
                        <th>Tgl Nota</th>
                        <th>No. Nota Fisik</th>
                        <th>Supplier / Toko</th>
                        <th>Status Bayar</th>
                        <th>Jml Item</th>
                        <th>Total Pembelian Nota</th>
                        <th>Foto/Scan Nota</th>
                        <th>Dicatat Oleh</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($purchaseOrder->receipts as $receipt)
                    <tr>
                        <td><strong>{{ $receipt->receipt_date ? $receipt->receipt_date->format('d M Y') : '-' }}</strong></td>
                        <td><code>{{ $receipt->receipt_number ?? '-' }}</code></td>
                        <td><strong>{{ $receipt->supplier_name ?? $receipt->supplier?->name ?? '-' }}</strong></td>
                        <td>
                            <span class="badge badge-{{ $receipt->status_color }}">
                                {{ $receipt->status_label }}
                            </span>
                        </td>
                        <td><span class="badge badge-secondary">{{ $receipt->items->count() }} item</span></td>
                        <td><strong class="text-success">Rp {{ number_format($receipt->total_amount, 0, ',', '.') }}</strong></td>
                        <td>
                            @if($receipt->image_path)
                                <a href="{{ asset('storage/' . $receipt->image_path) }}" target="_blank" class="btn btn-xs btn-outline-info" style="font-size:11px;padding:2px 6px;">
                                    <x-lucide-file-image class="me-1" /> Lihat Foto
                                </a>
                            @else
                                <span class="text-muted" style="font-size:12px;">Tanpa Foto</span>
                            @endif
                        </td>
                        <td class="text-muted" style="font-size:12px;">{{ $receipt->creator?->name ?? '-' }}</td>
                        <td>
                            <a href="{{ route('purchase-receipts.show', $receipt) }}" class="btn btn-sm btn-secondary btn-icon" title="Detail Nota">
                                <x-lucide-eye />
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">Belum ada nota pembelian harian yang dicatat untuk PO ini.</td>
                    </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr style="background:#f1f5f9;font-weight:bold;">
                        <td colspan="4" class="text-end" style="font-size:14px;">TOTAL AKUMULASI NOTA HARIAN:</td>
                        <td colspan="4" style="font-size:16px;color:#16a34a;">
                            Rp {{ number_format($purchaseOrder->receipts ? $purchaseOrder->receipts->sum('total_amount') : 0, 0, ',', '.') }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    {{-- MODAL PELUNASAN PEMBAYARAN PO KE SUPPLIER --}}
    @if($purchaseOrder->status !== 'cancelled' && $purchaseOrder->payment_condition !== 'paid' && ($canSettlePo ?? false))
        @php
            $poTotalVal   = (float) $purchaseOrder->total_amount;
            $poAlreadyVal = max((float) ($purchaseOrder->dp_amount ?? 0), (float) ($purchaseOrder->paid_amount ?? 0));
            $poRemainVal  = max(0, $poTotalVal - $poAlreadyVal);
        @endphp
        <div id="poSettleModal"
             onclick="if(event.target===this) this.style.display='none'"
             style="display:{{ $errors->any() ? 'flex' : 'none' }}; position:fixed; inset:0; z-index:1050; background:rgba(15,23,42,0.5); align-items:center; justify-content:center; padding:16px; overflow-y:auto;">
            <div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:12px; width:100%; max-width:520px; box-shadow:0 20px 25px -5px rgba(0,0,0,0.1); overflow:hidden;">
                <div style="padding:16px 20px; border-bottom:1px solid #e2e8f0; display:flex; align-items:center; justify-content:space-between; background:#f8fafc;">
                    <div>
                        <h4 style="margin:0; font-size:15px; font-weight:700; color:#0f172a;">Lunasi Pembayaran Purchase Order</h4>
                        <div style="font-size:12px; color:#64748b; margin-top:2px;">
                            {{ $purchaseOrder->po_number }} &bull; {{ $purchaseOrder->supplier?->name ?? ($purchaseOrder->supplier_name ?? 'Supplier') }}
                        </div>
                    </div>
                    <button type="button" onclick="document.getElementById('poSettleModal').style.display='none'" style="background:none; border:none; color:#64748b; cursor:pointer; padding:4px;">
                        <x-lucide-x style="width:18px; height:18px;" />
                    </button>
                </div>

                <form method="POST" action="{{ route('purchase-orders.settle-payment', $purchaseOrder) }}" enctype="multipart/form-data" style="padding:20px;">
                    @csrf

                    <div style="display:grid; grid-template-columns:repeat(3, 1fr); gap:8px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:10px 12px; margin-bottom:14px; text-align:center;">
                        <div>
                            <div style="font-size:10px; font-weight:700; color:#64748b; text-transform:uppercase;">Total PO</div>
                            <div style="font-size:13px; font-weight:700; color:#0f172a;">Rp {{ number_format($poTotalVal, 0, ',', '.') }}</div>
                        </div>
                        <div>
                            <div style="font-size:10px; font-weight:700; color:#64748b; text-transform:uppercase;">DP / Dibayar</div>
                            <div style="font-size:13px; font-weight:700; color:#0369a1;">Rp {{ number_format($poAlreadyVal, 0, ',', '.') }}</div>
                        </div>
                        <div>
                            <div style="font-size:10px; font-weight:700; color:#64748b; text-transform:uppercase;">Sisa Tagihan</div>
                            <div style="font-size:13px; font-weight:700; color:#b45309;">Rp {{ number_format($poRemainVal, 0, ',', '.') }}</div>
                        </div>
                    </div>

                    @if($errors->any())
                        <div style="background:#fef2f2; border:1px solid #fecaca; color:#991b1b; padding:10px 12px; border-radius:8px; font-size:12px; margin-bottom:14px;">
                            @foreach($errors->all() as $err)
                                <div>{{ $err }}</div>
                            @endforeach
                        </div>
                    @endif

                    <div style="margin-bottom:12px;">
                        <label class="form-label" style="font-size:12px; font-weight:600; color:#334155; display:block; margin-bottom:4px;">
                            Jenis Pelunasan <span style="color:#dc2626;">*</span>
                        </label>
                        <select name="settlement_type" id="poSettlementType"
                                onchange="const wrap=document.getElementById('poPartialAmountWrap'); const inp=document.getElementById('poPartialAmountInput'); if(this.value==='dp'){wrap.style.display='block'; inp.required=true;}else{wrap.style.display='none'; inp.required=false;}"
                                class="form-control" style="width:100%; font-size:13px; padding:8px 10px; border:1px solid #cbd5e1; border-radius:6px;">
                            <option value="full" {{ old('settlement_type', 'full') === 'full' ? 'selected' : '' }}>Lunasi Penuh (Status menjadi Lunas)</option>
                            <option value="dp" {{ old('settlement_type') === 'dp' ? 'selected' : '' }}>Bayar Sebagian / Tambah DP</option>
                        </select>
                    </div>

                    <div id="poPartialAmountWrap" style="display:{{ old('settlement_type') === 'dp' ? 'block' : 'none' }}; margin-bottom:12px;">
                        <label class="form-label" style="font-size:12px; font-weight:600; color:#334155; display:block; margin-bottom:4px;">
                            Nominal Pembayaran (Rp) <span style="color:#dc2626;">*</span>
                        </label>
                        <input type="number" name="amount" id="poPartialAmountInput" step="1" min="1" max="{{ max(1, $poRemainVal) }}"
                               value="{{ old('amount') }}"
                               placeholder="Masukkan nominal yang dibayarkan..."
                               class="form-control"
                               style="width:100%; font-size:13px; padding:8px 10px; border:1px solid #cbd5e1; border-radius:6px;">
                    </div>

                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:12px;">
                        <div>
                            <label class="form-label" style="font-size:12px; font-weight:600; color:#334155; display:block; margin-bottom:4px;">
                                Tanggal Pelunasan <span style="color:#dc2626;">*</span>
                            </label>
                            <input type="date" name="payment_date"
                                   value="{{ old('payment_date', now('Asia/Jakarta')->format('Y-m-d')) }}"
                                   class="form-control" required
                                   style="width:100%; font-size:13px; padding:8px 10px; border:1px solid #cbd5e1; border-radius:6px;">
                        </div>

                        <div>
                            <label class="form-label" style="font-size:12px; font-weight:600; color:#334155; display:block; margin-bottom:4px;">
                                Metode Pembayaran <span style="color:#dc2626;">*</span>
                            </label>
                            <select name="payment_method" class="form-control" required style="width:100%; font-size:13px; padding:8px 10px; border:1px solid #cbd5e1; border-radius:6px;">
                                <option value="transfer_bank" {{ old('payment_method') === 'transfer_bank' ? 'selected' : '' }}>Transfer Bank</option>
                                <option value="tunai" {{ old('payment_method') === 'tunai' ? 'selected' : '' }}>Tunai / Kas</option>
                                <option value="cek_giro" {{ old('payment_method') === 'cek_giro' ? 'selected' : '' }}>Cek / Giro</option>
                            </select>
                        </div>
                    </div>

                    <div style="margin-bottom:12px;">
                        <label class="form-label" style="font-size:12px; font-weight:600; color:#334155; display:block; margin-bottom:4px;">
                            No. Referensi / Faktur Supplier
                        </label>
                        <input type="text" name="reference_number" value="{{ old('reference_number') }}"
                               placeholder="Opsional, misal INV-2026-001"
                               class="form-control"
                               style="width:100%; font-size:13px; padding:8px 10px; border:1px solid #cbd5e1; border-radius:6px;">
                    </div>

                    <div style="margin-bottom:12px;">
                        <label class="form-label" style="font-size:12px; font-weight:600; color:#334155; display:block; margin-bottom:4px;">
                            Upload Bukti Transfer / Faktur (Opsional)
                        </label>
                        <input type="file" name="attachment" accept=".jpg,.jpeg,.png,.webp,.pdf"
                               class="form-control"
                               style="width:100%; font-size:12px; padding:6px 8px; border:1px solid #cbd5e1; border-radius:6px;">
                        <small style="font-size:11px; color:#64748b;">Format: JPG, PNG, WEBP, atau PDF (maks. 10 MB).</small>
                    </div>

                    <div style="margin-bottom:16px;">
                        <label class="form-label" style="font-size:12px; font-weight:600; color:#334155; display:block; margin-bottom:4px;">
                            Catatan Pelunasan
                        </label>
                        <textarea name="notes" rows="2" class="form-control"
                                  placeholder="Catatan pelunasan pembayaran ke supplier..."
                                  style="width:100%; font-size:13px; padding:8px 10px; border:1px solid #cbd5e1; border-radius:6px;">{{ old('notes') }}</textarea>
                    </div>

                    <div style="display:flex; justify-content:flex-end; gap:8px; padding-top:12px; border-top:1px solid #e2e8f0;">
                        <button type="button" onclick="document.getElementById('poSettleModal').style.display='none'" class="btn btn-light border" style="font-size:12.5px; padding:7px 14px; border-radius:6px;">
                            Batal
                        </button>
                        <button type="submit" class="btn btn-primary" style="font-size:12.5px; font-weight:600; padding:7px 16px; border-radius:6px;">
                            <x-lucide-check-circle class="me-1" /> Simpan Pelunasan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

</x-app-layout>
