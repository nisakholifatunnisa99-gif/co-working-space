@php
    $periodLabel = $periodLabel ?? ('Periode ' . \Carbon\Carbon::now()->locale('id')->translatedFormat('F Y'));
    $summary = $summary ?? [
        'total_income'          => 0,
        'approved_refund_total' => 0,
        'all_refund_total'      => 0,
        'net_income'            => 0,
        'transaction_count'     => 0,
        'refund_count'          => 0,
        'pending_refund_count'  => 0,
    ];
    $transactions = $transactions ?? [];
    $refunds = $refunds ?? [];
    $initialFilters = $initialFilters ?? [
        'search'     => '',
        'date_start' => null,
        'date_end'   => null,
    ];
    $permService = app(\App\Services\RolePermissionService::class);
    $userRole = (string) (auth()->user()?->peran ?? \App\Models\Pengguna::PERAN_FINANCE);
    $primaryRoles = [\App\Models\Pengguna::PERAN_FINANCE, \App\Models\Pengguna::PERAN_OWNER];
    $canExportExcel = $permService->hasRoutePermission($userRole, ['ekspor_laporan_keuangan_excel'], ['R'], $primaryRoles, ['R', 'C', 'U', 'D', 'A']);
    $canExportPdf = $permService->hasRoutePermission($userRole, ['ekspor_laporan_keuangan_pdf'], ['R'], $primaryRoles, ['R', 'C', 'U', 'D', 'A']);

    $financialConfig = [
        'transactions'   => $transactions,
        'refunds'        => $refunds,
        'initialFilters' => $initialFilters,
        'exportPdfUrl'   => $exportPdfUrl ?? '',
        'exportExcelUrl' => $exportExcelUrl ?? '',
    ];
@endphp

<script type="application/json" id="unified-financial-config">@json($financialConfig)</script>

<div x-data="unifiedFinancialReport()" class="space-y-6">

    {{-- Header & Toolbar Rentang Tanggal + Ekspor --}}
    <div class="space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">Laporan Keuangan</h1>
                <p class="mt-0.5 font-body text-xs sm:text-sm text-slate-500">Ringkasan pendapatan, rincian transaksi pembayaran, dan rincian refund</p>
            </div>
            <span class="self-start sm:self-auto px-4 py-1.5 rounded-full bg-[#D7F59E] text-[#1B3800] font-sans text-xs font-bold shrink-0">
                {{ $periodLabel }}
            </span>
        </div>

        <div class="flex flex-col lg:flex-row lg:flex-wrap lg:items-center gap-2.5">
            <div class="relative w-full lg:flex-1 lg:min-w-[220px] lg:max-w-md">
                <span class="absolute inset-y-0 left-3.5 flex items-center text-slate-400 pointer-events-none">
                    <iconify-icon icon="lucide:search" width="15" height="15" class="block"></iconify-icon>
                </span>
                <input
                    x-model="search"
                    @input="page = 1; refundPage = 1"
                    type="search"
                    placeholder="Cari kode, ruangan, pembeli, metode..."
                    class="w-full pl-9 pr-4 py-2 rounded-full bg-[#F4F6EE] text-xs text-[#333333] placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                >
            </div>

            <div class="grid grid-cols-[1fr_auto_1fr] sm:flex items-center gap-2 w-full sm:w-auto">
                <input
                    x-model="dateStart"
                    :max="dateEnd || ''"
                    @change="page = 1; refundPage = 1; errorMsg = ''"
                    type="date"
                    aria-label="Tanggal Mulai"
                    class="w-full sm:w-auto min-w-0 px-3 sm:px-3.5 py-2 rounded-full bg-[#F4F6EE] text-xs text-[#333333] focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                >
                <span class="font-body text-xs text-slate-400">s/d</span>
                <input
                    x-model="dateEnd"
                    :min="dateStart || ''"
                    @change="page = 1; refundPage = 1; errorMsg = ''"
                    type="date"
                    aria-label="Tanggal Akhir"
                    class="w-full sm:w-auto min-w-0 px-3 sm:px-3.5 py-2 rounded-full bg-[#F4F6EE] text-xs text-[#333333] focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                >
            </div>

            <button
                @click="resetFilters()"
                type="button"
                class="w-full sm:w-auto px-4 py-2 rounded-full border border-slate-200 bg-white hover:bg-[#F4F6EE] font-sans text-xs font-bold text-[#1B3800] transition-colors cursor-pointer"
            >
                Reset
            </button>

            @if ($canExportExcel || $canExportPdf)
                <div class="grid grid-cols-2 sm:flex items-center gap-2.5 w-full sm:w-auto lg:ml-auto">
                    @if ($canExportExcel)
                        <button
                            @click="triggerExport('excel')"
                            type="button"
                            class="w-full sm:w-auto justify-center px-4 py-2.5 sm:py-2 rounded-full bg-[#1B3800] hover:bg-[#274f02] text-white font-sans text-xs font-bold inline-flex items-center gap-1.5 transition-colors cursor-pointer"
                        >
                            <iconify-icon icon="lucide:file-spreadsheet" width="14" height="14" class="block"></iconify-icon>
                            <span>Ekspor Excel</span>
                        </button>
                    @endif

                    @if ($canExportPdf)
                        <button
                            @click="triggerExport('pdf')"
                            type="button"
                            class="w-full sm:w-auto justify-center px-4 py-2.5 sm:py-2 rounded-full border border-slate-200 bg-white hover:bg-[#F4F6EE] text-[#1B3800] font-sans text-xs font-bold inline-flex items-center gap-1.5 transition-colors cursor-pointer"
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
        <div class="p-3.5 rounded-2xl bg-red-50 border border-red-200 text-xs font-semibold text-red-700">
            {{ $errors->first() }}
        </div>
    @endif

    <div x-cloak x-show="errorMsg !== '' || dateRangeError !== ''" class="p-3.5 rounded-2xl bg-red-50 border border-red-200 text-xs font-semibold text-red-700" x-text="errorMsg || dateRangeError"></div>

    {{-- 4 Kartu Ringkasan Keuangan (Grid 2x2) --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <span class="font-body text-xs text-slate-500">Pemasukan Kotor</span>
            <p class="mt-2 font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800]" x-text="formatRupiah(summary.total_income)">
                Rp{{ number_format((int) $summary['total_income'], 0, ',', '.') }}
            </p>
            <p class="mt-1 font-body text-[11px] text-slate-400" x-text="`${summary.transaction_count} transaksi lunas`">
                {{ (int) $summary['transaction_count'] }} transaksi lunas
            </p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <span class="font-body text-xs text-slate-500">Refund Disetujui / Cair</span>
            <p class="mt-2 font-sans text-2xl sm:text-3xl font-extrabold text-red-600" x-text="formatRupiah(summary.approved_refund_total)">
                Rp{{ number_format((int) $summary['approved_refund_total'], 0, ',', '.') }}
            </p>
            <p class="mt-1 font-body text-[11px] text-slate-400" x-text="`${summary.pending_refund_count} menunggu keputusan`">
                {{ (int) $summary['pending_refund_count'] }} menunggu keputusan
            </p>
        </div>

        <div class="rounded-2xl bg-[#1B3800] p-5 text-white">
            <span class="font-body text-xs text-slate-200">Pendapatan Bersih (Net)</span>
            <p class="mt-2 font-sans text-2xl sm:text-3xl font-extrabold text-[#94DD22]" x-text="formatRupiah(summary.net_income)">
                Rp{{ number_format((int) $summary['net_income'], 0, ',', '.') }}
            </p>
            <p class="mt-1 font-body text-[11px] text-slate-200/90">Pemasukan dikurangi refund cair</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <span class="font-body text-xs text-slate-500">Total Pengajuan Refund</span>
            <p class="mt-2 font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800]" x-text="formatRupiah(summary.all_refund_total)">
                Rp{{ number_format((int) $summary['all_refund_total'], 0, ',', '.') }}
            </p>
            <p class="mt-1 font-body text-[11px] text-slate-400" x-text="`${summary.refund_count} total pengajuan`">
                {{ (int) $summary['refund_count'] }} total pengajuan
            </p>
        </div>
    </div>

    {{-- Section 1: Rincian Transaksi --}}
    <section class="space-y-3">
        <div class="flex items-center justify-between gap-3">
            <h2 class="font-sans text-base sm:text-lg font-extrabold text-[#1B3800]">Rincian Transaksi</h2>
            @include('partials.view-mode-toggle', ['model' => 'txViewMode', 'label' => 'Tampilan rincian transaksi'])
        </div>

        <div x-show="txViewMode === 'table'" class="rounded-2xl border border-slate-200 bg-white overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[740px]">
                <thead>
                    <tr class="bg-[#F4F6EE] text-[#1B3800] font-sans text-xs font-bold">
                        <th class="py-3.5 px-6">Kode Transaksi</th>
                        <th class="py-3.5 px-4">Nama Ruangan</th>
                        <th class="py-3.5 px-4">Pembeli</th>
                        <th class="py-3.5 px-4">Metode Bayar</th>
                        <th class="py-3.5 px-4">Waktu Bayar</th>
                        <th class="py-3.5 px-6 text-right">Nominal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 font-body text-xs">
                    <template x-for="t in paginatedTransactions" :key="t.code">
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-4 px-6 font-mono font-semibold text-slate-600 whitespace-nowrap" x-text="t.code"></td>
                            <td class="py-4 px-4 font-sans font-bold text-[#1B3800]" x-text="t.room"></td>
                            <td class="py-4 px-4 text-slate-600" x-text="t.buyer"></td>
                            <td class="py-4 px-4 font-sans font-semibold text-slate-600 whitespace-nowrap" x-text="t.method"></td>
                            <td class="py-4 px-4 font-mono text-[11px] text-slate-500 whitespace-nowrap" x-text="t.paid_at"></td>
                            <td class="py-4 px-6 text-right font-mono font-bold text-[#1B3800] whitespace-nowrap" x-text="formatRupiah(t.amount)"></td>
                        </tr>
                    </template>

                    <tr x-cloak x-show="paginatedTransactions.length === 0">
                        <td colspan="6" class="py-8 px-6 text-center text-slate-400">
                            <span x-text="transactions.length === 0 ? 'Belum ada transaksi pembayaran di database.' : 'Tidak ada transaksi pada rentang tanggal/pencarian ini.'"></span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        {{-- Mode Kartu Grid Rincian Transaksi --}}
        <div x-cloak x-show="txViewMode === 'grid'" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5">
            <template x-for="t in paginatedTransactions" :key="`card-tx-${t.code}`">
                <article class="rounded-2xl border border-slate-200 bg-white p-4 space-y-2.5 hover:border-[#C3E69A] transition-colors shadow-2xs">
                    <div class="flex items-start justify-between gap-2">
                        <span class="font-mono text-xs font-bold text-[#1B3800]" x-text="t.code"></span>
                        <span class="font-mono text-[11px] text-slate-400" x-text="t.paid_at"></span>
                    </div>
                    <div>
                        <p class="font-sans text-sm font-extrabold text-[#1B3800]" x-text="t.room"></p>
                        <p class="text-xs text-slate-600 mt-0.5" x-text="t.buyer"></p>
                    </div>
                    <div class="pt-2.5 border-t border-slate-100 flex items-center justify-between gap-2">
                        <span class="px-2.5 py-0.5 rounded-full bg-[#F4F6EE] text-[#1B3800] font-sans text-[11px] font-bold" x-text="t.method"></span>
                        <span class="font-mono text-sm font-extrabold text-[#1B3800]" x-text="formatRupiah(t.amount)"></span>
                    </div>
                </article>
            </template>
            <div x-cloak x-show="paginatedTransactions.length === 0" class="sm:col-span-2 lg:col-span-3 rounded-2xl border border-dashed border-slate-200 bg-white py-8 px-6 text-center text-xs text-slate-400">
                <span x-text="transactions.length === 0 ? 'Belum ada transaksi pembayaran di database.' : 'Tidak ada transaksi pada rentang tanggal/pencarian ini.'"></span>
            </div>
        </div>

        {{-- Pagination Transaksi --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs text-slate-500">
            <span x-text="`Menampilkan halaman ${page} dari ${totalPages} (${filteredTransactions.length} transaksi)`"></span>
            <div class="flex flex-wrap items-center gap-1.5">
                <button @click="if (page > 1) page--" :disabled="page === 1" type="button" class="h-8 px-3.5 rounded-full border border-slate-200 text-[#1B3800] font-semibold disabled:opacity-40 cursor-pointer">Sebelumnya</button>
                <template x-for="p in totalPages" :key="p">
                    <button @click="page = p" :class="page === p ? 'bg-[#1B3800] text-white border-[#1B3800]' : 'bg-white text-[#1B3800] border-slate-200'" type="button" class="w-8 h-8 aspect-square shrink-0 rounded-full border font-bold inline-flex items-center justify-center cursor-pointer" x-text="p"></button>
                </template>
                <button @click="if (page < totalPages) page++" :disabled="page === totalPages" type="button" class="h-8 px-3.5 rounded-full border border-slate-200 text-[#1B3800] font-semibold disabled:opacity-40 cursor-pointer">Berikutnya</button>
            </div>
        </div>
    </section>

    {{-- Section 2: Rincian Refund --}}
    <section class="space-y-3">
        <div class="flex items-center justify-between gap-3">
            <h2 class="font-sans text-base sm:text-lg font-extrabold text-[#1B3800]">Rincian Refund</h2>
            @include('partials.view-mode-toggle', ['model' => 'refundViewMode', 'label' => 'Tampilan rincian refund'])
        </div>

        <div x-show="refundViewMode === 'table'" class="rounded-2xl border border-slate-200 bg-white overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[740px]">
                <thead>
                    <tr class="bg-[#F4F6EE] text-[#1B3800] font-sans text-xs font-bold">
                        <th class="py-3.5 px-6">Kode Transaksi</th>
                        <th class="py-3.5 px-4">Nama Ruangan</th>
                        <th class="py-3.5 px-4">Nama Customer</th>
                        <th class="py-3.5 px-4">Tanggal</th>
                        <th class="py-3.5 px-4 text-right">Nominal</th>
                        <th class="py-3.5 px-6">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 font-body text-xs">
                    <template x-for="r in paginatedRefunds" :key="r.id || r.refund_code || r.code">
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-4 px-6 font-mono font-semibold text-slate-600 whitespace-nowrap">
                                <span x-text="r.refund_code || r.code"></span>
                                <span x-show="r.refund_code && r.code && r.refund_code !== r.code" class="block text-[10px] font-normal text-slate-400" x-text="r.code"></span>
                            </td>
                            <td class="py-4 px-4 font-sans font-bold text-[#1B3800]" x-text="r.room"></td>
                            <td class="py-4 px-4 text-slate-600" x-text="r.customer"></td>
                            <td class="py-4 px-4 font-mono text-[11px] text-slate-500 whitespace-nowrap" x-text="r.date_label"></td>
                            <td class="py-4 px-4 text-right font-mono font-bold text-red-600 whitespace-nowrap" x-text="formatRupiah(r.amount)"></td>
                            <td class="py-4 px-6 whitespace-nowrap">
                                <span
                                    :class="{
                                        'bg-[#D7F59E] text-[#1B3800]': r.status_key === 'disetujui' || r.status_key === 'berhasil',
                                        'bg-red-100 text-red-700': r.status_key === 'ditolak' || r.status_key === 'gagal',
                                        'bg-orange-100 text-orange-700': r.status_key !== 'disetujui' && r.status_key !== 'berhasil' && r.status_key !== 'ditolak' && r.status_key !== 'gagal'
                                    }"
                                    class="px-3 py-1 rounded-full text-[11px] font-bold"
                                    x-text="r.status"
                                ></span>
                            </td>
                        </tr>
                    </template>

                    <tr x-cloak x-show="paginatedRefunds.length === 0">
                        <td colspan="6" class="py-8 px-6 text-center text-slate-400">
                            <span x-text="refunds.length === 0 ? 'Belum ada data refund di database.' : 'Tidak ada data refund pada rentang tanggal/pencarian ini.'"></span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        {{-- Mode Kartu Grid Rincian Refund --}}
        <div x-cloak x-show="refundViewMode === 'grid'" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5">
            <template x-for="r in paginatedRefunds" :key="`card-rf-${r.id || r.refund_code || r.code}`">
                <article class="rounded-2xl border border-slate-200 bg-white p-4 space-y-2.5 hover:border-[#C3E69A] transition-colors shadow-2xs">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <span class="font-mono text-xs font-bold text-[#1B3800]" x-text="r.refund_code || r.code"></span>
                            <span x-show="r.refund_code && r.code && r.refund_code !== r.code" class="block font-mono text-[10px] text-slate-400" x-text="r.code"></span>
                        </div>
                        <span
                            :class="{
                                'bg-[#D7F59E] text-[#1B3800]': r.status_key === 'disetujui' || r.status_key === 'berhasil',
                                'bg-red-100 text-red-700': r.status_key === 'ditolak' || r.status_key === 'gagal',
                                'bg-orange-100 text-orange-700': r.status_key !== 'disetujui' && r.status_key !== 'berhasil' && r.status_key !== 'ditolak' && r.status_key !== 'gagal'
                            }"
                            class="px-3 py-0.5 rounded-full text-[11px] font-bold shrink-0"
                            x-text="r.status"
                        ></span>
                    </div>
                    <div>
                        <p class="font-sans text-sm font-extrabold text-[#1B3800]" x-text="r.room"></p>
                        <p class="text-xs text-slate-600 mt-0.5" x-text="r.customer"></p>
                    </div>
                    <div class="pt-2.5 border-t border-slate-100 flex items-center justify-between gap-2">
                        <span class="font-mono text-[11px] text-slate-500" x-text="r.date_label"></span>
                        <span class="font-mono text-sm font-extrabold text-red-600" x-text="formatRupiah(r.amount)"></span>
                    </div>
                </article>
            </template>
            <div x-cloak x-show="paginatedRefunds.length === 0" class="sm:col-span-2 lg:col-span-3 rounded-2xl border border-dashed border-slate-200 bg-white py-8 px-6 text-center text-xs text-slate-400">
                <span x-text="refunds.length === 0 ? 'Belum ada data refund di database.' : 'Tidak ada data refund pada rentang tanggal/pencarian ini.'"></span>
            </div>
        </div>

        {{-- Pagination Refund --}}
        <div x-show="filteredRefunds.length > perPage" class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs text-slate-500">
            <span x-text="`Menampilkan halaman ${refundPage} dari ${refundTotalPages} (${filteredRefunds.length} pengajuan)`"></span>
            <div class="flex flex-wrap items-center gap-1.5">
                <button @click="if (refundPage > 1) refundPage--" :disabled="refundPage === 1" type="button" class="h-8 px-3.5 rounded-full border border-slate-200 text-[#1B3800] font-semibold disabled:opacity-40 cursor-pointer">Sebelumnya</button>
                <template x-for="p in refundTotalPages" :key="p">
                    <button @click="refundPage = p" :class="refundPage === p ? 'bg-[#1B3800] text-white border-[#1B3800]' : 'bg-white text-[#1B3800] border-slate-200'" type="button" class="w-8 h-8 aspect-square shrink-0 rounded-full border font-bold inline-flex items-center justify-center cursor-pointer" x-text="p"></button>
                </template>
                <button @click="if (refundPage < refundTotalPages) refundPage++" :disabled="refundPage === refundTotalPages" type="button" class="h-8 px-3.5 rounded-full border border-slate-200 text-[#1B3800] font-semibold disabled:opacity-40 cursor-pointer">Berikutnya</button>
            </div>
        </div>
    </section>
</div>

<script>
    function unifiedFinancialReport() {
        return {
            txViewMode: 'table',
            refundViewMode: 'table',
            search: '',
            dateStart: '',
            dateEnd: '',
            errorMsg: '',
            page: 1,
            refundPage: 1,
            perPage: 10,
            transactions: [],
            refunds: [],
            exportPdfUrl: '',
            exportExcelUrl: '',
            init() {
                const el = document.getElementById('unified-financial-config');
                if (el) {
                    const cfg = JSON.parse(el.textContent || '{}');
                    this.transactions = Array.isArray(cfg.transactions) ? cfg.transactions : [];
                    this.refunds = Array.isArray(cfg.refunds) ? cfg.refunds : [];
                    this.exportPdfUrl = cfg.exportPdfUrl || '';
                    this.exportExcelUrl = cfg.exportExcelUrl || '';
                    if (cfg.initialFilters) {
                        this.search = cfg.initialFilters.search || '';
                        this.dateStart = cfg.initialFilters.date_start || '';
                        this.dateEnd = cfg.initialFilters.date_end || '';
                    }
                }
            },
            formatRupiah(n) {
                const num = Number(n) || 0;
                const prefix = num < 0 ? '-Rp' : 'Rp';
                return prefix + new Intl.NumberFormat('id-ID').format(Math.abs(num));
            },
            resetFilters() {
                this.search = '';
                this.dateStart = '';
                this.dateEnd = '';
                this.errorMsg = '';
                this.page = 1;
                this.refundPage = 1;
            },
            get dateRangeError() {
                if (this.dateStart && this.dateEnd && this.dateEnd < this.dateStart) {
                    return 'Tanggal akhir tidak boleh lebih awal dari tanggal mulai.';
                }
                return '';
            },
            get filteredTransactions() {
                if (this.dateRangeError !== '') return [];
                const q = this.search.trim().toLowerCase();
                return this.transactions.filter((t) =>
                    (!q || `${t.code} ${t.room} ${t.buyer} ${t.method}`.toLowerCase().includes(q)) &&
                    (!this.dateStart || (t.date && t.date >= this.dateStart)) &&
                    (!this.dateEnd || (t.date && t.date <= this.dateEnd))
                );
            },
            get filteredRefunds() {
                if (this.dateRangeError !== '') return [];
                const q = this.search.trim().toLowerCase();
                return this.refunds.filter((r) =>
                    (!q || `${r.refund_code} ${r.code} ${r.room} ${r.customer} ${r.status}`.toLowerCase().includes(q)) &&
                    (!this.dateStart || (r.date && r.date >= this.dateStart)) &&
                    (!this.dateEnd || (r.date && r.date <= this.dateEnd))
                );
            },
            get summary() {
                const totalIncome = this.filteredTransactions.reduce((sum, t) => sum + (Number(t.amount) || 0), 0);
                const allRefundTotal = this.filteredRefunds.reduce((sum, r) => sum + (Number(r.amount) || 0), 0);
                const approvedRefundTotal = this.filteredRefunds.reduce((sum, r) => sum + (r.is_approved ? (Number(r.amount) || 0) : 0), 0);
                const pendingRefundCount = this.filteredRefunds.filter((r) => r.status_key === 'diajukan').length;

                return {
                    total_income: totalIncome,
                    approved_refund_total: approvedRefundTotal,
                    all_refund_total: allRefundTotal,
                    net_income: totalIncome - approvedRefundTotal,
                    transaction_count: this.filteredTransactions.length,
                    refund_count: this.filteredRefunds.length,
                    pending_refund_count: pendingRefundCount,
                };
            },
            get totalPages() {
                return Math.max(1, Math.ceil(this.filteredTransactions.length / this.perPage));
            },
            get paginatedTransactions() {
                const start = (this.page - 1) * this.perPage;
                return this.filteredTransactions.slice(start, start + this.perPage);
            },
            get refundTotalPages() {
                return Math.max(1, Math.ceil(this.filteredRefunds.length / this.perPage));
            },
            get paginatedRefunds() {
                const start = (this.refundPage - 1) * this.perPage;
                return this.filteredRefunds.slice(start, start + this.perPage);
            },
            buildExportUrl(baseUrl) {
                const params = new URLSearchParams();
                if (this.search.trim()) params.set('search', this.search.trim());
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
                window.location.href = this.buildExportUrl(baseUrl);
            }
        };
    }
</script>
