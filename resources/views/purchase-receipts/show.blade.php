<x-app-layout>
    <x-slot name="title">Detail Nota Pembelian</x-slot>

    <div class="flex justify-between items-center mb-4">
        <div>
            <a href="{{ route('purchase-receipts.index') }}" class="text-muted" style="font-size:13px;">
                <x-lucide-arrow-left class="me-1" /> Kembali ke Daftar Nota
            </a>
            <h2 style="font-size:20px;font-weight:700;color:#0f172a;margin-top:4px;">
                Detail Nota Pembelian
            </h2>
            <p class="text-muted" style="font-size:13px;">Tanggal Nota: {{ $purchaseReceipt->receipt_date ? $purchaseReceipt->receipt_date->format('d F Y') : '-' }}</p>
        </div>
        <div class="flex gap-2 items-center flex-wrap">
            {{-- Tombol Cetak PDF --}}
            <a href="{{ route('purchase-receipts.print', $purchaseReceipt) }}" target="_blank"
               class="btn btn-primary btn-sm"
               style="font-weight:600; background:#dc2626; border-color:#dc2626; display:inline-flex; align-items:center; gap:6px;">
                <x-lucide-printer /> Cetak Nota Ini
            </a>
            {{-- Laporan Mingguan --}}
            <a href="{{ route('purchase-receipts.print-weekly', $purchaseReceipt) }}" target="_blank"
               class="btn btn-sm"
               style="font-weight:600; background:#0ea5e9; border-color:#0284c7; color:#fff; display:inline-flex; align-items:center; gap:6px;">
                <x-lucide-calendar-range /> Lap. Mingguan
            </a>
            {{-- Laporan Bulanan --}}
            <a href="{{ route('purchase-receipts.print-monthly', $purchaseReceipt) }}" target="_blank"
               class="btn btn-sm"
               style="font-weight:600; background:#8b5cf6; border-color:#7c3aed; color:#fff; display:inline-flex; align-items:center; gap:6px;">
                <x-lucide-calendar /> Lap. Bulanan
            </a>
            @if($purchaseReceipt->purchaseOrder)
                <a href="{{ route('purchase-orders.show', $purchaseReceipt->purchaseOrder) }}" class="btn btn-secondary btn-sm">
                    <x-lucide-receipt class="me-1" /> Lihat PO terkait ({{ $purchaseReceipt->purchaseOrder->po_number }})
                </a>
            @endif
            <form action="{{ route('purchase-receipts.destroy', $purchaseReceipt) }}" method="POST"
                  data-confirm="{{ $purchaseReceipt->deducted_project_cash ? 'Apakah Anda yakin ingin menghapus nota pembelian harian ini? Saldo kas operasional proyek akan otomatis dikembalikan (refund).' : 'Apakah Anda yakin ingin menghapus nota pembelian harian ini?' }}"
                  data-confirm-title="Konfirmasi Hapus Nota Pembelian"
                  data-confirm-btn="{{ $purchaseReceipt->deducted_project_cash ? 'Ya, Hapus & Refund' : 'Ya, Hapus Nota' }}"
                  data-confirm-danger="true">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-outline-danger btn-sm">
                    <x-lucide-trash-2 class="me-1" /> {{ $purchaseReceipt->deducted_project_cash ? 'Hapus Nota (Refund Saldo)' : 'Hapus Nota' }}
                </button>
            </form>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success mb-4" style="background:#ecfdf5;border:1px solid #10b981;color:#065f46;padding:12px 16px;border-radius:8px;">
            <x-lucide-circle-check class="me-2" />{{ session('success') }}
        </div>
    @endif
    @if(session('warning'))
        <div class="alert alert-warning mb-4" style="background:#fffbeb;border:1px solid #f59e0b;color:#92400e;padding:12px 16px;border-radius:8px;">
            <x-lucide-clock class="me-2" />{{ session('warning') }}
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger mb-4" style="background:#fef2f2;border:1px solid #ef4444;color:#991b1b;padding:12px 16px;border-radius:8px;">
            <x-lucide-circle-alert class="me-2" />{{ session('error') }}
        </div>
    @endif

    @if($purchaseReceipt->payment_status === 'piutang')
        @php
            $availBal = (float) ($purchaseReceipt->project?->operational_balance ?? 0);
            $notaAmt = (float) $purchaseReceipt->total_amount;
            $shortageNow = max(0, $notaAmt - $availBal);
            $canPayFromCash = $availBal >= ($notaAmt - 0.001);
        @endphp
        <div class="mb-4 p-4 rounded-xl" style="background:#fef2f2;border:1.5px solid #fca5a5;color:#991b1b;">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2 font-bold text-sm" style="color:#991b1b;">
                        <x-lucide-clock class="w-4 h-4 text-rose-600" />
                        <span>Status Nota: PIUTANG / BELUM LUNAS (Belum Memotong Saldo Kas)</span>
                    </div>
                    <p class="text-xs mt-1" style="color:#7f1d1d;">
                        Nota pembelian tempo ke toko/supplier ini belum dibayarkan dan belum memotong saldo kas operasional proyek.
                    </p>
                    <div class="flex flex-wrap gap-4 mt-2 text-xs">
                        <span>Tagihan Piutang: <strong class="text-slate-900">Rp {{ number_format($notaAmt, 0, ',', '.') }}</strong></span>
                        <span>Saldo Kas Proyek Tersedia: <strong class="text-slate-900">Rp {{ number_format($availBal, 0, ',', '.') }}</strong></span>
                        @if($purchaseReceipt->due_date)
                            <span>Jatuh Tempo: <strong class="text-rose-700">{{ $purchaseReceipt->due_date->format('d F Y') }}</strong></span>
                        @endif
                        @if(!$canPayFromCash)
                            <span>Kekurangan jika pakai Kas Proyek: <strong class="text-rose-700">Rp {{ number_format($shortageNow, 0, ',', '.') }}</strong></span>
                        @endif
                    </div>
                </div>
                @if(auth()->user()->can('create purchase receipts'))
                    <div class="flex flex-wrap gap-2">
                        @if($canPayFromCash)
                            <form action="{{ route('purchase-receipts.settle-piutang', $purchaseReceipt) }}" method="POST"
                                  data-confirm="Lunasi piutang nota ini memakai Kas Proyek? Saldo kas proyek akan dipotong Rp {{ number_format($notaAmt, 0, ',', '.') }} dan status berubah menjadi TERCATAT (Lunas)."
                                  data-confirm-title="Konfirmasi Pelunasan Piutang (Kas Proyek)"
                                  data-confirm-btn="Ya, Lunasi & Potong Kas">
                                @csrf
                                <input type="hidden" name="settlement_source" value="project_cash">
                                <button type="submit" class="btn btn-sm" style="background:#059669;color:#fff;font-weight:700;padding:8px 14px;border-radius:8px;border:none;">
                                    <x-lucide-wallet class="me-1" /> Lunasi via Kas Proyek
                                </button>
                            </form>
                        @endif
                        <form action="{{ route('purchase-receipts.settle-piutang', $purchaseReceipt) }}" method="POST"
                              data-confirm="Tandai piutang nota ini sebagai lunas dibayar langsung oleh Kantor Pusat? Saldo kas operasional proyek tidak akan terpotong."
                              data-confirm-title="Konfirmasi Pelunasan Piutang (Bayar Pusat)"
                              data-confirm-btn="Ya, Tandai Lunas Pusat">
                            @csrf
                            <input type="hidden" name="settlement_source" value="central_payment">
                            <button type="submit" class="btn btn-sm" style="background:#1d4ed8;color:#fff;font-weight:700;padding:8px 14px;border-radius:8px;border:none;">
                                <x-lucide-building-2 class="me-1" /> Lunasi via Pusat (Non-Kas)
                            </button>
                        </form>
                    </div>
                @endif
            </div>
        </div>
    @elseif($purchaseReceipt->payment_status === 'waiting_balance')
        @php
            $availBal = (float) ($purchaseReceipt->project?->operational_balance ?? 0);
            $notaAmt = (float) $purchaseReceipt->total_amount;
            $shortageNow = max(0, $notaAmt - $availBal);
            $canProcessNow = $availBal >= ($notaAmt - 0.001);
        @endphp
        <div class="mb-4 p-4 rounded-xl" style="background:#fff7ed;border:1.5px solid #fb923c;color:#9a3412;">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2 font-bold text-sm" style="color:#9a3412;">
                        <x-lucide-clock class="w-4 h-4 text-amber-600" />
                        <span>Status Nota: MENUNGGU SALDO (Belum Memotong Saldo Kas)</span>
                    </div>
                    <p class="text-xs mt-1" style="color:#7c2d12;">
                        Nota ini tersimpan tanpa memotong saldo kas proyek dan belum dibukukan sebagai pengeluaran final.
                    </p>
                    <div class="flex flex-wrap gap-4 mt-2 text-xs">
                        <span>Saldo Tersedia: <strong class="text-slate-900">Rp {{ number_format($availBal, 0, ',', '.') }}</strong></span>
                        <span>Nominal Nota: <strong class="text-slate-900">Rp {{ number_format($notaAmt, 0, ',', '.') }}</strong></span>
                        @if(!$canProcessNow)
                            <span>Kekurangan Saldo: <strong class="text-rose-700">Rp {{ number_format($shortageNow, 0, ',', '.') }}</strong></span>
                        @else
                            <span class="text-emerald-700 font-bold">✅ Saldo kas saat ini sudah mencukupi untuk memproses nota ini!</span>
                        @endif
                    </div>
                </div>
                @if($canProcessNow && auth()->user()->can('create purchase receipts'))
                    <form action="{{ route('purchase-receipts.process-balance', $purchaseReceipt) }}" method="POST"
                          data-confirm="Proses pelunasan nota ini sekarang? Saldo kas proyek akan dipotong Rp {{ number_format($notaAmt, 0, ',', '.') }} dan status berubah menjadi TERCATAT."
                          data-confirm-title="Konfirmasi Proses Nota"
                          data-confirm-btn="Ya, Proses & Potong Saldo">
                        @csrf
                        <button type="submit" class="btn btn-sm" style="background:#059669;color:#fff;font-weight:700;padding:8px 14px;border-radius:8px;border:none;">
                            <x-lucide-check-circle class="me-1" /> Proses &amp; Potong Saldo Sekarang
                        </button>
                    </form>
                @endif
            </div>
        </div>
    @endif

    <!-- Card Informasi Utama -->
    <div class="card mb-4" style="padding:20px;">
            <h3 style="font-size:16px;font-weight:600;margin-bottom:16px;color:#1e293b;border-bottom:1px solid #f1f5f9;padding-bottom:10px;">
                <x-lucide-info class="text-primary me-2" />Informasi Transaksi Nota
            </h3>

            <div class="grid grid-cols-2 gap-4" style="font-size:14px;">
                <div>
                    <span class="text-muted block text-xs">No. Nota Fisik:</span>
                    <code>{{ $purchaseReceipt->receipt_number ?? '-' }}</code>
                </div>
                <div>
                    <span class="text-muted block text-xs">Status Pembayaran:</span>
                    @php
                        $isDeficitBadge = ($purchaseReceipt->payment_status === 'paid' && !$purchaseReceipt->is_talangan && (((float) $purchaseReceipt->balance_shortage > 0) || (isset($saldoSisa) && (float) $saldoSisa < 0)));
                    @endphp
                    <div class="flex items-center gap-2 mt-1">
                        @if($isDeficitBadge)
                            <span class="badge" style="background:#fee2e2;color:#991b1b;border:1px solid #fca5a5;font-weight:700;">
                                <x-lucide-clock class="me-1" /> PIUTANG / DEFISIT KAS (Belum Lunas)
                            </span>
                        @elseif($purchaseReceipt->payment_status === 'paid')
                            <span class="badge" style="background:#dcfce7;color:#15803d;border:1px solid #86efac;font-weight:700;">
                                <x-lucide-zap class="me-1" /> TERCATAT (Lunas{{ $purchaseReceipt->is_talangan ? ' - Talangan' : ($purchaseReceipt->settlement_source === 'central_payment' ? ' - Bayar Pusat' : ' - Kas Proyek') }})
                            </span>
                        @elseif($purchaseReceipt->payment_status === 'piutang')
                            <span class="badge" style="background:#fee2e2;color:#991b1b;border:1px solid #fca5a5;font-weight:700;">
                                <x-lucide-clock class="me-1" /> PIUTANG (Belum Lunas)
                            </span>
                        @elseif($purchaseReceipt->payment_status === 'waiting_balance')
                            <span class="badge" style="background:#ffedd5;color:#9a3412;border:1px solid #fdba74;font-weight:700;">
                                <x-lucide-clock class="me-1" /> MENUNGGU SALDO
                            </span>
                        @else
                            <span class="badge badge-{{ $purchaseReceipt->status_color }}">{{ $purchaseReceipt->status_label }}</span>
                        @endif
                    </div>
                </div>
                <div>
                    <span class="text-muted block text-xs">Supplier / Toko Pembelian:</span>
                    <strong>{{ $purchaseReceipt->supplier_name ?? $purchaseReceipt->supplier?->name ?? '-' }}</strong>
                </div>
                <div>
                    <span class="text-muted block text-xs">Proyek / Sumber Kas:</span>
                    <strong class="text-primary">{{ $purchaseReceipt->project?->name ?? $purchaseReceipt->project_name ?? '-' }}</strong>
                </div>
                @if($purchaseReceipt->purchaseOrder)
                <div>
                    <span class="text-muted block text-xs">Terkait PO:</span>
                    <a href="{{ route('purchase-orders.show', $purchaseReceipt->purchaseOrder) }}" class="text-primary font-bold">
                        {{ $purchaseReceipt->purchaseOrder->po_number }}
                    </a>
                </div>
                @endif
                <div>
                    <span class="text-muted block text-xs">Dicatat Oleh:</span>
                    <span>{{ $purchaseReceipt->creator?->name ?? '-' }} ({{ $purchaseReceipt->created_at->format('d M Y H:i') }})</span>
                </div>
            </div>

            @if($purchaseReceipt->notes)
            <div class="mt-4 pt-3" style="border-top:1px dashed #e2e8f0;">
                <span class="text-muted block text-xs">Catatan:</span>
                <p class="text-sm italic text-gray-700" style="margin-top:2px;">"{{ $purchaseReceipt->notes }}"</p>
            </div>
            @endif
    </div>

    <!-- SECTION FINANSIAL & RIWAYAT PEMBAYARAN NOTA -->
    @php
        $receiptTotal = (float) $purchaseReceipt->total_amount;
        $po = $purchaseReceipt->purchaseOrder;
        $payments = $po ? $po->payments : collect();
        $verifiedPayments = $payments->where('status', 'verified');
        $pendingPayments = $payments->where('status', 'pending');
        
        $verifiedAmount = (float) $verifiedPayments->sum('amount');
        $pendingAmount = (float) $pendingPayments->sum('amount');
        
        $isPaid = ($purchaseReceipt->payment_status === 'paid');
        $deficitAmt = 0.0;
        if ($isPaid && !$purchaseReceipt->is_talangan && $purchaseReceipt->settlement_source !== 'central_payment') {
            if ((float) $purchaseReceipt->balance_shortage > 0) {
                $deficitAmt = min($receiptTotal, (float) $purchaseReceipt->balance_shortage);
            } elseif (isset($saldoSisa) && (float) $saldoSisa < 0) {
                $deficitAmt = min($receiptTotal, abs((float) $saldoSisa));
            }
        }
        $isDeficitReceipt = $isPaid && $deficitAmt > 0.001;

        $paidAmount = $isDeficitReceipt
            ? max(0.0, round($receiptTotal - $deficitAmt, 2))
            : ($isPaid ? ($verifiedAmount > 0 ? $verifiedAmount : $receiptTotal) : $verifiedAmount);
        $remainingAmount = $isDeficitReceipt
            ? round($deficitAmt, 2)
            : max(0.0, round($receiptTotal - $paidAmount, 2));
    @endphp
    <div class="card mb-4" style="padding:20px; border:1.5px solid #cbd5e1; background:#ffffff;">
        <div class="flex justify-between items-center mb-4 flex-wrap gap-3">
            <div>
                <h3 style="font-size:16px; font-weight:700; color:#0f172a;" class="flex items-center gap-2">
                    <x-lucide-coins class="text-primary" /> Ringkasan Finansial & Pembayaran Nota
                </h3>
                <p class="text-muted" style="font-size:12.5px; margin-top:2px;">
                    Rincian status pelunasan dan bukti transaksi pembayaran untuk nota pembelian ini.
                </p>
            </div>
            <div>
                @if($isDeficitReceipt)
                    <span class="badge" style="background:#fef2f2; color:#b91c1c; font-size:11.5px; padding:6px 12px; border:1px solid #fecaca;">
                        <x-lucide-clock class="me-1" /> Piutang / Defisit Kas (-Rp {{ number_format($deficitAmt, 0, ',', '.') }})
                    </span>
                @elseif($isPaid || $remainingAmount <= 0)
                    <span class="badge" style="background:#dcfce7; color:#15803d; font-size:11.5px; padding:6px 12px; border:1px solid #bbf7d0;">
                        <x-lucide-check-check class="me-1" /> Tagihan Nota Lunas
                    </span>
                @elseif($po)
                    <a href="{{ route('payments.create', ['po_id' => $po->id]) }}" class="btn btn-primary btn-sm" style="font-size:12px; font-weight:700; padding:6px 12px;">
                        <x-lucide-credit-card class="me-1" /> Bayar Tagihan Nota Ini
                    </a>
                @endif
            </div>
        </div>

        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); gap:12px; margin-bottom:16px;">
            <div style="background:#f8fafc; padding:12px; border-radius:8px; border:1px solid #e2e8f0; text-align:center;">
                <div style="font-size:10.5px; font-weight:700; color:#64748b; text-transform:uppercase;">TOTAL NILAI NOTA</div>
                <div style="font-size:15px; font-weight:800; color:#0f172a; margin-top:4px;">
                    Rp {{ number_format($receiptTotal, 0, ',', '.') }}
                </div>
            </div>
            <div style="background:#f0fdf4; padding:12px; border-radius:8px; border:1px solid #bbf7d0; text-align:center;">
                <div style="font-size:10.5px; font-weight:700; color:#166534; text-transform:uppercase;">SUDAH DIBAYAR</div>
                <div style="font-size:15px; font-weight:800; color:#15803d; margin-top:4px;">
                    Rp {{ number_format($paidAmount, 0, ',', '.') }}
                </div>
            </div>
            <div style="background:#fffbeb; padding:12px; border-radius:8px; border:1px solid #fde68a; text-align:center;">
                <div style="font-size:10.5px; font-weight:700; color:#b45309; text-transform:uppercase;">PENDING VERIFIKASI</div>
                <div style="font-size:15px; font-weight:800; color:#d97706; margin-top:4px;">
                    Rp {{ number_format($pendingAmount, 0, ',', '.') }}
                </div>
            </div>
            <div style="background:{{ $remainingAmount > 0 ? '#fef2f2' : '#ecfdf5' }}; padding:12px; border-radius:8px; border:1px solid {{ $remainingAmount > 0 ? '#fecaca' : '#a7f3d0' }}; text-align:center;">
                <div style="font-size:10.5px; font-weight:700; color:{{ $remainingAmount > 0 ? '#991b1b' : '#065f46' }}; text-transform:uppercase;">{{ $isDeficitReceipt ? 'PIUTANG / DEFISIT KAS' : 'SISA TAGIHAN' }}</div>
                <div style="font-size:15px; font-weight:800; color:{{ $remainingAmount > 0 ? '#b91c1c' : '#059669' }}; margin-top:4px;">
                    {{ $isDeficitReceipt ? '-Rp ' : 'Rp ' }}{{ number_format($remainingAmount, 0, ',', '.') }}
                </div>
            </div>
        </div>

        @if($isDeficitReceipt)
            <div style="background:#fef2f2;border:1px solid #fca5a5;color:#991b1b;font-size:13px;border-radius:8px;padding:12px 16px;">
                <div class="flex items-center justify-between flex-wrap gap-2">
                    <div>
                        <x-lucide-circle-alert class="me-1 text-rose-600" /> Nota ini dicatat menggunakan <strong>Saldo Kas Operasional Proyek ({{ $purchaseReceipt->project?->name ?? $purchaseReceipt->project_name }})</strong>, namun saldo kas tidak mencukupi sehingga tercatat sebagai <strong>Piutang / Defisit Kas sebesar -Rp {{ number_format($deficitAmt, 0, ',', '.') }}</strong>. Kekurangan akan otomatis tertutup saat pengajuan/top-up kas dari pusat disetujui.
                    </div>
                    @if(isset($saldoAwal) && isset($saldoSisa))
                    <div class="flex items-center gap-3 text-xs font-semibold bg-white px-3 py-1.5 rounded border border-rose-300 shadow-xs">
                        <span>Saldo Awal: <strong class="text-blue-700">{{ ($saldoAwal < 0 ? '-Rp ' : 'Rp ') . number_format(abs($saldoAwal), 0, ',', '.') }}</strong></span>
                        <span class="text-slate-400">→</span>
                        <span>Sisa Saldo: <strong class="text-rose-700">{{ ($saldoSisa < 0 ? '-Rp ' : 'Rp ') . number_format(abs($saldoSisa), 0, ',', '.') }}</strong></span>
                    </div>
                    @endif
                </div>
            </div>
        @elseif($purchaseReceipt->payment_status === 'piutang')
            <div style="background:#fef2f2;border:1px solid #fca5a5;color:#991b1b;font-size:13px;border-radius:8px;padding:12px 16px;">
                <x-lucide-clock class="me-1 text-rose-600" /> Nota ini dicatat sebagai <strong>Piutang (Tempo Toko)</strong> sebesar <strong>Rp {{ number_format($receiptTotal, 0, ',', '.') }}</strong>{{ $purchaseReceipt->due_date ? ' dengan jatuh tempo ' . $purchaseReceipt->due_date->format('d F Y') : '' }}. Saldo kas operasional proyek <strong>belum terpotong</strong> hingga nota dilunasi.
            </div>
        @elseif($purchaseReceipt->settlement_source === 'central_payment')
            <div style="background:#eff6ff;border:1px solid #bfdbfe;color:#1e40af;font-size:13px;border-radius:8px;padding:12px 16px;">
                <x-lucide-building-2 class="me-1 text-blue-600" /> Piutang nota ini telah dilunasi langsung oleh <strong>Kantor Pusat</strong> sebesar <strong>Rp {{ number_format($receiptTotal, 0, ',', '.') }}</strong>. Saldo kas operasional proyek tidak terpotong.
            </div>
        @elseif($purchaseReceipt->is_talangan)
            <div style="background:#fffbeb;border:1px solid #fde68a;color:#92400e;font-size:13px;border-radius:8px;padding:12px 16px;">
                <x-lucide-hand-coins class="me-1 text-amber-600" /> Nota ini dibayar menggunakan <strong>Dana Talangan Pribadi Lapangan</strong> oleh <strong>{{ $purchaseReceipt->paid_by_name ?? 'Staf Lapangan' }}</strong> sebesar <strong>Rp {{ number_format($receiptTotal, 0, ',', '.') }}</strong>. Penggantian dana talangan ini akan dikirimkan oleh Kantor Pusat saat pengisian Top-Up Kas Proyek.
            </div>
        @elseif(!$po && $purchaseReceipt->project && $purchaseReceipt->payment_status === 'paid')
            <div style="background:#f0fdf4;border:1px solid #86efac;color:#166534;font-size:13px;border-radius:8px;padding:12px 16px;">
                <div class="flex items-center justify-between flex-wrap gap-2">
                    <div>
                        <x-lucide-zap class="me-1 text-warning" /> Pembayaran nota harian ini dilakukan secara <strong>instan</strong> menggunakan <strong>Saldo Kas Operasional Proyek ({{ $purchaseReceipt->project->name }})</strong>. Total belanja sebesar <strong>Rp {{ number_format($receiptTotal, 0, ',', '.') }}</strong> telah otomatis dipotong dari saldo kas proyek saat nota dicatat.
                    </div>
                    @if(isset($saldoAwal) && isset($saldoSisa))
                    <div class="flex items-center gap-3 text-xs font-semibold bg-white px-3 py-1.5 rounded border border-green-300 shadow-xs">
                        <span>Saldo Awal: <strong class="text-blue-700">Rp {{ number_format($saldoAwal, 0, ',', '.') }}</strong></span>
                        <span class="text-slate-400">→</span>
                        <span>Sisa Saldo: <strong class="text-green-700">Rp {{ number_format($saldoSisa, 0, ',', '.') }}</strong></span>
                    </div>
                    @endif
                </div>
            </div>
        @endif

        {{-- Riwayat Pembayaran --}}
        @if($payments && $payments->count() > 0)
            <div class="mt-4 pt-3" style="border-top:1px solid #e2e8f0;">
                <h4 style="font-size:13.5px; font-weight:700; color:#334155; margin-bottom:10px;">
                    <x-lucide-history class="me-1" /> Riwayat Pembayaran Nota:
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
                            @foreach($payments as $pmt)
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

    <!-- Table Rincian Item Nota -->
    <div class="card" style="padding:20px;">
        <h3 style="font-size:16px;font-weight:600;margin-bottom:16px;color:#1e293b;">Rincian Barang yang Dibeli</h3>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width:4%;">#</th>
                        <th style="width:12%;">Item</th>
                        <th style="width:28%;">Nama Barang</th>
                        <th class="text-center" style="width:10%;">Jumlah (Vol)</th>
                        <th class="text-center" style="width:8%;">Satuan</th>
                        <th class="text-end" style="width:12%;">Harga Satuan</th>
                        <th class="text-end" style="width:11%;">Diskon Item</th>
                        <th class="text-end" style="width:15%;">Subtotal Bersih</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($purchaseReceipt->items as $idx => $item)
                    @php
                        $itemName = $item->item_name ?: ($item->material_name ?: ($item->material?->name ?: '-'));
                        $satuan = $item->unit_name ?: ($item->material?->unit?->symbol ?: 'Bh');
                        $tp = $item->item_type ?: 'Material';
                        $tpColor = match(strtolower($tp)) {
                            'alat' => 'background:#fef3c7;color:#b45309;border:1px solid #fde68a;',
                            'konsumsi' => 'background:#ecfdf5;color:#047857;border:1px solid #a7f3d0;',
                            'operasional' => 'background:#e0f2fe;color:#0369a1;border:1px solid #bae6fd;',
                            default => 'background:#e0e7ff;color:#4338ca;border:1px solid #c7d2fe;',
                        };
                    @endphp
                    <tr>
                        <td class="text-muted text-center">{{ $idx + 1 }}</td>
                        <td>
                            <span class="badge" style="{{ $tpColor }}font-size:11px;padding:3px 8px;font-weight:700;">
                                {{ $tp }}
                            </span>
                        </td>
                        <td>
                            <strong class="text-primary">{{ $itemName }}</strong>
                            @if($item->notes)
                                <small class="text-muted block text-xs">Ket: {{ $item->notes }}</small>
                            @endif
                        </td>
                        <td class="text-center font-semibold">{{ number_format($item->quantity, $item->quantity == floor($item->quantity) ? 0 : 2, ',', '.') }}</td>
                        <td class="text-center">
                            <span class="badge badge-secondary text-xs">{{ $satuan }}</span>
                        </td>
                        <td class="text-end">Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                        <td class="text-end text-emerald-600 font-medium">
                            @if((float)$item->item_discount > 0)
                                - Rp {{ number_format($item->item_discount, 0, ',', '.') }}
                            @else
                                -
                            @endif
                        </td>
                        <td class="text-end font-semibold">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    @php
                        $subtotalItems = (float)($purchaseReceipt->items_subtotal > 0 ? $purchaseReceipt->items_subtotal : $purchaseReceipt->items->sum('subtotal'));
                        $totalItemDiscounts = (float)$purchaseReceipt->items->sum('item_discount');
                        $globalDisc = (float)($purchaseReceipt->global_discount ?? 0);
                        $shipFee = (float)($purchaseReceipt->shipping_fee ?? 0);
                        $addFee = (float)($purchaseReceipt->additional_fee ?? 0);
                        $totalDiskonAll = $totalItemDiscounts + $globalDisc;
                    @endphp
                    <tr style="background:#f8fafc;">
                        <td colspan="7" class="text-end font-semibold" style="font-size:13px;padding:8px 16px;">Subtotal Kotor Barang:</td>
                        <td class="text-end font-semibold" style="font-size:13px;padding:8px 16px;">Rp {{ number_format($subtotalItems, 0, ',', '.') }}</td>
                    </tr>
                    @if($totalDiskonAll > 0)
                    <tr style="background:#f0fdf4;color:#047857;">
                        <td colspan="7" class="text-end font-semibold" style="font-size:13px;padding:8px 16px;">
                            Total Diskon Nota @if($globalDisc > 0) (Item: Rp {{ number_format($totalItemDiscounts, 0, ',', '.') }} + Global: Rp {{ number_format($globalDisc, 0, ',', '.') }}) @endif:
                        </td>
                        <td class="text-end font-semibold" style="font-size:13px;padding:8px 16px;">- Rp {{ number_format($totalDiskonAll, 0, ',', '.') }}</td>
                    </tr>
                    @endif
                    @if($shipFee > 0)
                    <tr style="background:#f8fafc;">
                        <td colspan="7" class="text-end font-semibold" style="font-size:13px;padding:8px 16px;">Ongkos Kirim (Armada Toko):</td>
                        <td class="text-end font-semibold" style="font-size:13px;padding:8px 16px;">+ Rp {{ number_format($shipFee, 0, ',', '.') }}</td>
                    </tr>
                    @endif
                    @if($addFee > 0)
                    <tr style="background:#f8fafc;">
                        <td colspan="7" class="text-end font-semibold" style="font-size:13px;padding:8px 16px;">
                            Iuran / Kuli Bongkar @if($purchaseReceipt->additional_fee_notes) ({{ $purchaseReceipt->additional_fee_notes }}) @endif:
                        </td>
                        <td class="text-end font-semibold" style="font-size:13px;padding:8px 16px;">+ Rp {{ number_format($addFee, 0, ',', '.') }}</td>
                    </tr>
                    @endif
                    <tr style="background:#ecfdf5;border-top:2px solid #059669;font-weight:bold;">
                        <td colspan="7" class="text-end" style="font-size:15px;color:#065f46;padding:12px 16px;">TOTAL PENGELUARAN BERSIH:</td>
                        <td class="text-end" style="font-size:18px;color:#047857;padding:12px 16px;">
                            Rp {{ number_format($purchaseReceipt->total_amount, 0, ',', '.') }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</x-app-layout>
