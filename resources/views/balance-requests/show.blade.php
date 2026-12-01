<x-app-layout>
    <x-slot name="title">Detail Pengajuan Kas Proyek #{{ $balanceRequest->request_number ?? ('PKL-' . $balanceRequest->id) }}</x-slot>

    @php
        $user = auth()->user();
        $isCanApprove = $user && $user->hasAnyRole(['Admin Pengadaan', 'Super Admin']);
        $backUrl = $isRoleAdminPOProyek ? route('project-balance-requests.index') : route('payments.balance-requests.index');
        $currentBalance = (float) ($balanceRequest->project?->operational_balance ?? 0);
        $projectedBalance = $currentBalance + (float) $balanceRequest->amount;
        $printUrl = $isRoleAdminPOProyek
            ? route('project-balance-requests.print', $balanceRequest)
            : route('payments.balance-requests.print', $balanceRequest);
    @endphp

    <div class="w-full space-y-5">
        {{-- Breadcrumb & Header + Single Action Bar --}}
        <div>
            <div class="flex items-center gap-1.5 text-xs text-slate-500 mb-1.5">
                <a href="{{ $backUrl }}" class="text-slate-600 hover:text-slate-900 no-underline">
                    {{ $isRoleAdminPOProyek ? 'Kas Proyek' : 'Keuangan' }}
                </a>
                <span>/</span>
                <a href="{{ $backUrl }}" class="text-slate-600 hover:text-slate-900 no-underline">Permintaan Saldo Kas</a>
                <span>/</span>
                <span class="text-slate-800 font-medium">#{{ $balanceRequest->request_number ?? ('PKL-' . $balanceRequest->id) }}</span>
            </div>

            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <h1 class="text-xl font-bold text-slate-900 tracking-tight m-0">
                            #{{ $balanceRequest->request_number ?? ('PKL-' . $balanceRequest->id) }}
                        </h1>

                        @if($balanceRequest->status === 'pending')
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-medium bg-amber-50 text-amber-800 border border-amber-200">
                                Menunggu Persetujuan PO Pusat
                            </span>
                        @elseif($balanceRequest->status === 'approved')
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">
                                Disetujui &amp; Sudah Dibayar
                            </span>
                        @elseif($balanceRequest->status === 'rejected')
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-medium bg-rose-50 text-rose-700 border border-rose-200">
                                Ditolak
                            </span>
                        @endif

                        @if($balanceRequest->urgency === 'urgent')
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                Urgent
                            </span>
                        @else
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium bg-slate-100 text-slate-600 border border-slate-200">
                                Normal
                            </span>
                        @endif
                    </div>
                    <p class="text-xs text-slate-500 mt-1 m-0">
                        Pengajuan Kas Operasional Lapangan &bull; Diajukan {{ $balanceRequest->created_at->format('d F Y, H:i') }} WIB oleh {{ $balanceRequest->signer_requester ?: ($balanceRequest->requester?->name ?? 'Admin Pengadaan Proyek') }}
                    </p>
                </div>

                {{-- Satu Area Tombol Aksi Utama --}}
                <div class="flex items-center gap-2 flex-wrap shrink-0">
                    <a href="{{ $backUrl }}"
                       class="h-9 px-3.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-medium inline-flex items-center gap-1.5 no-underline transition">
                        <x-lucide-arrow-left class="w-3.5 h-3.5 text-slate-500" />
                        <span>Kembali ke Daftar</span>
                    </a>

                    <a href="{{ $printUrl }}" target="_blank"
                       class="h-9 px-3.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 no-underline transition">
                        <x-lucide-printer class="w-3.5 h-3.5 text-slate-500" />
                        <span>Cetak Dokumen (A4)</span>
                    </a>

                    @if($balanceRequest->status === 'pending' && $isCanApprove)
                        <button type="button"
                                onclick="promptRejectRequest({{ $balanceRequest->id }}, '{{ addslashes($balanceRequest->project?->name) }}')"
                                class="h-9 px-3.5 rounded-lg border border-rose-300 bg-white hover:bg-rose-50 text-rose-700 text-xs font-semibold inline-flex items-center gap-1.5 transition cursor-pointer">
                            <x-lucide-x class="w-3.5 h-3.5" />
                            <span>Tolak Pengajuan</span>
                        </button>
                        <button type="button"
                                onclick="promptApproveRequest({{ $balanceRequest->id }}, '{{ addslashes($balanceRequest->project?->name) }}', '{{ number_format($balanceRequest->amount, 0, ',', '.') }}')"
                                class="h-9 px-4 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold inline-flex items-center gap-1.5 transition cursor-pointer border-0">
                            <x-lucide-circle-check class="w-3.5 h-3.5" />
                            <span>Setujui &amp; Cairkan Saldo</span>
                        </button>
                    @endif
                </div>
            </div>
        </div>

        {{-- Alerts --}}
        @if(session('success'))
            <div class="px-4 py-3 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium flex items-center gap-2">
                <x-lucide-circle-check class="w-4 h-4 text-emerald-600 shrink-0" />
                <span>{{ session('success') }}</span>
            </div>
        @endif
        @if(session('error'))
            <div class="px-4 py-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-xs font-medium flex items-center gap-2">
                <x-lucide-circle-alert class="w-4 h-4 text-rose-600 shrink-0" />
                <span>{{ session('error') }}</span>
            </div>
        @endif
        @if($errors->any())
            <div class="px-4 py-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-xs">
                <strong class="block font-semibold mb-1">Gagal Memproses Persetujuan:</strong>
                <ul class="list-disc ms-5 space-y-0.5 m-0">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Ringkasan 4 Informasi Utama --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="bg-white rounded-xl border border-slate-200 p-4">
                <span class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider block">Nominal Pengajuan Kas</span>
                <span class="text-xl font-bold text-slate-900 mt-1 block tabular-nums">
                    Rp {{ number_format($balanceRequest->amount, 0, ',', '.') }}
                </span>
                <span class="text-[11px] text-slate-400 mt-1 block">Total estimasi belanja nota</span>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 p-4">
                <span class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider block">Proyek Tujuan</span>
                <span class="text-sm font-semibold text-slate-900 mt-1 block leading-snug">
                    {{ $balanceRequest->project?->name ?? '-' }}
                </span>
                <span class="text-[11px] text-slate-400 font-mono mt-1 block">
                    Kode: {{ $balanceRequest->project?->code ?? 'PRJ' }}
                </span>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 p-4">
                <span class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider block">Admin Pemohon</span>
                <span class="text-sm font-semibold text-slate-900 mt-1 block leading-snug">
                    {{ $balanceRequest->signer_requester ?: ($balanceRequest->requester?->name ?? 'Admin Pengadaan Proyek') }}
                </span>
                <span class="text-[11px] text-slate-500 mt-1 block">
                    Pemeriksa: {{ $balanceRequest->signer_site_manager ?? '-' }}
                </span>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 p-4">
                <span class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider block">Saldo Kas Operasional Saat Ini</span>
                <span class="text-sm font-bold text-slate-900 mt-1 block tabular-nums">
                    Rp {{ number_format($currentBalance, 0, ',', '.') }}
                </span>
                @if($balanceRequest->status === 'pending')
                    <span class="text-[11px] font-medium text-emerald-700 mt-1 block tabular-nums">
                        Simulasi sesudah cair: Rp {{ number_format($projectedBalance, 0, ',', '.') }}
                    </span>
                @else
                    <span class="text-[11px] text-slate-400 mt-1 block">Status transaksi final</span>
                @endif
            </div>
        </div>

        {{-- Keperluan & Alasan Permohonan (Read-Only) --}}
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <h2 class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-2 m-0">
                Keperluan &amp; Alasan Permohonan Kas Operasional
            </h2>
            <p class="text-sm text-slate-800 leading-relaxed m-0">
                {{ $balanceRequest->purpose ?: 'Tidak ada keterangan tambahan.' }}
            </p>
        </div>

        {{-- Rincian Barang & Kebutuhan Belanja Nota --}}
        <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold text-slate-900 m-0">Rincian Barang &amp; Kebutuhan Belanja Nota</h2>
                    <p class="text-xs text-slate-500 mt-0.5 mb-0">Daftar item belanja nota operasional yang diajukan oleh Admin Pengadaan Proyek</p>
                </div>
                <span class="text-xs font-medium text-slate-500">
                    {{ $balanceRequest->items->count() }} Item
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50/70 text-slate-500 border-b border-slate-200 text-[11px] uppercase tracking-wider font-semibold">
                            <th class="py-2.5 px-4 text-center w-12">No</th>
                            <th class="py-2.5 px-4 min-w-[220px]">Nama Barang / Uraian Belanja</th>
                            <th class="py-2.5 px-4 text-center w-28">Kuantitas</th>
                            <th class="py-2.5 px-4 text-right w-36">Est. Harga Satuan</th>
                            <th class="py-2.5 px-4 text-right w-40">Subtotal</th>
                            <th class="py-2.5 px-4 min-w-[180px]">Catatan / Keterangan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($balanceRequest->items as $idx => $item)
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <td class="py-3 px-4 text-center text-slate-400 font-mono">{{ $idx + 1 }}</td>
                            <td class="py-3 px-4 font-medium text-slate-900">
                                {{ $item->item_name }}
                            </td>
                            <td class="py-3 px-4 text-center text-slate-700 tabular-nums">
                                {{ (float)$item->quantity }} {{ $item->unit }}
                            </td>
                            <td class="py-3 px-4 text-right tabular-nums text-slate-700">
                                Rp {{ number_format($item->unit_price, 0, ',', '.') }}
                            </td>
                            <td class="py-3 px-4 text-right tabular-nums font-semibold text-slate-900">
                                Rp {{ number_format($item->total_price, 0, ',', '.') }}
                            </td>
                            <td class="py-3 px-4 text-slate-500">
                                {{ $item->notes ?: '-' }}
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="text-center py-8 text-slate-400">
                                Tidak ada rincian item barang spesifik (pengajuan gelondongan).
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr class="bg-slate-50 border-t border-slate-200 font-bold text-slate-900 text-xs">
                            <td colspan="4" class="py-3 px-4 text-right uppercase tracking-wider text-slate-600">
                                Total Pengajuan Kas Lapangan:
                            </td>
                            <td class="py-3 px-4 text-right tabular-nums text-sm font-bold text-slate-900">
                                Rp {{ number_format($balanceRequest->amount, 0, ',', '.') }}
                            </td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        {{-- Jejak Verifikasi & Dokumen --}}
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <h2 class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-3.5 m-0">
                Jejak Verifikasi &amp; Dokumen
            </h2>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
                <div class="border-l-2 border-slate-200 pl-3.5">
                    <span class="text-[11px] font-semibold text-slate-400 uppercase block">Waktu Pengajuan</span>
                    <span class="font-semibold text-slate-900 mt-1 block">
                        {{ $balanceRequest->created_at->format('d F Y, H:i') }} WIB
                    </span>
                    <span class="text-[11px] text-slate-500 mt-0.5 block">
                        Oleh: {{ $balanceRequest->signer_requester ?: ($balanceRequest->requester?->name ?? 'Admin Pengadaan Proyek') }}
                    </span>
                </div>

                <div class="border-l-2 border-slate-200 pl-3.5">
                    <span class="text-[11px] font-semibold text-slate-400 uppercase block">Status Otorisasi PO Pusat</span>
                    @if($balanceRequest->status === 'pending')
                        <span class="font-semibold text-amber-700 mt-1 block">Menunggu Tinjauan PO Pusat</span>
                        <span class="text-[11px] text-slate-500 mt-0.5 block">Belum diproses</span>
                    @elseif($balanceRequest->status === 'approved')
                        <span class="font-semibold text-emerald-700 mt-1 block">Disetujui &amp; Dicairkan</span>
                        <span class="text-[11px] text-slate-500 mt-0.5 block">
                            Oleh: {{ $balanceRequest->approver?->name ?? 'Admin Pengadaan Pusat' }}
                        </span>
                    @elseif($balanceRequest->status === 'rejected')
                        <span class="font-semibold text-rose-700 mt-1 block">Pengajuan Ditolak</span>
                        <span class="text-[11px] text-slate-500 mt-0.5 block">
                            Oleh: {{ $balanceRequest->approver?->name ?? 'Admin Pengadaan Pusat' }}
                        </span>
                    @endif
                </div>

                <div class="border-l-2 border-slate-200 pl-3.5">
                    <span class="text-[11px] font-semibold text-slate-400 uppercase block">Referensi / Catatan</span>
                    @if($balanceRequest->status === 'approved')
                        <span class="font-mono font-semibold text-slate-900 mt-1 block">
                            Ref: {{ $balanceRequest->reference_number ?? '-' }}
                        </span>
                        <span class="text-[11px] text-emerald-700 mt-0.5 block">Saldo berhasil dikreditkan ke kas proyek</span>
                    @elseif($balanceRequest->status === 'rejected')
                        <span class="font-semibold text-rose-700 mt-1 block">Alasan Penolakan:</span>
                        <span class="text-[11px] text-rose-600 mt-0.5 block">{{ $balanceRequest->rejection_reason ?? '-' }}</span>
                    @else
                        <span class="text-slate-400 mt-1 block font-mono">-</span>
                        <span class="text-[11px] text-slate-400 mt-0.5 block">Menunggu nomor referensi transfer</span>
                    @endif
                </div>
            </div>
        </div>

        {{-- Bukti Transfer / Pembayaran Pengadaan Pusat (Tampil setelah disetujui) --}}
        @if($balanceRequest->status === 'approved')
            @php
                $proofPath = $balanceRequest->resolved_transfer_proof_path;
                $hasProof = !empty($proofPath);
                $isProofPdf = $hasProof && str_ends_with(strtolower($proofPath), '.pdf');
                $proofViewUrl = $isRoleAdminPOProyek
                    ? route('project-balance-requests.proof', $balanceRequest)
                    : route('payments.balance-requests.proof', $balanceRequest);
                $proofDownloadUrl = $proofViewUrl . '?download=1';
            @endphp
            <div class="bg-white rounded-xl border border-slate-200 p-5">
                <div class="flex items-center justify-between flex-wrap gap-2 mb-4 pb-3 border-b border-slate-100">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900 m-0">Bukti Transfer / Pembayaran Pengadaan Pusat</h2>
                        <p class="text-xs text-slate-500 mt-0.5 mb-0">Dokumen bukti pembayaran resmi dari Admin Pengadaan Pusat</p>
                    </div>
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md text-[11px] font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">
                        Terverifikasi &amp; Sudah Dibayar
                    </span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-5 items-start">
                    <div class="md:col-span-2 grid grid-cols-2 sm:grid-cols-3 gap-3 text-xs">
                        <div class="p-3 rounded-lg bg-slate-50 border border-slate-100">
                            <span class="text-[10.5px] font-semibold text-slate-400 uppercase block">No. Pengajuan Kas</span>
                            <span class="font-mono font-semibold text-slate-900 mt-1 block">{{ $balanceRequest->request_number ?? ('PKL-' . $balanceRequest->id) }}</span>
                        </div>
                        <div class="p-3 rounded-lg bg-slate-50 border border-slate-100">
                            <span class="text-[10.5px] font-semibold text-slate-400 uppercase block">Nama Proyek</span>
                            <span class="font-semibold text-slate-900 mt-1 block">{{ $balanceRequest->project?->name ?? '-' }}</span>
                        </div>
                        <div class="p-3 rounded-lg bg-slate-50 border border-slate-100">
                            <span class="text-[10.5px] font-semibold text-slate-400 uppercase block">Nominal Pengajuan</span>
                            <span class="font-semibold text-slate-900 tabular-nums mt-1 block">Rp {{ number_format($balanceRequest->amount, 0, ',', '.') }}</span>
                        </div>
                        <div class="p-3 rounded-lg bg-slate-50 border border-slate-100">
                            <span class="text-[10.5px] font-semibold text-slate-400 uppercase block">Status Pembayaran</span>
                            <span class="font-semibold text-emerald-700 mt-1 block">Disetujui / Sudah Dibayar</span>
                        </div>
                        <div class="p-3 rounded-lg bg-slate-50 border border-slate-100">
                            <span class="text-[10.5px] font-semibold text-slate-400 uppercase block">Tanggal Persetujuan</span>
                            <span class="font-semibold text-slate-900 mt-1 block">{{ $balanceRequest->approved_at ? $balanceRequest->approved_at->format('d M Y, H:i') . ' WIB' : '-' }}</span>
                        </div>
                        <div class="p-3 rounded-lg bg-slate-50 border border-slate-100">
                            <span class="text-[10.5px] font-semibold text-slate-400 uppercase block">Diunggah Oleh</span>
                            <span class="font-semibold text-slate-900 mt-1 block">{{ $balanceRequest->transferProofUploader?->name ?? $balanceRequest->approver?->name ?? 'Admin Pengadaan Pusat' }}</span>
                            @if($balanceRequest->transfer_proof_uploaded_at)
                                <span class="text-[10.5px] text-slate-400 block">{{ $balanceRequest->transfer_proof_uploaded_at->format('d M Y, H:i') }} WIB</span>
                            @endif
                        </div>
                    </div>

                    <div class="bg-slate-50 rounded-xl p-3.5 border border-slate-200">
                        @if($hasProof)
                            @if($isProofPdf)
                                <div class="flex flex-col items-center justify-center py-5 text-center">
                                    <x-lucide-file-text class="w-8 h-8 text-rose-600 mb-2" />
                                    <span class="text-xs font-semibold text-slate-800">Dokumen Bukti Transfer (PDF)</span>
                                    <span class="text-[11px] text-slate-500 mt-0.5">Klik untuk membuka atau mengunduh file</span>
                                </div>
                            @else
                                <a href="{{ $proofViewUrl }}" target="_blank" class="block overflow-hidden rounded-lg border border-slate-200 bg-white mb-2.5">
                                    <img src="{{ $proofViewUrl }}" alt="Bukti Transfer {{ $balanceRequest->request_number }}" class="w-full max-h-48 object-contain mx-auto">
                                </a>
                            @endif
                            <div class="flex items-center gap-2 mt-2">
                                <a href="{{ $proofViewUrl }}" target="_blank"
                                   class="flex-1 h-8 px-3 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold inline-flex items-center justify-center gap-1.5 no-underline transition">
                                    <x-lucide-external-link class="w-3.5 h-3.5" /> {{ $isProofPdf ? 'Buka PDF' : 'Lihat Penuh' }}
                                </a>
                                <a href="{{ $proofDownloadUrl }}"
                                   class="h-8 px-3 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 text-xs font-semibold inline-flex items-center justify-center gap-1.5 no-underline transition">
                                    <x-lucide-download class="w-3.5 h-3.5" /> Unduh
                                </a>
                            </div>
                        @else
                            <div class="text-center py-3 text-xs text-slate-500 space-y-2.5">
                                <p class="m-0">Bukti transfer belum tersedia (pengajuan disetujui sebelum fitur wajib upload aktif).</p>
                                @if($isCanApprove)
                                    <form method="POST" action="{{ route('payments.balance-requests.upload-proof', $balanceRequest) }}" enctype="multipart/form-data" class="space-y-2 text-left pt-2 border-t border-slate-200">
                                        @csrf
                                        <label class="block text-[11px] font-semibold text-slate-700">Unggah Bukti Transfer Susulan (JPG/PNG/PDF):</label>
                                        <input type="file" name="proof_file" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf" required
                                               class="w-full text-[11px] text-slate-600 file:mr-2 file:py-1 file:px-2.5 file:rounded-md file:border-0 file:text-[11px] file:font-semibold file:bg-slate-100 file:text-slate-700 border border-slate-300 rounded-lg p-1 bg-white">
                                        <button type="submit" class="w-full h-8 inline-flex items-center justify-center gap-1.5 px-3 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold border-0 cursor-pointer transition">
                                            <x-lucide-upload-cloud class="w-3.5 h-3.5" /> Unggah Bukti Transfer
                                        </button>
                                    </form>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @endif
    </div>

    {{-- Modal Persetujuan & Upload Bukti Transfer (Wajib) --}}
    @if($balanceRequest->status === 'pending' && $isCanApprove)
    <div id="approveProofModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4" aria-modal="true" role="dialog">
        <div class="bg-white rounded-xl border border-slate-200 shadow-xl w-full max-w-md overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 m-0">Setujui &amp; Unggah Bukti Transfer</h3>
                    <p class="text-[11px] text-slate-500 mt-0.5 mb-0">Bukti transfer wajib diunggah sebelum menyelesaikan pembayaran</p>
                </div>
                <button type="button" onclick="closeApproveModal()" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg bg-transparent border-0 cursor-pointer">
                    <x-lucide-x class="w-4 h-4" />
                </button>
            </div>

            <form id="approveRequestForm" method="POST" action="{{ route('payments.approveBalanceRequest', $balanceRequest) }}" enctype="multipart/form-data" class="p-5 space-y-3.5">
                @csrf
                <div class="bg-slate-50 border border-slate-200 rounded-lg p-3 text-center">
                    <span class="text-[11px] text-slate-500 font-semibold uppercase block">Nominal Pencairan ({{ $balanceRequest->project?->name }})</span>
                    <span class="text-lg font-bold text-slate-900 tabular-nums">Rp {{ number_format($balanceRequest->amount, 0, ',', '.') }}</span>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Upload Bukti Transfer / Pembayaran <span class="text-rose-600">*</span>
                    </label>
                    <input type="file" name="proof_file" id="approveProofFileInput" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf" required
                           onchange="onApproveProofFileSelected(this)"
                           class="w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 border border-slate-300 rounded-lg p-1.5 bg-white">
                    <p class="text-[11px] text-slate-500 mt-1 mb-0">Format: JPG, JPEG, PNG, atau PDF (Maks. 5MB). Wajib diisi.</p>
                    <p id="approveProofError" class="text-[11px] text-rose-600 font-semibold mt-1 hidden"></p>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">No. Referensi Transfer (Opsional)</label>
                    <input type="text" name="reference_number" placeholder="Contoh: TRF-BCA-981290"
                           class="w-full h-9 px-3 text-xs border border-slate-300 rounded-lg focus:outline-none focus:border-slate-500">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Pembayaran (Opsional)</label>
                    <textarea name="notes" rows="2" placeholder="Keterangan transfer atau rekening tujuan..."
                              class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg focus:outline-none focus:border-slate-500"></textarea>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                    <button type="button" onclick="closeApproveModal()" class="h-9 px-4 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-medium cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" id="submitApproveBtn" class="h-9 px-4 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold inline-flex items-center gap-1.5 border-0 cursor-pointer">
                        <x-lucide-circle-check class="w-3.5 h-3.5" /> Setujui &amp; Selesaikan Pembayaran
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endif

    <form id="rejectRequestForm" method="POST" style="display:none;">
        @csrf
        <input type="hidden" name="rejection_reason" id="rejectReasonInput">
    </form>

    @push('scripts')
    <script>
        function promptApproveRequest(requestId, projectName, formattedAmount) {
            const modal = document.getElementById('approveProofModal');
            if (modal) {
                modal.classList.remove('hidden');
                modal.classList.add('flex');
            }
        }

        function closeApproveModal() {
            const modal = document.getElementById('approveProofModal');
            if (modal) {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }
        }

        function onApproveProofFileSelected(input) {
            const errEl = document.getElementById('approveProofError');
            if (!errEl) return;
            errEl.classList.add('hidden');
            errEl.textContent = '';

            if (!input.files || input.files.length === 0) return;
            const file = input.files[0];
            const allowedExt = ['jpg', 'jpeg', 'png', 'pdf'];
            const ext = (file.name.split('.').pop() || '').toLowerCase();
            if (!allowedExt.includes(ext)) {
                errEl.textContent = 'Format file tidak didukung. Harap pilih JPG, JPEG, PNG, atau PDF.';
                errEl.classList.remove('hidden');
                input.value = '';
                return;
            }
            if (file.size > 5 * 1024 * 1024) {
                errEl.textContent = 'Ukuran file melebihi batas maksimal 5MB.';
                errEl.classList.remove('hidden');
                input.value = '';
            }
        }

        function promptRejectRequest(requestId, projectName) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Tolak Pengajuan Kas Proyek?',
                    html: `Anda akan menolak pengajuan kas untuk proyek <b>${projectName}</b>.<br><span style="font-size:12px;color:#64748b;">Harap tuliskan alasan penolakan secara jelas:</span>`,
                    icon: 'warning',
                    input: 'textarea',
                    inputPlaceholder: 'Contoh: Rincian belanja belum lengkap / nota fisik sebelumnya belum diserahkan...',
                    inputAttributes: {
                        'aria-label': 'Alasan Penolakan',
                        'rows': 3
                    },
                    showCancelButton: true,
                    confirmButtonColor: '#dc2626',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: 'Ya, Tolak Pengajuan',
                    cancelButtonText: 'Batal',
                    inputValidator: (value) => {
                        if (!value || !value.trim()) {
                            return 'Alasan penolakan wajib diisi!';
                        }
                    }
                }).then((result) => {
                    if (result.isConfirmed) {
                        const form = document.getElementById('rejectRequestForm');
                        form.action = '/payments/balance-requests/' + requestId + '/reject';
                        document.getElementById('rejectReasonInput').value = result.value.trim();
                        form.submit();
                    }
                });
            } else {
                const reason = prompt('Masukkan alasan penolakan permintaan saldo kas untuk proyek ' + projectName + ':');
                if (reason !== null && reason.trim() !== '') {
                    const form = document.getElementById('rejectRequestForm');
                    form.action = '/payments/balance-requests/' + requestId + '/reject';
                    document.getElementById('rejectReasonInput').value = reason.trim();
                    form.submit();
                }
            }
        }
    </script>
    @endpush
</x-app-layout>
