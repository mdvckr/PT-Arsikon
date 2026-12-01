<x-app-layout>
    <x-slot name="title">Permintaan Saldo Kas Operasional Proyek</x-slot>

    <div class="w-full space-y-4">
        {{-- Breadcrumb & Header Halaman --}}
        <div>
            <div class="flex items-center gap-1.5 text-xs text-slate-500 mb-1.5">
                <a href="{{ route('payments.index') }}" class="text-slate-600 hover:text-slate-900 no-underline">Keuangan</a>
                <span>/</span>
                <span class="text-slate-800 font-medium">Permintaan Saldo Kas Operasional Proyek</span>
            </div>

            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h1 class="text-xl font-bold text-slate-900 tracking-tight m-0">
                        Permintaan Saldo Kas Operasional Proyek
                    </h1>
                    <p class="text-xs text-slate-500 mt-1 m-0">
                        Daftar monitoring permohonan dana kas operasional lapangan per bulan. Buka detail untuk pemeriksaan, cetak, atau persetujuan.
                    </p>
                </div>

                <div class="shrink-0">
                    <a href="{{ route('payments.index') }}"
                       class="h-9 px-3.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 transition no-underline">
                        <x-lucide-arrow-left class="w-3.5 h-3.5 text-slate-500" />
                        <span>Kembali ke Keuangan</span>
                    </a>
                </div>
            </div>
        </div>

        @if(session('success'))
            <div class="px-4 py-3 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium flex items-center gap-2">
                <x-lucide-circle-check class="w-4 h-4 text-emerald-600 shrink-0" />
                <span>{{ session('success') }}</span>
            </div>
        @endif

        {{-- Statistik Ringkasan (Sederhana & Konsisten) --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="bg-white rounded-xl border border-slate-200 px-4 py-3">
                <span class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider block">Menunggu Approval Admin Pengadaan</span>
                <div class="flex items-baseline gap-2 mt-1">
                    <span class="text-xl font-bold tabular-nums {{ $metrics['pending_count'] > 0 ? 'text-amber-700' : 'text-slate-900' }}">
                        {{ $metrics['pending_count'] }}
                    </span>
                    <span class="text-xs text-slate-500">Pengajuan</span>
                </div>
                <span class="text-[11px] text-slate-400 mt-0.5 block">Permohonan belum diproses</span>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 px-4 py-3">
                <span class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider block">Total Dana Diajukan</span>
                <span class="text-xl font-bold text-slate-900 mt-1 block tabular-nums">
                    Rp {{ number_format($metrics['total_amount'], 0, ',', '.') }}
                </span>
                <span class="text-[11px] text-slate-400 mt-0.5 block">Akumulasi seluruh permohonan</span>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 px-4 py-3">
                <span class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider block">Total Dana Sudah Dicairkan</span>
                <span class="text-xl font-bold text-emerald-700 mt-1 block tabular-nums">
                    Rp {{ number_format($metrics['approved_amount'], 0, ',', '.') }}
                </span>
                <span class="text-[11px] text-slate-400 mt-0.5 block">{{ $metrics['approved_count'] }} pengajuan disetujui</span>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 px-4 py-3">
                <span class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider block">Total Transaksi Pengajuan</span>
                <div class="flex items-baseline gap-2 mt-1">
                    <span class="text-xl font-bold text-slate-900 tabular-nums">{{ $metrics['total_count'] }}</span>
                    <span class="text-xs text-slate-500">Transaksi</span>
                </div>
                <span class="text-[11px] text-slate-400 mt-0.5 block">Riwayat pengajuan kas lapangan</span>
            </div>
        </div>

        {{-- Filter Bar Ringkas --}}
        <div class="bg-white rounded-xl border border-slate-200 p-3">
            <form method="GET" action="{{ route('payments.balance-requests.index') }}" class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5">
                <div class="flex flex-wrap items-center gap-2 flex-1">
                    <select name="project_id" onchange="this.form.submit()" aria-label="Filter Proyek"
                            class="h-9 px-3 text-xs bg-white border border-slate-300 rounded-lg text-slate-700 focus:outline-none focus:border-slate-500 sm:w-56">
                        <option value="">Semua Proyek</option>
                        @foreach($projects as $prj)
                            <option value="{{ $prj->id }}" {{ request('project_id') == $prj->id ? 'selected' : '' }}>
                                {{ $prj->name }}
                            </option>
                        @endforeach
                    </select>

                    <select name="status" onchange="this.form.submit()" aria-label="Filter Status"
                            class="h-9 px-3 text-xs bg-white border border-slate-300 rounded-lg text-slate-700 focus:outline-none focus:border-slate-500 sm:w-48">
                        <option value="">Semua Status</option>
                        <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Menunggu Persetujuan</option>
                        <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Disetujui</option>
                        <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Ditolak</option>
                    </select>

                    @if(request()->hasAny(['project_id', 'status']) && (request('project_id') || request('status')))
                        <a href="{{ route('payments.balance-requests.index') }}"
                           class="h-9 px-3 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 text-xs font-medium inline-flex items-center no-underline transition">
                            Reset
                        </a>
                    @endif
                </div>

                <span class="text-xs text-slate-500 shrink-0">
                    Menampilkan <strong class="text-slate-800">{{ $balanceRequests->count() }}</strong> transaksi pengajuan
                </span>
            </form>
        </div>

        {{-- Daftar Bulanan (Monitoring Only) --}}
        @php
            $monthsData = $groupedBalanceRequestMonths ?? $groupedBalanceRequestWeeks ?? collect();
        @endphp

        <div class="space-y-3">
            @forelse($monthsData as $mKey => $month)
                @php
                    $isExpanded = $month->has_pending || $month->is_current_month || $loop->first;
                @endphp
                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
                    {{-- Month Header --}}
                    <div onclick="toggleMonth('{{ $mKey }}')"
                         class="px-4 py-3 bg-slate-50/90 hover:bg-slate-100/70 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2.5 cursor-pointer select-none transition">
                        <div class="flex items-center gap-2.5">
                            <x-lucide-chevron-down id="icon-month-{{ $mKey }}"
                                                   class="month-toggle-icon w-4 h-4 text-slate-400 transition-transform duration-150"
                                                   style="{{ $isExpanded ? 'transform:rotate(0deg);' : 'transform:rotate(-90deg);' }}" />
                            <h2 class="text-sm font-bold text-slate-900 m-0">{{ $month->month_label }}</h2>
                            <span class="text-xs text-slate-400">&bull;</span>
                            <span class="text-xs text-slate-500">{{ $month->items->count() }} Pengajuan</span>
                            @if($month->has_pending)
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium bg-amber-50 text-amber-800 border border-amber-200">
                                    {{ $month->pending_count }} Menunggu Approval
                                </span>
                            @endif
                        </div>

                        <div class="text-xs text-slate-500">
                            Total Bulan: <strong class="text-sm font-bold text-slate-900 tabular-nums">Rp {{ number_format($month->total_amount, 0, ',', '.') }}</strong>
                        </div>
                    </div>

                    {{-- Tabel Pengajuan --}}
                    <div id="content-month-{{ $mKey }}" class="month-toggle-content overflow-x-auto" style="{{ $isExpanded ? 'display:block;' : 'display:none;' }}">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="bg-slate-50/60 border-b border-slate-200 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                    <th scope="col" class="py-2.5 px-4 w-44">No. Pengajuan</th>
                                    <th scope="col" class="py-2.5 px-4">Proyek &amp; Pemohon</th>
                                    <th scope="col" class="py-2.5 px-4">Keperluan</th>
                                    <th scope="col" class="py-2.5 px-4 text-right w-40">Nominal Kas</th>
                                    <th scope="col" class="py-2.5 px-4 text-center w-44">Status</th>
                                    <th scope="col" class="py-2.5 px-4 text-center w-24">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                @foreach($month->items as $reqItem)
                                <tr class="hover:bg-slate-50/70 transition-colors">
                                    <td class="py-3 px-4 align-middle">
                                        <div class="flex items-center gap-1.5">
                                            <a href="{{ route('payments.balance-requests.show', $reqItem) }}"
                                               class="font-mono font-semibold text-slate-900 hover:text-slate-700 hover:underline no-underline">
                                                {{ $reqItem->request_number ?? ('PKL-' . $reqItem->id) }}
                                            </a>
                                            @if($reqItem->urgency === 'urgent')
                                                <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                                    Urgent
                                                </span>
                                            @endif
                                        </div>
                                        <div class="text-[11px] text-slate-400 mt-0.5">
                                            {{ $reqItem->created_at->format('d/m/Y H:i') }} WIB
                                        </div>
                                    </td>

                                    <td class="py-3 px-4 align-middle">
                                        <div class="font-semibold text-slate-900">
                                            {{ $reqItem->project?->name ?? '-' }}
                                        </div>
                                        <div class="text-[11px] text-slate-500 mt-0.5">
                                            Pemohon: {{ $reqItem->signer_requester ?: ($reqItem->requester?->name ?? 'Admin Pengadaan Proyek') }}
                                        </div>
                                    </td>

                                    <td class="py-3 px-4 align-middle">
                                        <div class="text-slate-700">{{ $reqItem->purpose }}</div>
                                        @if($reqItem->items && $reqItem->items->count() > 0)
                                            <div class="text-[11px] text-slate-400 mt-0.5">
                                                {{ $reqItem->items->count() }} rincian barang
                                            </div>
                                        @endif
                                    </td>

                                    <td class="py-3 px-4 align-middle text-right font-semibold text-slate-900 tabular-nums whitespace-nowrap">
                                        Rp {{ number_format($reqItem->amount, 0, ',', '.') }}
                                    </td>

                                    <td class="py-3 px-4 align-middle text-center">
                                        @php
                                            $badgeStyles = [
                                                'pending'  => 'bg-amber-50 text-amber-800 border-amber-200',
                                                'approved' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                                'rejected' => 'bg-rose-50 text-rose-700 border-rose-200',
                                            ];
                                            $style = $badgeStyles[$reqItem->status] ?? 'bg-slate-100 text-slate-700 border-slate-200';
                                        @endphp
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-[11px] font-medium border {{ $style }}">
                                            {{ $reqItem->status_label }}
                                        </span>
                                        @if($reqItem->status === 'approved' && $reqItem->approver)
                                            <div class="text-[10.5px] text-slate-400 mt-0.5">
                                                {{ $reqItem->approver->name }}
                                            </div>
                                        @elseif($reqItem->status === 'rejected' && $reqItem->rejection_reason)
                                            <div class="text-[10.5px] text-rose-600 mt-0.5 truncate max-w-[160px] mx-auto" title="{{ $reqItem->rejection_reason }}">
                                                {{ $reqItem->rejection_reason }}
                                            </div>
                                        @endif
                                    </td>

                                    <td class="py-3 px-4 align-middle text-center">
                                        <a href="{{ route('payments.balance-requests.show', $reqItem) }}"
                                           class="h-8 px-3 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-medium inline-flex items-center gap-1.5 no-underline transition"
                                           title="Lihat Detail Pengajuan">
                                            <x-lucide-eye class="w-3.5 h-3.5 text-slate-500" />
                                            <span>Detail</span>
                                        </a>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @empty
                <div class="bg-white rounded-xl border border-slate-200 py-14 px-4 text-center">
                    <x-lucide-inbox class="w-10 h-10 text-slate-300 mx-auto mb-3" />
                    <h3 class="text-sm font-semibold text-slate-800 m-0">Belum Ada Permintaan Saldo Kas</h3>
                    <p class="text-xs text-slate-500 mt-1 mb-0">Permohonan dana kas belanja nota harian dari Admin Pengadaan Proyek akan tercantum di sini.</p>
                </div>
            @endforelse
        </div>
    </div>

    @push('scripts')
    <script>
        function toggleMonth(monthKey) {
            const content = document.getElementById('content-month-' + monthKey);
            const icon = document.getElementById('icon-month-' + monthKey);
            if (!content) return;
            const isHidden = (content.style.display === 'none');
            content.style.display = isHidden ? 'block' : 'none';
            if (icon) {
                icon.style.transform = isHidden ? 'rotate(0deg)' : 'rotate(-90deg)';
            }
        }
    </script>
    @endpush
</x-app-layout>
