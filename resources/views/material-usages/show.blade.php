<x-app-layout>
    <x-slot name="title">Pemakaian Material #{{ $materialUsage->usage_number }}</x-slot>

    @push('styles')
    <style>
        .usage-show-wrap {
            width: 100%;
        }

        .usage-surface {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            overflow: hidden;
        }

        .usage-meta-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            border-top: 1px solid #e2e8f0;
            border-bottom: 1px solid #e2e8f0;
            background: #f8fafc;
        }

        .usage-meta-cell {
            padding: 14px 20px;
            border-right: 1px solid #e2e8f0;
        }

        .usage-meta-cell:last-child {
            border-right: none;
        }

        @media (max-width: 1024px) {
            .usage-meta-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
            .usage-meta-cell:nth-child(2) {
                border-right: none;
            }
            .usage-meta-cell:nth-child(1),
            .usage-meta-cell:nth-child(2) {
                border-bottom: 1px solid #e2e8f0;
            }
        }

        @media (max-width: 640px) {
            .usage-meta-grid {
                grid-template-columns: 1fr;
            }
            .usage-meta-cell {
                border-right: none;
                border-bottom: 1px solid #e2e8f0;
            }
            .usage-meta-cell:last-child {
                border-bottom: none;
            }
        }

        .usage-sign-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            border-top: 1px solid #e2e8f0;
        }

        .usage-sign-cell {
            padding: 16px 24px;
            border-right: 1px solid #e2e8f0;
        }

        .usage-sign-cell:last-child {
            border-right: none;
        }

        @media (max-width: 640px) {
            .usage-sign-grid {
                grid-template-columns: 1fr;
            }
            .usage-sign-cell {
                border-right: none;
                border-bottom: 1px solid #e2e8f0;
            }
            .usage-sign-cell:last-child {
                border-bottom: none;
            }
        }

        .usage-audit-list {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
        }

        .usage-audit-item {
            padding: 14px 20px;
            border-right: 1px solid #e2e8f0;
            border-bottom: 1px solid #e2e8f0;
        }

        @media (min-width: 768px) {
            .usage-audit-item {
                border-bottom: none;
            }
            .usage-audit-item:last-child {
                border-right: none;
            }
        }
    </style>
    @endpush

    <div class="usage-show-wrap space-y-4" x-data="{ showCancelModal: false }">
        {{-- 1. Breadcrumb & Action Bar (Rata Kanan-Kiri) --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-1.5 text-xs text-slate-500 font-medium">
                <a href="{{ route('material-usages.index') }}" class="hover:text-slate-900 transition-colors">Pemakaian Material</a>
                <x-lucide-chevron-right class="w-3.5 h-3.5 text-slate-400" />
                <span class="text-slate-900 font-semibold">#{{ $materialUsage->usage_number }}</span>
            </div>

            <div class="flex items-center gap-2 self-start sm:self-auto flex-wrap">
                <a href="{{ route('material-usages.index') }}" class="btn btn-light border btn-sm text-slate-700 hover:bg-slate-100 font-medium px-3 py-1.5 rounded-lg text-xs inline-flex items-center gap-1.5">
                    <x-lucide-arrow-left class="w-3.5 h-3.5" />
                    <span>Kembali</span>
                </a>

                @if($materialUsage->status !== 'cancelled')
                <a href="{{ route('material-usages.print', $materialUsage) }}" target="_blank" class="btn btn-sm bg-slate-900 hover:bg-slate-800 border-slate-900 font-medium px-3.5 py-1.5 rounded-lg text-xs inline-flex items-center gap-1.5 text-white">
                    <x-lucide-printer class="w-3.5 h-3.5" />
                    <span>Cetak Pemakaian Material (PDF)</span>
                </a>
                @endif

                @if($materialUsage->status === 'completed')
                    @can('cancel material usages')
                    <button type="button" @click="showCancelModal = true" class="btn btn-outline-danger btn-sm text-red-700 hover:bg-red-50 border-red-200 font-medium px-3 py-1.5 rounded-lg text-xs inline-flex items-center gap-1.5">
                        <x-lucide-ban class="w-3.5 h-3.5" />
                        <span>Batalkan</span>
                    </button>
                    @endcan
                @endif
            </div>
        </div>

        {{-- Alerts --}}
        @if (session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-2.5 rounded-lg text-xs font-medium flex items-center gap-2">
            <x-lucide-circle-check class="w-4 h-4 text-emerald-700 flex-shrink-0" />
            <span>{{ session('success') }}</span>
        </div>
        @endif

        @if (isset($errors) && $errors->any())
        <div class="bg-red-50 border border-red-200 text-red-800 px-4 py-2.5 rounded-lg text-xs font-medium flex items-start gap-2">
            <x-lucide-circle-alert class="w-4 h-4 text-red-700 flex-shrink-0 mt-0.5" />
            <div class="space-y-1">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        </div>
        @endif

        @if($materialUsage->status === 'cancelled')
        <div class="bg-red-50 border border-red-200 rounded-lg px-4 py-3 flex items-start gap-3">
            <x-lucide-ban class="w-4 h-4 text-red-700 flex-shrink-0 mt-0.5" />
            <div class="flex-1 text-xs text-red-800">
                <div class="font-semibold text-red-900">
                    Pengeluaran Material Telah Dibatalkan
                    <span class="font-normal text-red-700 ml-1">({{ $materialUsage->cancelled_at?->format('d/m/Y H:i') ?? '-' }})</span>
                </div>
                <p class="mt-0.5 mb-0">
                    Dibatalkan oleh <strong>{{ $materialUsage->cancelledBy?->name ?? 'Petugas' }}</strong>. Kuantitas stok telah dikembalikan ke gudang <strong>{{ $materialUsage->warehouse?->name }}</strong>.
                </p>
                @if($materialUsage->cancellation_reason)
                <div class="mt-1.5 text-red-900">
                    <span class="font-semibold">Alasan:</span> {{ $materialUsage->cancellation_reason }}
                </div>
                @endif
            </div>
        </div>
        @endif

        {{-- 2. Main Document Surface (Full-Width, Clean Neutral Enterprise Style) --}}
        <div class="usage-surface">
            {{-- Header Dokumen --}}
            <div class="px-6 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-white">
                <div>
                    <div class="flex items-center gap-2.5 flex-wrap">
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                            Pemakaian Material
                        </span>
                        @if($materialUsage->status === 'cancelled')
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-red-50 text-red-700 border border-red-200">
                                Dibatalkan
                            </span>
                        @else
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">
                                Selesai
                            </span>
                        @endif
                    </div>
                    <h1 class="text-lg sm:text-xl font-bold text-slate-900 m-0 mt-1 font-mono tracking-tight">
                        #{{ $materialUsage->usage_number }}
                    </h1>
                </div>

                <div class="sm:text-right text-xs text-slate-500">
                    <div class="font-semibold text-slate-800">PT ARSIKON CIPTA KARYA</div>
                    <div class="mt-0.5">
                        {{ \Carbon\Carbon::parse($materialUsage->usage_date)->translatedFormat('d F Y') }}
                    </div>
                </div>
            </div>

            {{-- Metadata 4 Kolom --}}
            <div class="usage-meta-grid text-xs">
                <div class="usage-meta-cell">
                    <span class="text-[11px] font-medium uppercase tracking-wider text-slate-500 block mb-1">
                        No. Pemakaian
                    </span>
                    <div class="font-semibold text-slate-900 font-mono">
                        {{ $materialUsage->usage_number }}
                    </div>
                    <div class="text-[11px] text-slate-500 mt-0.5">
                        {{ \Carbon\Carbon::parse($materialUsage->usage_date)->format('d/m/Y') }}
                    </div>
                </div>

                <div class="usage-meta-cell">
                    <span class="text-[11px] font-medium uppercase tracking-wider text-slate-500 block mb-1">
                        Pemakai (Mandor / Tukang)
                    </span>
                    <div class="font-semibold text-slate-900">
                        {{ $materialUsage->recipient_name }}
                    </div>
                    <div class="text-[11px] text-slate-500 mt-0.5">
                        Zona: {{ $materialUsage->job_section ?: 'Pekerjaan Umum' }}
                    </div>
                </div>

                <div class="usage-meta-cell">
                    <span class="text-[11px] font-medium uppercase tracking-wider text-slate-500 block mb-1">
                        Gudang Asal Barang
                    </span>
                    <div class="font-semibold text-slate-900">
                        {{ $materialUsage->warehouse?->name ?? 'Gudang Pusat' }}
                    </div>
                    <div class="text-[11px] text-slate-500 mt-0.5">
                        {{ $materialUsage->project?->name ? 'Proyek: ' . $materialUsage->project->name : 'Gudang Operasional' }}
                    </div>
                </div>

                <div class="usage-meta-cell">
                    <span class="text-[11px] font-medium uppercase tracking-wider text-slate-500 block mb-1">
                        Petugas &amp; Referensi
                    </span>
                    <div class="font-semibold text-slate-900">
                        {{ $materialUsage->issuedBy?->name ?? 'Admin Gudang' }}
                    </div>
                    <div class="text-[11px] text-slate-500 mt-0.5">
                        @if($materialUsage->materialRequest)
                            <a href="{{ route('material-requests.show', $materialUsage->materialRequest) }}" class="text-slate-700 font-medium underline hover:text-slate-900">
                                MR #{{ $materialUsage->materialRequest->request_number }}
                            </a>
                        @else
                            Pengeluaran Langsung
                        @endif
                    </div>
                </div>
            </div>

            @if($materialUsage->notes)
            <div class="px-6 py-3 bg-slate-50 border-b border-slate-200 text-xs text-slate-700">
                <span class="font-semibold text-slate-900">Catatan Keperluan:</span> {{ $materialUsage->notes }}
            </div>
            @endif

            {{-- 3. Tabel Rincian Material --}}
            <div class="px-6 py-4 flex items-center justify-between border-b border-slate-200">
                <h2 class="text-xs font-semibold text-slate-800 uppercase tracking-wider m-0">
                    Rincian Material yang Dikeluarkan
                </h2>
                <span class="text-xs text-slate-500 font-medium">
                    {{ $materialUsage->items->count() }} Jenis Item
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-semibold text-slate-600 uppercase tracking-wider">
                            <th class="py-2.5 px-4 text-center w-12">#</th>
                            <th class="py-2.5 px-4">Nama Material &amp; Spesifikasi</th>
                            <th class="py-2.5 px-4 w-36">Kategori</th>
                            <th class="py-2.5 px-4 text-right w-40">Jumlah Keluar</th>
                            <th class="py-2.5 px-4">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 text-xs">
                        @forelse($materialUsage->items as $index => $item)
                        @php
                            $isCustom = $item->isCustom();
                            $categoryName = $isCustom ? 'Custom' : ($item->material?->category?->name ?? 'Umum');
                        @endphp
                        <tr class="hover:bg-slate-50/60">
                            <td class="py-3 px-4 text-center text-slate-400 font-medium">
                                {{ $index + 1 }}
                            </td>
                            <td class="py-3 px-4">
                                <div class="font-semibold text-slate-900 text-xs sm:text-sm">
                                    {{ $item->displayName() }}
                                    @if($isCustom)
                                        <span class="text-[11px] font-normal text-slate-500 ml-1">(Item Custom)</span>
                                    @endif
                                </div>
                                @if(!$isCustom && $item->material)
                                    <div class="text-[11px] text-slate-500 mt-0.5">
                                        @php
                                            $specs = array_filter([
                                                $item->material->type,
                                                $item->material->brand ? 'Merek: ' . $item->material->brand : null,
                                                $item->material->size,
                                            ]);
                                        @endphp
                                        {{ $specs ? implode(' · ', $specs) : '-' }}
                                    </div>
                                @elseif($isCustom)
                                    <div class="text-[11px] text-slate-500 mt-0.5">Item pengeluaran non-master</div>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-slate-700 font-medium">
                                {{ $categoryName }}
                            </td>
                            <td class="py-3 px-4 text-right" style="font-variant-numeric: tabular-nums;">
                                <span class="font-semibold text-slate-900 text-sm">
                                    {{ format_quantity($item->quantity) }}
                                </span>
                                <span class="text-slate-500 text-[11px] ml-1">{{ $item->displayUnit() }}</span>
                            </td>
                            <td class="py-3 px-4 text-slate-600">
                                {{ $item->notes ?: '-' }}
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="py-8 text-center text-slate-400 text-xs">
                                Tidak ada item material tercatat.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="bg-slate-50 border-t border-slate-200 text-xs font-semibold">
                        <tr>
                            <td colspan="3" class="py-3 px-4 text-slate-700">
                                Total Akumulasi Material Dikeluarkan
                            </td>
                            <td class="py-3 px-4 text-right text-slate-900" style="font-variant-numeric: tabular-nums;">
                                {{ format_quantity($materialUsage->items->sum('quantity')) }}
                                <span class="text-[11px] text-slate-500 font-normal">unit</span>
                            </td>
                            <td class="py-3 px-4 text-slate-500 font-normal text-[11px]">
                                {{ $materialUsage->items->count() }} Jenis Item
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div class="px-6 py-2.5 bg-slate-50/70 border-t border-slate-200 flex items-center justify-between flex-wrap gap-2 text-[11px] text-slate-600">
                <span>Stok fisik telah dipotong otomatis dari gudang <strong>{{ $materialUsage->warehouse?->name }}</strong>.</span>
                <span class="text-slate-500 font-mono">
                    Status: {{ $materialUsage->status === 'cancelled' ? 'Dibatalkan' : 'Selesai' }}
                </span>
            </div>

            {{-- 4. Serah Terima (2 Kolom Sejajar, Tanpa Nested Card) --}}
            <div class="usage-sign-grid bg-white">
                <div class="usage-sign-cell">
                    <span class="text-[11px] font-medium uppercase tracking-wider text-slate-500 block mb-1">
                        Yang Menyerahkan (Petugas Gudang)
                    </span>
                    <div class="text-sm font-semibold text-slate-900">
                        {{ $materialUsage->issuedBy?->name ?? 'Admin Gudang' }}
                    </div>
                    <div class="text-xs text-slate-500 mt-0.5">
                        Logistik &amp; Pergudangan PT Arsikon
                    </div>
                    <div class="mt-3 pt-2.5 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-500">
                        <span>Waktu Pencatatan</span>
                        <span class="text-slate-700 font-medium">{{ $materialUsage->created_at?->format('d/m/Y H:i') ?? '-' }}</span>
                    </div>
                </div>

                <div class="usage-sign-cell">
                    <span class="text-[11px] font-medium uppercase tracking-wider text-slate-500 block mb-1">
                        Yang Menerima / Pemakai
                    </span>
                    <div class="text-sm font-semibold text-slate-900">
                        {{ $materialUsage->recipient_name }}
                    </div>
                    <div class="text-xs text-slate-500 mt-0.5">
                        Mandor / Tukang · Zona: {{ $materialUsage->job_section ?: 'Pekerjaan Lapangan' }}
                    </div>
                    <div class="mt-3 pt-2.5 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-500">
                        <span>Tujuan Pemakaian</span>
                        <span class="text-slate-700 font-medium truncate max-w-[240px]">{{ $materialUsage->job_section ?: 'Operasional Proyek' }}</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- 5. Riwayat & Jejak Audit (Full-Width) --}}
        <div class="usage-surface">
            <div class="px-6 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                <h2 class="text-xs font-semibold text-slate-800 uppercase tracking-wider m-0">
                    Riwayat &amp; Jejak Audit
                </h2>
                <span class="text-xs text-slate-500">
                    {{ $materialUsage->status === 'cancelled' ? '3 Langkah' : '2 Langkah' }}
                </span>
            </div>

            <div class="usage-audit-list text-xs">
                <div class="usage-audit-item">
                    <div class="font-semibold text-slate-900 mb-1">1. Pengeluaran Dicatat</div>
                    <div class="text-[11px] text-slate-600 leading-relaxed">
                        Oleh <strong>{{ $materialUsage->issuedBy?->name ?? 'Petugas' }}</strong> pada {{ $materialUsage->created_at ? $materialUsage->created_at->format('d/m/Y H:i') : '-' }}.
                    </div>
                    <div class="text-[11px] text-slate-500 mt-1.5">
                        Pemakai: {{ $materialUsage->recipient_name }}
                    </div>
                </div>

                <div class="usage-audit-item">
                    <div class="font-semibold text-slate-900 mb-1">2. Stok Gudang Dipotong</div>
                    <div class="text-[11px] text-slate-600 leading-relaxed">
                        Sebanyak <strong>{{ $materialUsage->items->count() }} jenis material</strong> dikeluarkan dari {{ $materialUsage->warehouse?->name ?? 'Gudang' }}.
                    </div>
                    <div class="text-[11px] text-slate-500 mt-1.5">
                        Terpotong otomatis oleh sistem
                    </div>
                </div>

                @if($materialUsage->materialRequest)
                <div class="usage-audit-item">
                    <div class="font-semibold text-slate-900 mb-1">3. Referensi Permintaan Material</div>
                    <div class="text-[11px] text-slate-600 leading-relaxed">
                        Terhubung dengan MR <a href="{{ route('material-requests.show', $materialUsage->materialRequest) }}" class="text-slate-900 font-semibold underline">#{{ $materialUsage->materialRequest->request_number }}</a>.
                    </div>
                    <div class="text-[11px] text-slate-500 mt-1.5">
                        Pemohon: {{ $materialUsage->materialRequest->requestedBy?->name ?? 'Staf' }}
                    </div>
                </div>
                @endif

                @if($materialUsage->status === 'cancelled')
                <div class="usage-audit-item bg-red-50/50">
                    <div class="font-semibold text-red-900 mb-1">Transaksi Dibatalkan</div>
                    <div class="text-[11px] text-red-700 leading-relaxed">
                        Oleh <strong>{{ $materialUsage->cancelledBy?->name ?? '-' }}</strong> pada {{ $materialUsage->cancelled_at ? $materialUsage->cancelled_at->format('d/m/Y H:i') : '-' }}.
                    </div>
                    @if($materialUsage->cancellation_reason)
                    <div class="text-[11px] text-red-800 mt-1.5 truncate">
                        {{ $materialUsage->cancellation_reason }}
                    </div>
                    @endif
                </div>
                @endif
            </div>
        </div>

        {{-- 6. Modal Pembatalan --}}
        @if($materialUsage->status === 'completed')
            @can('cancel material usages')
            <div x-show="showCancelModal" style="display: none;"
                 class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-900/50"
                 x-transition:enter="transition ease-out duration-150"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="transition ease-in duration-100"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0">
                <div class="bg-white rounded-xl max-w-md w-full p-5 shadow-lg border border-slate-200 space-y-4"
                     @click.away="showCancelModal = false">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-200">
                        <h3 class="text-sm font-semibold text-slate-900 m-0">Batalkan Pengeluaran Material</h3>
                        <button type="button" @click="showCancelModal = false" class="text-slate-400 hover:text-slate-600">
                            <x-lucide-x class="w-4 h-4" />
                        </button>
                    </div>

                    <p class="text-xs text-slate-600 leading-relaxed m-0">
                        Membatalkan transaksi <strong>#{{ $materialUsage->usage_number }}</strong> akan mengembalikan seluruh kuantitas material ke stok fisik gudang <strong>{{ $materialUsage->warehouse?->name }}</strong>.
                    </p>

                    <form method="POST" action="{{ route('material-usages.cancel', $materialUsage) }}"
                          data-confirm="Apakah Anda yakin ingin membatalkan transaksi pengeluaran material ini? Seluruh stok akan dikembalikan ke gudang fisik."
                          data-confirm-title="Konfirmasi Pembatalan Transaksi"
                          data-confirm-btn="Ya, Batalkan Transaksi"
                          data-confirm-danger="true">
                        @csrf
                        <div class="mb-4">
                            <label class="form-label text-xs font-semibold text-slate-700 block mb-1">
                                Alasan Pembatalan <span class="text-red-600">*</span>
                            </label>
                            <textarea name="cancellation_reason" class="form-control text-xs w-full p-2.5 rounded-lg border border-slate-300 focus:border-slate-500 focus:ring-0" rows="3" required
                                placeholder="Tuliskan alasan pembatalan transaksi pengeluaran material ini..."></textarea>
                            @error('cancellation_reason')
                                <div class="text-red-600 text-[11px] mt-1">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-200">
                            <button type="button" @click="showCancelModal = false" class="btn btn-light btn-sm text-xs px-3 py-1.5 rounded-lg border text-slate-700">
                                Batal
                            </button>
                            <button type="submit" class="btn btn-danger btn-sm text-xs px-3.5 py-1.5 rounded-lg bg-red-600 hover:bg-red-700 text-white font-medium inline-flex items-center gap-1.5">
                                <x-lucide-ban class="w-3.5 h-3.5" />
                                <span>Konfirmasi Batalkan</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            @endcan
        @endif
    </div>
</x-app-layout>
