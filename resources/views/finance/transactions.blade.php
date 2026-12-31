@extends(app(\App\Services\RolePermissionService::class)->layoutForUser(auth()->user(), 'layouts.finance'))

@php
    $periodLabel = $periodLabel ?? ('Periode '.\Carbon\Carbon::now()->locale('id')->translatedFormat('F Y'));
    $summary = $summary ?? [
        'total_count' => 0,
        'paid_count' => 0,
        'paid_amount' => 0,
        'pending_count' => 0,
        'pending_amount' => 0,
        'cancelled_count' => 0,
        'total_amount' => 0,
    ];
    $transactions = $transactions ?? [];
    $statusOptions = \App\Support\TransactionStatus::filterOptions();
    $permService = app(\App\Services\RolePermissionService::class);
    $userRole = (string) (auth()->user()?->peran ?? \App\Models\Pengguna::PERAN_FINANCE);
    $canExportExcel = $permService->hasRoutePermission($userRole, ['ekspor_riwayat_transaksi_excel'], ['R'], [\App\Models\Pengguna::PERAN_FINANCE], ['R', 'C', 'U', 'D', 'A']);
    $canExportPdf = $permService->hasRoutePermission($userRole, ['ekspor_riwayat_transaksi_pdf'], ['R'], [\App\Models\Pengguna::PERAN_FINANCE], ['R', 'C', 'U', 'D', 'A']);
    $transactionsConfig = [
        'transactions' => $transactions,
        'exportPdfUrl' => $exportPdfUrl ?? route('finance.transactions.export.pdf'),
        'exportExcelUrl' => $exportExcelUrl ?? route('finance.transactions.export.excel'),
    ];
@endphp

@section('title', (auth()->user()?->peran === 'finance' ? 'Riwayat Transaksi Finance' : 'Riwayat Transaksi') . ' — Pangrango Space')

@section('content')
    <script type="application/json" id="finance-transactions-config">@json($transactionsConfig)</script>

    <div
        x-data="{
            dateStart: '',
            dateEnd: '',
            statusFilter: 'semua',
            viewMode: 'table',
            search: '',
            errorMsg: '',
            page: 1,
            perPage: 10,
            transactions: [],
            exportPdfUrl: '',
            exportExcelUrl: '',
            init() {
                const el = document.getElementById('finance-transactions-config');
                if (el) {
                    const cfg = JSON.parse(el.textContent || '{}');
                    this.transactions = Array.isArray(cfg.transactions) ? cfg.transactions : [];
                    this.exportPdfUrl = cfg.exportPdfUrl || '';
                    this.exportExcelUrl = cfg.exportExcelUrl || '';
                }
            },
            formatRupiah(n) {
                return 'Rp ' + new Intl.NumberFormat('id-ID').format(Number(n) || 0);
            },
            statusBadge(statusKey) {
                if (statusKey === 'menunggu_pembayaran') return 'bg-amber-100 text-amber-800';
                if (statusKey === 'disiapkan') return 'bg-orange-100 text-orange-700';
                if (statusKey === 'booked') return 'bg-[#94DD22]/40 text-[#1B3800]';
                if (statusKey === 'check_in') return 'bg-emerald-100 text-emerald-800';
                if (['check_out', 'telah_disajikan'].includes(statusKey)) return 'bg-[#D7F59E] text-[#1B3800]';
                if (['no_show', 'dibatalkan'].includes(statusKey)) return 'bg-red-100 text-red-700';
                return 'bg-slate-200/80 text-slate-600';
            },
            matchesStatus(t) {
                if (this.statusFilter === 'semua' || this.statusFilter === 'all') return true;
                if (this.statusFilter === 'selesai') return Boolean(t.is_completed);
                return t.status_key === this.statusFilter;
            },
            resetFilters() {
                this.dateStart = '';
                this.dateEnd = '';
                this.statusFilter = 'semua';
                this.search = '';
                this.errorMsg = '';
                this.page = 1;
            },
            get dateRangeError() {
                if (this.dateStart && this.dateEnd && this.dateEnd < this.dateStart) {
                    return 'Tanggal akhir tidak boleh lebih awal dari tanggal mulai.';
                }
                return '';
            },
            get filtered() {
                if (this.dateRangeError !== '') return [];
                const q = this.search.trim().toLowerCase();
                return this.transactions.filter((t) =>
                    this.matchesStatus(t) &&
                    (!q || `${t.code} ${t.customer} ${t.room} ${t.method} ${t.status}`.toLowerCase().includes(q)) &&
                    (!this.dateStart || (t.date && t.date >= this.dateStart)) &&
                    (!this.dateEnd || (t.date && t.date <= this.dateEnd))
                );
            },
            get summary() {
                return this.filtered.reduce((acc, t) => {
                    const amt = Number(t.total) || 0;
                    acc.total_count += 1;
                    acc.total_amount += amt;
                    if (t.is_paid || ['terkonfirmasi', 'checkin', 'selesai'].includes(t.status_raw || t.status_key)) {
                        acc.paid_count += 1;
                        acc.paid_amount += amt;
                    } else if (t.status_key === 'menunggu_pembayaran') {
                        acc.pending_count += 1;
                        acc.pending_amount += amt;
                    } else {
                        acc.cancelled_count += 1;
                    }
                    return acc;
                }, {
                    total_count: 0,
                    total_amount: 0,
                    paid_count: 0,
                    paid_amount: 0,
                    pending_count: 0,
                    pending_amount: 0,
                    cancelled_count: 0,
                });
            },
            get totalPages() {
                return Math.max(1, Math.ceil(this.filtered.length / this.perPage));
            },
            get paginated() {
                const s = (this.page - 1) * this.perPage;
                return this.filtered.slice(s, s + this.perPage);
            },
            buildExportUrl(baseUrl) {
                const params = new URLSearchParams();
                if (this.search.trim()) params.set('search', this.search.trim());
                if (this.statusFilter && this.statusFilter !== 'semua') params.set('status', this.statusFilter);
                if (this.dateStart) params.set('date_start', this.dateStart);
                if (this.dateEnd) params.set('date_end', this.dateEnd);
                const qs = params.toString();
                return qs ? `${baseUrl}?${qs}` : baseUrl;
            },
            triggerExport(type) {
                this.errorMsg = '';
                if (this.dateStart && this.dateEnd && this.dateEnd < this.dateStart) {
                    this.errorMsg = 'Tanggal akhir harus sama atau setelah tanggal mulai.';
                    return;
                }
                const baseUrl = type === 'pdf' ? this.exportPdfUrl : this.exportExcelUrl;
                if (!baseUrl) return;
                window.location.assign(this.buildExportUrl(baseUrl));
            }
        }"
        class="space-y-6"
    >
        {{-- Header & Tombol Ekspor --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200/80">
            <div>
                <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">{{ auth()->user()?->peran === 'finance' ? 'Riwayat Transaksi Finance' : 'Riwayat Transaksi' }}</h1>
                <p class="mt-0.5 font-body text-xs sm:text-sm text-slate-600">Daftar lengkap transaksi booking ruangan &amp; pesanan menu pelanggan dari database</p>
            </div>

            <div class="flex flex-col sm:flex-row sm:items-center gap-2.5 w-full sm:w-auto shrink-0">
                <span class="self-start sm:self-auto px-3.5 py-1.5 rounded-full bg-[#D7F59E] text-[#1B3800] font-sans text-xs font-bold">
                    {{ $periodLabel }}
                </span>

                @if ($canExportExcel || $canExportPdf)
                    <div class="grid grid-cols-2 sm:flex items-center gap-2 w-full sm:w-auto">
                        @if ($canExportExcel)
                            <button
                                @click="triggerExport('excel')"
                                type="button"
                                class="w-full sm:w-auto justify-center px-4 py-2.5 sm:py-2 rounded-full border border-slate-200 bg-[#F4F6EE] hover:bg-[#D7F59E]/60 text-[#1B3800] font-sans text-xs font-bold inline-flex items-center gap-1.5 transition-colors cursor-pointer"
                            >
                                <iconify-icon icon="lucide:file-spreadsheet" width="14" height="14" class="block"></iconify-icon>
                                <span>Ekspor Excel</span>
                            </button>
                        @endif
                        @if ($canExportPdf)
                            <button
                                @click="triggerExport('pdf')"
                                type="button"
                                class="w-full sm:w-auto justify-center px-4 py-2.5 sm:py-2 rounded-full bg-[#1B3800] hover:bg-[#274f02] text-white font-sans text-xs font-bold inline-flex items-center gap-1.5 transition-colors cursor-pointer"
                            >
                                <iconify-icon icon="lucide:file-text" width="14" height="14" class="block"></iconify-icon>
                                <span>Ekspor PDF</span>
                            </button>
                        @endif
                    </div>
                @endif
            </div>
        </div>

        @if ($errors->any())
            <div class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-xs font-semibold text-red-700">
                {{ $errors->first() }}
            </div>
        @endif

        <div x-cloak x-show="errorMsg !== '' || dateRangeError !== ''" class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-xs font-semibold text-red-700" x-text="errorMsg || dateRangeError"></div>

        {{-- 4 Kartu Ringkasan Riwayat Transaksi --}}
        <div class="grid grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
                <span class="font-body text-xs text-slate-500">Total Transaksi</span>
                <p class="mt-2 font-sans text-lg sm:text-xl font-extrabold text-[#1B3800]" x-text="`${summary.total_count} Transaksi`">
                    {{ (int) $summary['total_count'] }} Transaksi
                </p>
                <p class="mt-1 font-body text-[11px] text-slate-400" x-text="`Total nilai: ${formatRupiah(summary.total_amount)}`">
                    Total nilai: Rp {{ number_format((int) $summary['total_amount'], 0, ',', '.') }}
                </p>
            </div>

            <div class="rounded-2xl bg-[#1B3800] p-4 sm:p-5 text-white">
                <span class="font-body text-xs text-slate-200">Transaksi Terbayar</span>
                <p class="mt-2 font-sans text-lg sm:text-xl font-extrabold text-[#94DD22]" x-text="formatRupiah(summary.paid_amount)">
                    Rp {{ number_format((int) $summary['paid_amount'], 0, ',', '.') }}
                </p>
                <p class="mt-1 font-body text-[11px] text-slate-200/90" x-text="`${summary.paid_count} transaksi lunas / aktif`">
                    {{ (int) $summary['paid_count'] }} transaksi lunas / aktif
                </p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
                <span class="font-body text-xs text-slate-500">Menunggu Pembayaran</span>
                <p class="mt-2 font-sans text-lg sm:text-xl font-extrabold text-amber-700" x-text="formatRupiah(summary.pending_amount)">
                    Rp {{ number_format((int) $summary['pending_amount'], 0, ',', '.') }}
                </p>
                <p class="mt-1 font-body text-[11px] text-slate-400" x-text="`${summary.pending_count} transaksi belum dibayar`">
                    {{ (int) $summary['pending_count'] }} transaksi belum dibayar
                </p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
                <span class="font-body text-xs text-slate-500">Batal / Expired / No Show</span>
                <p class="mt-2 font-sans text-lg sm:text-xl font-extrabold text-red-600" x-text="`${summary.cancelled_count} Transaksi`">
                    {{ (int) $summary['cancelled_count'] }} Transaksi
                </p>
                <p class="mt-1 font-body text-[11px] text-slate-400">Tidak dihitung sebagai pemasukan</p>
            </div>
        </div>

        {{-- Filter Card --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-4 grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
            <div class="sm:col-span-2">
                <label class="block text-[11px] font-bold text-[#1B3800] mb-1">Tanggal Mulai</label>
                <input
                    x-model="dateStart"
                    :max="dateEnd || ''"
                    @change="page = 1; errorMsg = ''"
                    type="date"
                    class="w-full px-3 py-2 rounded-full bg-[#F4F6EE] text-xs text-[#333333] focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                >
            </div>
            <div class="sm:col-span-2">
                <label class="block text-[11px] font-bold text-[#1B3800] mb-1">Tanggal Akhir</label>
                <input
                    x-model="dateEnd"
                    :min="dateStart || ''"
                    @change="page = 1; errorMsg = ''"
                    type="date"
                    class="w-full px-3 py-2 rounded-full bg-[#F4F6EE] text-xs text-[#333333] focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                >
            </div>
            <div class="sm:col-span-3">
                <label class="block text-[11px] font-bold text-[#1B3800] mb-1">Status Transaksi</label>
                <select
                    x-model="statusFilter"
                    @change="page = 1"
                    class="w-full px-3.5 py-2 rounded-full bg-[#F4F6EE] text-xs text-[#333333] focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                >
                    @foreach ($statusOptions as $opt)
                        <option value="{{ $opt['value'] }}">{{ $opt['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-3">
                <label class="block text-[11px] font-bold text-[#1B3800] mb-1">Cari Transaksi</label>
                <input
                    x-model="search"
                    @input="page = 1"
                    type="search"
                    placeholder="Cari kode, pelanggan, ruangan, atau metode..."
                    class="w-full px-4 py-2 rounded-full bg-[#F4F6EE] text-xs text-[#333333] placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                >
            </div>
            <div class="sm:col-span-2 flex items-center justify-end gap-2">
                <button
                    @click="resetFilters()"
                    type="button"
                    class="px-3.5 py-2 rounded-full border border-slate-200 hover:bg-[#F4F6EE] font-sans text-xs font-bold text-slate-600 transition-colors cursor-pointer"
                >
                    Reset
                </button>
                @include('partials.view-mode-toggle', ['model' => 'viewMode', 'label' => 'Tampilan riwayat transaksi'])
            </div>
        </div>

        {{-- Tabel Transaksi --}}
        <div x-show="viewMode === 'table'" class="rounded-2xl border border-slate-200 bg-white overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[960px]">
                <thead>
                    <tr class="bg-[#F4F6EE] text-[#1B3800] font-sans text-xs font-bold">
                        <th class="py-3.5 px-5 whitespace-nowrap">Nomor Pesanan</th>
                        <th class="py-3.5 px-4 whitespace-nowrap">Tanggal &amp; Waktu</th>
                        <th class="py-3.5 px-4 whitespace-nowrap">Nama Pelanggan</th>
                        <th class="py-3.5 px-4">Nama Ruangan / Pesanan</th>
                        <th class="py-3.5 px-4 whitespace-nowrap">Metode Bayar</th>
                        <th class="py-3.5 px-4 text-right whitespace-nowrap">Total Bayar</th>
                        <th class="py-3.5 px-4 text-center whitespace-nowrap">Status</th>
                        <th class="py-3.5 px-5 text-right whitespace-nowrap">Struk</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 font-body text-xs">
                    <template x-for="t in paginated" :key="t.code">
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-3.5 px-5 font-mono font-bold text-[#1B3800] whitespace-nowrap" x-text="t.code"></td>
                            <td class="py-3.5 px-4 font-mono text-[11px] text-slate-500 whitespace-nowrap" x-text="t.date_label"></td>
                            <td class="py-3.5 px-4 font-sans font-bold text-[#1B3800]" x-text="t.customer"></td>
                            <td class="py-3.5 px-4 text-slate-700 leading-relaxed" x-text="t.room"></td>
                            <td class="py-3.5 px-4 font-sans text-[11px] font-semibold text-slate-600 whitespace-nowrap" x-text="t.method"></td>
                            <td class="py-3.5 px-4 text-right font-mono font-bold text-[#1B3800] whitespace-nowrap" x-text="formatRupiah(t.total)"></td>
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                <span :class="t.badge_class || statusBadge(t.status_key)" class="inline-block px-3 py-1 rounded-full text-[11px] font-bold" x-text="t.status"></span>
                            </td>
                            <td class="py-3.5 px-5 text-right whitespace-nowrap">
                                <a
                                    :href="t.receipt_url"
                                    class="inline-flex items-center gap-1 px-3 py-1 rounded-full border border-slate-200 hover:bg-[#D7F59E] text-[#1B3800] font-sans text-[11px] font-bold whitespace-nowrap transition-colors"
                                >
                                    <iconify-icon icon="lucide:receipt" width="12" height="12" class="block"></iconify-icon>
                                    <span>Struk</span>
                                </a>
                            </td>
                        </tr>
                    </template>
                    <tr x-cloak x-show="filtered.length === 0">
                        <td colspan="8" class="py-10 px-5 text-center text-slate-500">
                            <span x-show="transactions.length === 0">Belum ada riwayat transaksi di database.</span>
                            <span x-show="transactions.length > 0">Tidak ada transaksi yang cocok dengan filter pencarian.</span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        {{-- Mode Kartu Grid Transaksi --}}
        <div x-cloak x-show="viewMode === 'grid'" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
            <template x-for="t in paginated" :key="`card-${t.code}`">
                <article class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 flex flex-col justify-between gap-3.5 hover:border-[#C3E69A] transition-colors shadow-2xs">
                    <div class="space-y-2">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <p class="font-mono text-xs font-extrabold text-[#1B3800]" x-text="t.code"></p>
                                <p class="font-mono text-[11px] text-slate-500 mt-0.5" x-text="t.date_label"></p>
                            </div>
                            <span :class="t.badge_class || statusBadge(t.status_key)" class="inline-block px-3 py-1 rounded-full text-[11px] font-bold shrink-0" x-text="t.status"></span>
                        </div>
                        <p class="font-sans text-sm font-extrabold text-[#1B3800]" x-text="t.customer"></p>
                        <p class="rounded-xl bg-[#F4F6EE]/80 px-3 py-2 text-xs text-slate-700 leading-relaxed" x-text="t.room"></p>
                    </div>
                    <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                        <div>
                            <span class="block text-[10px] font-semibold uppercase tracking-wide text-slate-400" x-text="t.method"></span>
                            <span class="font-mono text-sm font-extrabold text-[#1B3800]" x-text="formatRupiah(t.total)"></span>
                        </div>
                        <a
                            :href="t.receipt_url"
                            class="inline-flex items-center gap-1 px-3.5 py-1.5 rounded-full border border-slate-200 hover:bg-[#D7F59E] text-[#1B3800] font-sans text-xs font-bold whitespace-nowrap transition-all active:scale-95"
                        >
                            <iconify-icon icon="lucide:receipt" width="13" height="13" class="block"></iconify-icon>
                            <span>Struk</span>
                        </a>
                    </div>
                </article>
            </template>
            <div x-cloak x-show="filtered.length === 0" class="md:col-span-2 xl:col-span-3 rounded-2xl border border-dashed border-slate-200 bg-white py-10 px-5 text-center text-xs text-slate-500">
                <span x-show="transactions.length === 0">Belum ada riwayat transaksi di database.</span>
                <span x-show="transactions.length > 0">Tidak ada transaksi yang cocok dengan filter pencarian.</span>
            </div>
        </div>

        {{-- Pagination --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs text-slate-500">
            <span x-text="`Menampilkan halaman ${page} dari ${totalPages} (${filtered.length} transaksi)`"></span>
            <div class="flex flex-wrap items-center gap-1.5">
                <button @click="if (page > 1) page--" :disabled="page === 1" type="button" class="h-8 px-3.5 rounded-full border border-slate-200 text-[#1B3800] font-semibold disabled:opacity-40 cursor-pointer">Sebelumnya</button>
                <template x-for="p in totalPages" :key="p">
                    <button @click="page = p" :class="page === p ? 'bg-[#1B3800] text-white border-[#1B3800]' : 'bg-white text-[#1B3800] border-slate-200'" type="button" class="w-8 h-8 aspect-square shrink-0 rounded-full border font-bold inline-flex items-center justify-center cursor-pointer" x-text="p"></button>
                </template>
                <button @click="if (page < totalPages) page++" :disabled="page === totalPages" type="button" class="h-8 px-3.5 rounded-full border border-slate-200 text-[#1B3800] font-semibold disabled:opacity-40 cursor-pointer">Berikutnya</button>
            </div>
        </div>
    </div>
@endsection
