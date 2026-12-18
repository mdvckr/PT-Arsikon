<x-app-layout>
    <x-slot name="title">Pencatatan Nota Pembelian Harian</x-slot>

    <div class="w-full space-y-4">
        {{-- 1. Header Halaman --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <div class="flex items-center gap-2.5 flex-wrap">
                    <h1 class="text-xl font-bold text-slate-900 tracking-tight m-0">
                        Pencatatan Nota Pembelian Harian
                    </h1>
                    @if(isset($selectedProject) && $selectedProject)
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md text-xs font-medium bg-slate-100 text-slate-700 border border-slate-200">
                            <x-lucide-building-2 class="w-3.5 h-3.5 text-slate-500" />
                            {{ $selectedProject->name }}
                        </span>
                    @endif
                </div>
                <p class="text-xs text-slate-500 mt-1 m-0">
                    @if(isset($selectedProject) && $selectedProject)
                        Daftar dan pengelolaan catatan pembelian harian proyek {{ $selectedProject->name }}.
                    @else
                        Daftar dan pengelolaan catatan pembelian harian seluruh proyek.
                    @endif
                </p>
            </div>

            @if(!auth()->user()->hasRole('Owner'))
            <div class="flex items-center gap-2 flex-wrap shrink-0">
                {{-- Dropdown Tindakan Sekunder: Laporan & Export --}}
                <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                    <button type="button" @click="open = !open"
                            class="h-9 px-3.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 transition">
                        <x-lucide-file-text class="w-3.5 h-3.5 text-slate-500" />
                        <span>Laporan &amp; Export</span>
                        <x-lucide-chevron-down class="w-3.5 h-3.5 text-slate-400 transition-transform" ::class="open ? 'rotate-180' : ''" />
                    </button>

                    <div x-show="open" x-transition.opacity style="display:none;"
                         class="absolute right-0 mt-1.5 w-52 bg-white rounded-lg border border-slate-200 shadow-lg py-1 z-30">
                        <button type="button" @click="open = false; openPrintModal('weekly')"
                                class="w-full text-left px-3.5 py-2 text-xs text-slate-700 hover:bg-slate-50 flex items-center gap-2">
                            <x-lucide-printer class="w-3.5 h-3.5 text-slate-400" />
                            <span>Laporan Mingguan</span>
                        </button>
                        <button type="button" @click="open = false; openPrintModal('monthly')"
                                class="w-full text-left px-3.5 py-2 text-xs text-slate-700 hover:bg-slate-50 flex items-center gap-2">
                            <x-lucide-calendar class="w-3.5 h-3.5 text-slate-400" />
                            <span>Laporan Bulanan</span>
                        </button>
                        <div class="my-1 border-t border-slate-100"></div>
                        <a href="{{ route('purchase-receipts.export-weekly', request()->only(['project_id', 'date', 'search'])) }}"
                           @click="open = false"
                           class="w-full text-left px-3.5 py-2 text-xs text-slate-700 hover:bg-slate-50 flex items-center gap-2 no-underline">
                            <x-lucide-file-spreadsheet class="w-3.5 h-3.5 text-slate-400" />
                            <span>Export Excel (.xlsx)</span>
                        </a>
                    </div>
                </div>
            
            </div>
            @endif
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

        {{-- 2. Area Filter (1 Baris pada Desktop/Laptop) --}}
        <style>
            .receipt-filter-row {
                display: grid;
                grid-template-columns: minmax(170px, 1.3fr) minmax(140px, 1fr) 150px minmax(200px, 1.6fr) auto;
                gap: 8px;
                align-items: center;
            }
            @media (max-width: 900px) {
                .receipt-filter-row {
                    grid-template-columns: 1fr 1fr;
                }
                .receipt-filter-search {
                    grid-column: 1 / -1;
                }
            }
            @media (max-width: 560px) {
                .receipt-filter-row {
                    grid-template-columns: 1fr;
                }
            }
        </style>
        <div class="bg-white rounded-xl border border-slate-200 p-3">
            <form method="GET" action="{{ route('purchase-receipts.index') }}" class="receipt-filter-row">
                <select name="project_id" onchange="this.form.submit()" aria-label="Filter Proyek"
                        class="w-full h-9 px-3 text-xs bg-white border border-slate-300 rounded-lg text-slate-700 focus:outline-none focus:border-slate-500">
                    <option value="">Semua Proyek</option>
                    @foreach($projects as $proj)
                        <option value="{{ $proj->id }}" {{ request('project_id') == $proj->id ? 'selected' : '' }}>
                            {{ $proj->name }}
                        </option>
                    @endforeach
                </select>

                <select name="payment_status" onchange="this.form.submit()" aria-label="Filter Status Pembayaran"
                        class="w-full h-9 px-3 text-xs bg-white border border-slate-300 rounded-lg text-slate-700 focus:outline-none focus:border-slate-500">
                    <option value="">Semua Status</option>
                    <option value="paid" {{ request('payment_status') === 'paid' ? 'selected' : '' }}>Tercatat (Lunas)</option>
                    <option value="deficit" {{ request('payment_status') === 'deficit' ? 'selected' : '' }}>Piutang (Defisit Kas)</option>
                    <option value="piutang" {{ request('payment_status') === 'piutang' ? 'selected' : '' }}>Piutang (Belum Lunas)</option>
                    <option value="unpaid" {{ request('payment_status') === 'unpaid' ? 'selected' : '' }}>Belum Dibayar</option>
                </select>

                <input type="date" name="date" value="{{ request('date') }}" onchange="this.form.submit()" aria-label="Filter Tanggal"
                       class="w-full h-9 px-3 text-xs bg-white border border-slate-300 rounded-lg text-slate-700 focus:outline-none focus:border-slate-500">

                <div class="receipt-filter-search relative">
                    <x-lucide-search class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari no. nota atau supplier..."
                           style="padding-left: 32px;"
                           class="w-full h-9 pr-3 text-xs bg-white border border-slate-300 rounded-lg text-slate-700 focus:outline-none focus:border-slate-500">
                </div>

                <button type="submit" title="Cari"
                        class="h-9 px-4 rounded-lg border border-slate-300 bg-slate-50 hover:bg-slate-100 text-slate-700 text-xs font-semibold inline-flex items-center justify-center shrink-0 transition cursor-pointer">
                    Cari
                </button>
            </form>
        </div>

        {{-- 3. Daftar Grup Mingguan --}}
        @forelse($groupedWeeks as $weekIdx => $week)
            @php
                $weekTitle = $week->week_number ? ('Minggu ke-' . $week->week_number) : 'Tanpa Tanggal';
                $weekRange = ($week->start_date && $week->end_date)
                    ? ($week->start_date->translatedFormat('d F Y') . ' – ' . $week->end_date->translatedFormat('d F Y'))
                    : '';
                $firstRec = ($week->days->isNotEmpty() && $week->days->first()->receipts->isNotEmpty())
                    ? $week->days->first()->receipts->first()
                    : null;
                $projId = $firstRec ? (request('project_id') ?: ($firstRec->project_id ?? null)) : null;
                $firstDate = ($firstRec && $firstRec->receipt_date) ? $firstRec->receipt_date->format('Y-m-d') : null;
            @endphp

            <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
                {{-- Header Mingguan (Netral & Ringkas) --}}
                <div onclick="toggleWeek('{{ $weekIdx }}')"
                     class="px-4 py-3 bg-slate-50/90 hover:bg-slate-100/70 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5 cursor-pointer select-none transition">
                    <div class="flex items-start sm:items-center gap-2.5">
                        <x-lucide-chevron-down id="week-icon-{{ $weekIdx }}" class="w-4 h-4 text-slate-400 mt-0.5 sm:mt-0 shrink-0 transition-transform duration-150" />
                        <div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="text-sm font-bold text-slate-900">{{ $weekTitle }}</span>
                                @if($weekRange)
                                    <span class="text-xs text-slate-500">{{ $weekRange }}</span>
                                @endif
                            </div>
                            <div class="text-[11px] text-slate-500 mt-0.5">
                                {{ $week->count }} Nota &bull; {{ count($week->days) }} hari transaksi
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-between sm:justify-end gap-3 pl-6 sm:pl-0">
                        <div class="text-left sm:text-right">
                            <span class="text-[11px] text-slate-500 block leading-tight">Total Pengeluaran</span>
                            <span class="text-sm font-bold text-slate-900 tabular-nums">
                                Rp {{ number_format($week->total, 0, ',', '.') }}
                            </span>
                        </div>

                        @if($firstRec && !auth()->user()->hasRole('Owner'))
                        <div class="relative" x-data="{ open: false }" @click.stop @click.outside="open = false">
                            <button type="button" @click="open = !open" title="Tindakan Mingguan"
                                    class="h-8 px-2.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 text-xs font-medium inline-flex items-center gap-1 transition">
                                <x-lucide-more-vertical class="w-3.5 h-3.5" />
                                <span class="hidden sm:inline">Tindakan</span>
                            </button>

                            <div x-show="open" x-transition.opacity style="display:none;"
                                 class="absolute right-0 mt-1 w-52 bg-white rounded-lg border border-slate-200 shadow-lg py-1 z-20">
                                <a href="{{ route('purchase-receipts.weekly-report', array_filter(['project_id' => $projId, 'date' => $firstDate])) }}"
                                   target="_blank" @click="open = false"
                                   class="w-full text-left px-3.5 py-2 text-xs text-slate-700 hover:bg-slate-50 flex items-center gap-2 no-underline">
                                    <x-lucide-printer class="w-3.5 h-3.5 text-slate-400" />
                                    <span>Cetak Laporan Minggu Ini</span>
                                </a>
                                <a href="{{ route('purchase-receipts.export-weekly', array_filter(['project_id' => $projId, 'date' => $firstDate])) }}"
                                   @click="open = false"
                                   class="w-full text-left px-3.5 py-2 text-xs text-slate-700 hover:bg-slate-50 flex items-center gap-2 no-underline">
                                    <x-lucide-file-spreadsheet class="w-3.5 h-3.5 text-slate-400" />
                                    <span>Export Excel Minggu Ini</span>
                                </a>
                                <div class="my-1 border-t border-slate-100"></div>
                                <a href="{{ route('project-notes.index', array_filter(['project_id' => $projId, 'date' => $firstDate])) }}"
                                   @click="open = false"
                                   class="w-full text-left px-3.5 py-2 text-xs text-slate-700 hover:bg-slate-50 flex items-center gap-2 no-underline">
                                    <x-lucide-clipboard-list class="w-3.5 h-3.5 text-slate-400" />
                                    <span>Catatan Material &amp; Alat</span>
                                </a>
                            </div>
                        </div>
                        @endif
                    </div>
                </div>

                {{-- Isi Minggu: Pengelompokan Harian --}}
                <div id="week-content-{{ $weekIdx }}" class="week-content divide-y divide-slate-200">
                    @foreach($week->days as $dayIdx => $day)
                        @php $dayUid = $weekIdx . '-' . $dayIdx; @endphp
                        <div>
                            {{-- Subheader Harian (Sederhana & Rapi) --}}
                            <div onclick="toggleDay('{{ $dayUid }}')"
                                 class="px-4 py-2.5 bg-white hover:bg-slate-50/70 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2 cursor-pointer select-none transition">
                                <div class="flex items-center gap-2">
                                    <x-lucide-chevron-down id="day-icon-{{ $dayUid }}" class="w-3.5 h-3.5 text-slate-400 transition-transform duration-150" />
                                    <span class="text-xs font-semibold text-slate-800">Hari: {{ $day->date_label }}</span>
                                    <span class="text-xs text-slate-400">&bull;</span>
                                    <span class="text-xs text-slate-500">{{ $day->count }} Nota</span>
                                </div>
                                <div class="text-xs text-slate-600">
                                    Subtotal Hari: <strong class="text-slate-900 tabular-nums">Rp {{ number_format($day->total, 0, ',', '.') }}</strong>
                                </div>
                            </div>

                            {{-- Tabel Nota Hari Ini --}}
                            <div id="day-content-{{ $dayUid }}" class="overflow-x-auto">
                                <table class="w-full text-left border-collapse text-xs">
                                    <thead>
                                        <tr class="bg-slate-50/60 border-b border-slate-200 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                            <th class="py-2.5 px-3 text-center w-10">No</th>
                                            <th class="py-2.5 px-3 w-36">No. Nota Fisik</th>
                                            <th class="py-2.5 px-3">Supplier / Toko</th>
                                            <th class="py-2.5 px-3 w-28">Item</th>
                                            <th class="py-2.5 px-3">Nama Barang</th>
                                            <th class="py-2.5 px-3 w-40">Status Pembayaran</th>
                                            <th class="py-2.5 px-3 text-right w-36">Total Belanja</th>
                                            <th class="py-2.5 px-3 w-36">Dicatat Oleh</th>
                                            <th class="py-2.5 px-3 text-center w-20">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @foreach($day->receipts as $idx => $receipt)
                                        <tr class="hover:bg-slate-50/70 transition-colors">
                                            <td class="py-2.5 px-3 text-center text-slate-400 font-mono">{{ $idx + 1 }}</td>
                                            <td class="py-2.5 px-3">
                                                <span class="font-mono font-medium text-slate-800">{{ $receipt->receipt_number ?? '-' }}</span>
                                                @if(!request('project_id'))
                                                    <div class="text-[11px] text-slate-500 mt-0.5 truncate max-w-[160px]" title="{{ $receipt->project?->name ?? ($receipt->project_name ?? '-') }}">
                                                        {{ $receipt->project?->name ?? ($receipt->project_name ?? '-') }}
                                                    </div>
                                                @endif
                                            </td>
                                            <td class="py-2.5 px-3 font-semibold text-slate-800">
                                                {{ $receipt->supplier_name ?? $receipt->supplier?->name ?? '-' }}
                                            </td>
                                            <td class="py-2.5 px-3">
                                                @php
                                                    $types = $receipt->items->pluck('item_type')->filter()->unique();
                                                    if ($types->isEmpty()) {
                                                        $types = collect(['Material']);
                                                    }
                                                @endphp
                                                <div class="flex flex-wrap gap-1">
                                                    @foreach($types as $tp)
                                                        @php
                                                            $tpClass = match(strtolower($tp)) {
                                                                'alat' => 'bg-amber-50 text-amber-700 border-amber-200',
                                                                'konsumsi' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                                                'operasional' => 'bg-sky-50 text-sky-700 border-sky-200',
                                                                default => 'bg-slate-100 text-slate-700 border-slate-200',
                                                            };
                                                        @endphp
                                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium border {{ $tpClass }}">
                                                            {{ $tp }}
                                                        </span>
                                                    @endforeach
                                                </div>
                                            </td>
                                            <td class="py-2.5 px-3">
                                                @php
                                                    $firstItem = $receipt->items->first();
                                                    $itemCount = $receipt->items->count();
                                                @endphp
                                                @if($itemCount > 0 && $firstItem)
                                                    <div class="flex items-center gap-1.5 flex-wrap">
                                                        <span class="font-medium text-slate-800">{{ $firstItem->item_name ?: ($firstItem->material_name ?: 'Item Nota') }}</span>
                                                        @if($itemCount > 1)
                                                            <a href="{{ route('purchase-receipts.show', $receipt) }}"
                                                               class="text-[11px] text-slate-500 hover:text-slate-800 underline decoration-slate-300"
                                                               title="{{ $receipt->items->pluck('item_name')->join(', ') }}">
                                                                +{{ $itemCount - 1 }} item lainnya
                                                            </a>
                                                        @endif
                                                    </div>
                                                    @if($firstItem->unit_name || $firstItem->quantity)
                                                        <span class="text-[11px] text-slate-400 block mt-0.5">
                                                            {{ number_format($firstItem->quantity, $firstItem->quantity == floor($firstItem->quantity) ? 0 : 2, ',', '.') }} {{ $firstItem->unit_name ?? 'Bh' }}
                                                        </span>
                                                    @endif
                                                @else
                                                    <span class="text-slate-400">-</span>
                                                @endif
                                            </td>
                                            <td class="py-2.5 px-3">
                                                @if($receipt->payment_status === 'piutang')
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium bg-rose-50 text-rose-700 border border-rose-200">
                                                        Piutang (Belum Lunas)
                                                    </span>
                                                    @if($receipt->due_date)
                                                        <div class="text-[11px] text-rose-600 mt-0.5">
                                                            Tempo: {{ $receipt->due_date->format('d/m/Y') }}
                                                        </div>
                                                    @endif
                                                @elseif($receipt->is_talangan)
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium bg-amber-50 text-amber-800 border border-amber-200"
                                                          title="Ditalangi pribadi oleh: {{ $receipt->paid_by_name ?? 'Staf Lapangan' }}">
                                                        Talangan: {{ $receipt->paid_by_name ? Str::limit($receipt->paid_by_name, 14) : 'Pribadi' }}
                                                    </span>
                                                @elseif($receipt->payment_status === 'paid' && (($receipt->computed_deficit ?? 0) > 0 || ((float)$receipt->balance_shortage > 0 && !$receipt->is_talangan && $receipt->settlement_source !== 'central_payment')))
                                                    @php
                                                        $deficitAmt = ($receipt->computed_deficit ?? 0) > 0 ? $receipt->computed_deficit : (float)$receipt->balance_shortage;
                                                    @endphp
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium bg-rose-50 text-rose-700 border border-rose-200">
                                                        Piutang (Defisit Kas)
                                                    </span>
                                                    <div class="text-[11px] text-rose-600 mt-0.5">
                                                        -Rp {{ number_format($deficitAmt, 0, ',', '.') }}
                                                    </div>
                                                @elseif($receipt->payment_status === 'paid')
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                        {{ $receipt->settlement_source === 'central_payment' ? 'Lunas (Bayar Pusat)' : 'Tercatat (Lunas)' }}
                                                    </span>
                                                @elseif($receipt->payment_status === 'waiting_balance')
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium bg-amber-50 text-amber-800 border border-amber-200">
                                                        Menunggu Saldo
                                                    </span>
                                                    @if((float)$receipt->balance_shortage > 0)
                                                        <div class="text-[11px] text-rose-600 mt-0.5">
                                                            Kurang Rp {{ number_format($receipt->balance_shortage, 0, ',', '.') }}
                                                        </div>
                                                    @endif
                                                @else
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium bg-slate-100 text-slate-700 border border-slate-200">
                                                        {{ $receipt->status_label }}
                                                    </span>
                                                @endif
                                            </td>
                                            <td class="py-2.5 px-3 text-right font-semibold text-slate-900 tabular-nums whitespace-nowrap">
                                                Rp {{ number_format($receipt->total_amount, 0, ',', '.') }}
                                            </td>
                                            <td class="py-2.5 px-3 text-slate-600">
                                                {{ $receipt->creator?->name ?? '-' }}
                                            </td>
                                            <td class="py-2.5 px-3 text-center whitespace-nowrap">
                                                @if(!auth()->user()->hasRole('Owner'))
                                                <div class="inline-flex items-center justify-center gap-1">
                                                    <a href="{{ route('purchase-receipts.show', $receipt) }}"
                                                       class="w-7 h-7 rounded-md border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 inline-flex items-center justify-center transition"
                                                       title="Detail Nota">
                                                        <x-lucide-eye class="w-3.5 h-3.5" />
                                                    </a>
                                                    @can('delete purchase receipts')
                                                        <form action="{{ route('purchase-receipts.destroy', $receipt) }}" method="POST" class="inline m-0"
                                                              data-confirm="{{ $receipt->deducted_project_cash ? 'Hapus nota ' . ($receipt->receipt_number ?? '#'.$receipt->id) . '? Saldo kas operasional proyek akan otomatis dikembalikan (refund).' : 'Hapus nota ' . ($receipt->receipt_number ?? '#'.$receipt->id) . '?' }}"
                                                              data-confirm-title="Konfirmasi Hapus Nota Pembelian"
                                                              data-confirm-btn="Ya, Hapus Nota"
                                                              data-confirm-danger="true">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit"
                                                                    class="w-7 h-7 rounded-md border border-slate-200 bg-white hover:bg-rose-50 hover:border-rose-200 text-rose-600 inline-flex items-center justify-center transition"
                                                                    title="Hapus Nota">
                                                                <x-lucide-trash-2 class="w-3.5 h-3.5" />
                                                            </button>
                                                        </form>
                                                    @endcan
                                                </div>
                                                @endif
                                            </td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @empty
            <div class="bg-white rounded-xl border border-slate-200 py-14 px-6 text-center">
                <x-lucide-receipt class="w-10 h-10 text-slate-300 mx-auto mb-3" />
                <h3 class="text-sm font-semibold text-slate-800 m-0">Belum Ada Pencatatan Nota Pembelian Harian</h3>
                <p class="text-xs text-slate-500 mt-1 mb-0">Gunakan tombol "Catat Nota Baru" untuk menambahkan nota belanja harian proyek.</p>
            </div>
        @endforelse

        @if($receipts->hasPages())
            <div class="bg-white rounded-xl border border-slate-200 px-4 py-3">
                {{ $receipts->links() }}
            </div>
        @endif
    </div>

    {{-- Modal Cetak Laporan Mingguan --}}
    <div id="modalPrintWeekly" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,0.5);z-index:9999;align-items:center;justify-content:center;padding:16px;">
        <div class="bg-white rounded-xl border border-slate-200 shadow-xl w-full max-w-md overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <x-lucide-printer class="w-4 h-4 text-slate-600" />
                    <h3 class="text-sm font-bold text-slate-900 m-0">Cetak Laporan Kas Mingguan</h3>
                </div>
                <button type="button" onclick="closePrintModal('weekly')" class="text-slate-400 hover:text-slate-600 text-lg leading-none bg-transparent border-0 cursor-pointer">&times;</button>
            </div>

            <form action="{{ route('purchase-receipts.weekly-report') }}" method="GET" target="_blank" onsubmit="setTimeout(() => closePrintModal('weekly'), 300)">
                <div class="p-5 space-y-3.5">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Pilih Proyek</label>
                        <select name="project_id" class="w-full h-9 px-3 text-xs border border-slate-300 rounded-lg bg-white text-slate-700">
                            <option value="">Semua Proyek / Default</option>
                            @foreach($projects as $proj)
                                <option value="{{ $proj->id }}" {{ request('project_id') == $proj->id ? 'selected' : '' }}>
                                    {{ $proj->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Pilih Tanggal Acuan Minggu</label>
                        <input type="date" name="date" value="{{ request('date', date('Y-m-d')) }}" required
                               class="w-full h-9 px-3 text-xs border border-slate-300 rounded-lg bg-white text-slate-700">
                        <p class="text-[11px] text-slate-500 mt-1.5 mb-0">
                            Sistem menarik seluruh nota dalam 1 minggu penuh (Senin s/d Minggu) berdasarkan tanggal yang dipilih.
                        </p>
                    </div>
                </div>

                <div class="px-5 py-3 bg-slate-50 border-t border-slate-200 flex justify-end gap-2">
                    <button type="button" onclick="closePrintModal('weekly')" class="h-8 px-3.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 text-xs font-medium cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="h-8 px-4 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold inline-flex items-center gap-1.5 border-0 cursor-pointer">
                        <x-lucide-printer class="w-3.5 h-3.5" /> Buka Laporan Cetak
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Cetak Laporan Bulanan --}}
    <div id="modalPrintMonthly" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,0.5);z-index:9999;align-items:center;justify-content:center;padding:16px;">
        <div class="bg-white rounded-xl border border-slate-200 shadow-xl w-full max-w-md overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <x-lucide-calendar class="w-4 h-4 text-slate-600" />
                    <h3 class="text-sm font-bold text-slate-900 m-0">Cetak Laporan Kas Bulanan</h3>
                </div>
                <button type="button" onclick="closePrintModal('monthly')" class="text-slate-400 hover:text-slate-600 text-lg leading-none bg-transparent border-0 cursor-pointer">&times;</button>
            </div>

            <form action="{{ route('purchase-receipts.monthly-report') }}" method="GET" target="_blank" onsubmit="setTimeout(() => closePrintModal('monthly'), 300)">
                <div class="p-5 space-y-3.5">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Pilih Proyek</label>
                        <select name="project_id" class="w-full h-9 px-3 text-xs border border-slate-300 rounded-lg bg-white text-slate-700">
                            <option value="">Semua Proyek / Default</option>
                            @foreach($projects as $proj)
                                <option value="{{ $proj->id }}" {{ request('project_id') == $proj->id ? 'selected' : '' }}>
                                    {{ $proj->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Bulan</label>
                            @php
                                $curMonth = (int) (request('date') ? date('n', strtotime(request('date'))) : date('n'));
                                $monthNames = [
                                    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                                    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                                    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
                                ];
                            @endphp
                            <select name="month" class="w-full h-9 px-3 text-xs border border-slate-300 rounded-lg bg-white text-slate-700">
                                @foreach($monthNames as $num => $name)
                                    <option value="{{ $num }}" {{ $curMonth == $num ? 'selected' : '' }}>
                                        {{ $name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Tahun</label>
                            @php $curYear = (int) (request('date') ? date('Y', strtotime(request('date'))) : date('Y')); @endphp
                            <select name="year" class="w-full h-9 px-3 text-xs border border-slate-300 rounded-lg bg-white text-slate-700">
                                @for($y = $curYear - 2; $y <= $curYear + 2; $y++)
                                    <option value="{{ $y }}" {{ $curYear == $y ? 'selected' : '' }}>
                                        {{ $y }}
                                    </option>
                                @endfor
                            </select>
                        </div>
                    </div>
                    <p class="text-[11px] text-slate-500 mb-0">
                        Laporan mencakup rekap nota harian selama 1 bulan penuh (A4 Landscape).
                    </p>
                </div>

                <div class="px-5 py-3 bg-slate-50 border-t border-slate-200 flex justify-end gap-2">
                    <button type="button" onclick="closePrintModal('monthly')" class="h-8 px-3.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 text-xs font-medium cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="h-8 px-4 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold inline-flex items-center gap-1.5 border-0 cursor-pointer">
                        <x-lucide-printer class="w-3.5 h-3.5" /> Buka Laporan Cetak
                    </button>
                </div>
            </form>
        </div>
    </div>

    @push('scripts')
    <script>
        function toggleWeek(idx) {
            const content = document.getElementById('week-content-' + idx);
            const icon = document.getElementById('week-icon-' + idx);
            if (!content) return;
            const isHidden = (content.style.display === 'none');
            content.style.display = isHidden ? 'block' : 'none';
            if (icon) {
                icon.style.transform = isHidden ? 'rotate(0deg)' : 'rotate(-90deg)';
            }
        }

        function toggleDay(uid) {
            const content = document.getElementById('day-content-' + uid);
            const icon = document.getElementById('day-icon-' + uid);
            if (!content) return;
            const isHidden = (content.style.display === 'none');
            content.style.display = isHidden ? 'block' : 'none';
            if (icon) {
                icon.style.transform = isHidden ? 'rotate(0deg)' : 'rotate(-90deg)';
            }
        }

        function toggleAllWeeks(expand) {
            document.querySelectorAll('.week-content').forEach(c => {
                c.style.display = expand ? 'block' : 'none';
            });
            document.querySelectorAll('[id^="week-icon-"]').forEach(icon => {
                icon.style.transform = expand ? 'rotate(0deg)' : 'rotate(-90deg)';
            });
        }

        function openPrintModal(type) {
            const modalId = type === 'weekly' ? 'modalPrintWeekly' : 'modalPrintMonthly';
            const modal = document.getElementById(modalId);
            if (modal) modal.style.display = 'flex';
        }

        function closePrintModal(type) {
            const modalId = type === 'weekly' ? 'modalPrintWeekly' : 'modalPrintMonthly';
            const modal = document.getElementById(modalId);
            if (modal) modal.style.display = 'none';
        }

        window.addEventListener('click', function(e) {
            if (e.target.id === 'modalPrintWeekly') closePrintModal('weekly');
            if (e.target.id === 'modalPrintMonthly') closePrintModal('monthly');
        });
        window.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closePrintModal('weekly');
                closePrintModal('monthly');
            }
        });
    </script>
    @endpush
</x-app-layout>
