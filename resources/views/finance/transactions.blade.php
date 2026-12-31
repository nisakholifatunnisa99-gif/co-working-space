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
        'omzet_menu' => 0,
        'omzet_ruangan' => 0,
        'omzet_ruangan_menu' => 0,
        'qris_count' => 0,
        'tunai_count' => 0,
    ];
    $transactions = $transactions ?? [];
    $statusOptions = \App\Support\TransactionStatus::filterOptions();
    $permService = app(\App\Services\RolePermissionService::class);
    $userRole = (string) (auth()->user()?->peran ?? \App\Models\Pengguna::PERAN_FINANCE);
    $canExportExcel = $permService->hasRoutePermission($userRole, ['ekspor_riwayat_transaksi_excel'], ['R'], [\App\Models\Pengguna::PERAN_FINANCE], ['R', 'C', 'U', 'D', 'A']);
    $canExportPdf = $permService->hasRoutePermission($userRole, ['ekspor_riwayat_transaksi_pdf'], ['R'], [\App\Models\Pengguna::PERAN_FINANCE], ['R', 'C', 'U', 'D', 'A']);
    $transactionsConfig = [
        'transactions' => $transactions,
        'summary' => $summary,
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
            search: '',
            errorMsg: '',
            page: 1,
            perPage: 10,
            transactions: [],
            summary: {
                total_count: 0,
                omzet_menu: 0,
                omzet_ruangan: 0,
                omzet_ruangan_menu: 0,
                qris_count: 0,
                tunai_count: 0,
            },
            detailTransaction: null,
            exportPdfUrl: '',
            exportExcelUrl: '',
            init() {
                const el = document.getElementById('finance-transactions-config');
                if (el) {
                    const cfg = JSON.parse(el.textContent || '{}');
                    this.transactions = Array.isArray(cfg.transactions) ? cfg.transactions : [];
                    if (cfg.summary && typeof cfg.summary === 'object') {
                        this.summary = { ...this.summary, ...cfg.summary };
                    }
                    this.exportPdfUrl = cfg.exportPdfUrl || '';
                    this.exportExcelUrl = cfg.exportExcelUrl || '';
                }
            },
            formatRupiah(n) {
                return 'Rp' + new Intl.NumberFormat('id-ID').format(Number(n) || 0);
            },
            statusBadge(statusKey) {
                if (['booked', 'check_in', 'check_out', 'telah_disajikan', 'terkonfirmasi', 'checkin', 'checkout', 'selesai'].includes(statusKey)) return 'bg-[#E9F7D5] text-[#1B3800]';
                if (['menunggu_pembayaran', 'disiapkan', 'kedaluwarsa'].includes(statusKey)) return 'bg-[#FCECD8] text-[#996056]';
                return 'bg-red-100 text-red-700';
            },
            matchesStatus(t) {
                if (this.statusFilter === 'semua' || this.statusFilter === 'all') return true;
                if (this.statusFilter === 'selesai') return Boolean(t.is_completed) || t.status_key === 'selesai';
                return t.status_key === this.statusFilter;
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
                    (!q || `${t.order_label || ''} ${t.code} ${t.customer} ${t.location || t.room || ''} ${t.items_summary || ''} ${t.method} ${t.status}`.toLowerCase().includes(q)) &&
                    (!this.dateStart || (t.date && t.date >= this.dateStart)) &&
                    (!this.dateEnd || (t.date && t.date <= this.dateEnd))
                );
            },
            get totalPages() {
                return Math.max(1, Math.ceil(this.filtered.length / this.perPage));
            },
            get paginated() {
                const s = (this.page - 1) * this.perPage;
                return this.filtered.slice(s, s + this.perPage);
            },
            toggleDetail(t) {
                this.detailTransaction = this.detailTransaction && this.detailTransaction.code === t.code ? null : t;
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
        @keydown.escape.window="detailTransaction = null"
        class="space-y-6"
    >
        {{-- Header & Tombol Ekspor --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200/80">
            <div>
                <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">Riwayat Transaksi</h1>
                <p class="mt-0.5 font-body text-xs sm:text-sm text-slate-600">Daftar seluruh transaksi menu F&amp;B dan reservasi ruangan</p>
            </div>

            <div class="flex flex-col sm:flex-row sm:items-center gap-2.5 w-full sm:w-auto shrink-0">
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

        {{-- Kartu Ringkasan --}}
        <div class="grid grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-3 sm:gap-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
                <span class="font-body text-xs text-slate-500">Total Transaksi</span>
                <p class="mt-2 font-sans text-lg sm:text-xl font-extrabold text-[#1B3800]" x-text="`${summary.total_count} Transaksi`">
                    {{ (int) $summary['total_count'] }} Transaksi
                </p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
                <span class="font-body text-xs text-slate-500">Omzet Menu F&amp;B</span>
                <p class="mt-2 font-sans text-lg sm:text-xl font-extrabold text-[#1B3800]" x-text="formatRupiah(summary.omzet_menu)">
                    Rp{{ number_format((int) $summary['omzet_menu'], 0, ',', '.') }}
                </p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
                <span class="font-body text-xs text-slate-500">Omzet Ruangan</span>
                <p class="mt-2 font-sans text-lg sm:text-xl font-extrabold text-[#1B3800]" x-text="formatRupiah(summary.omzet_ruangan)">
                    Rp{{ number_format((int) $summary['omzet_ruangan'], 0, ',', '.') }}
                </p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
                <span class="font-body text-xs text-slate-500">Omzet Ruangan + Menu</span>
                <p class="mt-2 font-sans text-lg sm:text-xl font-extrabold text-[#1B3800]" x-text="formatRupiah(summary.omzet_ruangan_menu)">
                    Rp{{ number_format((int) $summary['omzet_ruangan_menu'], 0, ',', '.') }}
                </p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 col-span-2 lg:col-span-1">
                <span class="font-body text-xs text-slate-500">QRIS &amp; Tunai</span>
                <p class="mt-2 font-sans text-lg sm:text-xl font-extrabold text-[#1B3800]" x-text="`${summary.qris_count} QRIS · ${summary.tunai_count} Tunai`">
                    {{ (int) $summary['qris_count'] }} QRIS · {{ (int) $summary['tunai_count'] }} Tunai
                </p>
            </div>
        </div>

        {{-- Filter Card --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-4 grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
            <div class="sm:col-span-2">
                <label class="block text-[11px] font-bold text-[#1B3800] mb-1">Status</label>
                <select
                    x-model="statusFilter"
                    @change="page = 1"
                    class="w-full px-3.5 py-2 rounded-full bg-[#F4F6EE] text-xs text-[#333333] focus:outline-none focus:ring-2 focus:ring-[#94DD22] cursor-pointer"
                >
                    @foreach ($statusOptions as $opt)
                        <option value="{{ $opt['value'] }}">{{ $opt['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-3">
                <label class="block text-[11px] font-bold text-[#1B3800] mb-1">Tanggal Mulai</label>
                <input
                    x-model="dateStart"
                    :max="dateEnd || ''"
                    @change="page = 1; errorMsg = ''"
                    type="date"
                    class="w-full px-3 py-2 rounded-full bg-[#F4F6EE] text-xs text-[#333333] focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                >
            </div>
            <div class="sm:col-span-3">
                <label class="block text-[11px] font-bold text-[#1B3800] mb-1">Tanggal Akhir</label>
                <input
                    x-model="dateEnd"
                    :min="dateStart || ''"
                    @change="page = 1; errorMsg = ''"
                    type="date"
                    class="w-full px-3 py-2 rounded-full bg-[#F4F6EE] text-xs text-[#333333] focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                >
            </div>
            <div class="sm:col-span-4">
                <label class="block text-[11px] font-bold text-[#1B3800] mb-1">Cari Transaksi</label>
                <input
                    x-model="search"
                    @input="page = 1"
                    type="search"
                    placeholder="Cari kode transaksi, pelanggan, atau meja..."
                    class="w-full px-4 py-2 rounded-full bg-[#F4F6EE] text-xs text-[#333333] placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                >
            </div>
        </div>

        {{-- Tabel Transaksi --}}
        <div class="rounded-2xl border border-slate-200 bg-white overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[1020px]">
                <thead>
                    <tr class="bg-[#F4F6EE] text-[#1B3800] font-sans text-xs font-bold">
                        <th class="py-3.5 px-5 whitespace-nowrap">Nomor Pesanan &amp; Waktu</th>
                        <th class="py-3.5 px-4 whitespace-nowrap">Pelanggan / Meja</th>
                        <th class="py-3.5 px-4">Detail Pesanan</th>
                        <th class="py-3.5 px-4 whitespace-nowrap">Metode</th>
                        <th class="py-3.5 px-4 whitespace-nowrap">Total</th>
                        <th class="py-3.5 px-4 text-center whitespace-nowrap">Status</th>
                        <th class="py-3.5 px-5 text-center whitespace-nowrap">Struk</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 font-body text-xs">
                    <template x-for="t in paginated" :key="t.code">
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-3.5 px-5 whitespace-nowrap">
                                <span class="font-mono font-bold text-[#1B3800]" x-text="t.order_label || t.code"></span>
                                <span class="block text-[11px] text-slate-500 mt-0.5" x-text="t.date_label"></span>
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <span class="font-sans font-bold text-[#1B3800]" x-text="t.customer"></span>
                                <span class="block text-[11px] text-slate-500 mt-0.5" x-text="t.location"></span>
                            </td>
                            <td class="py-3.5 px-4 text-slate-700 leading-relaxed max-w-xs" x-text="t.items_summary"></td>
                            <td class="py-3.5 px-4 font-sans text-[11px] font-semibold text-slate-600 whitespace-nowrap" x-text="t.method"></td>
                            <td class="py-3.5 px-4 font-mono font-bold text-[#1B3800] whitespace-nowrap" x-text="formatRupiah(t.total)"></td>
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                <span :class="t.badge_class || statusBadge(t.status_key)" class="inline-block px-3 py-1 rounded-full text-[11px] font-bold" x-text="t.status"></span>
                            </td>
                            <td class="py-3.5 px-5 text-center whitespace-nowrap">
                                <div class="inline-flex items-center justify-center gap-1.5">
                                    <button
                                        @click="toggleDetail(t)"
                                        type="button"
                                        :aria-expanded="detailTransaction && detailTransaction.code === t.code ? 'true' : 'false'"
                                        :class="detailTransaction && detailTransaction.code === t.code ? 'bg-[#94DD22] text-[#1B3800] border-[#94DD22]' : 'bg-[#1B3800] text-white border-[#1B3800] hover:bg-[#274F02]'"
                                        class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full border font-sans text-[11px] font-bold transition-colors cursor-pointer"
                                    >
                                        <iconify-icon icon="lucide:eye" width="12" height="12" class="block"></iconify-icon>
                                        <span>Detail</span>
                                    </button>
                                    <a
                                        :href="t.receipt_url"
                                        class="inline-flex items-center gap-1 px-3 py-1 rounded-full border border-[#E9ECE3] bg-white hover:bg-[#F4F6EE] text-[#1B3800] font-sans text-[11px] font-bold whitespace-nowrap transition-colors"
                                    >
                                        <iconify-icon icon="lucide:receipt" width="12" height="12" class="block"></iconify-icon>
                                        <span>Struk</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    </template>
                    <tr x-cloak x-show="filtered.length === 0">
                        <td colspan="7" class="py-10 px-5 text-center text-slate-500">
                            <span x-show="transactions.length === 0">Belum ada riwayat transaksi di database.</span>
                            <span x-show="transactions.length > 0">Tidak ada transaksi yang cocok dengan filter pencarian.</span>
                        </td>
                    </tr>
                </tbody>
            </table>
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

        {{-- Popup Detail & Riwayat Pesanan --}}
        <template x-teleport="body">
            <div
                x-cloak
                x-show="detailTransaction"
                x-transition.opacity
                @click.self="detailTransaction = null"
                class="fixed inset-0 z-50 flex items-center justify-center bg-black/35 backdrop-blur-[2px] p-4"
            >
                <div
                    x-show="detailTransaction"
                    x-transition
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="detail-transaction-title"
                    class="w-full max-w-[720px] max-h-[92vh] overflow-y-auto rounded-2xl bg-white shadow-2xl"
                >
                    {{-- Header --}}
                    <div class="px-5 pt-5 pb-4 flex items-start justify-between gap-4">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <h3 id="detail-transaction-title" class="font-sans text-base sm:text-lg font-extrabold text-[#1B3800]" x-text="`Detail &amp; Riwayat Pesanan ${detailTransaction?.order_label || ''}`"></h3>
                                <span class="inline-block px-3 py-0.5 rounded-full bg-[#E9F7D5] text-[#1B3800] font-sans text-[11px] font-bold" x-text="detailTransaction?.order_type"></span>
                                <span :class="statusBadge(detailTransaction?.status_key)" class="inline-block px-3 py-0.5 rounded-full text-[11px] font-bold" x-text="detailTransaction?.status"></span>
                            </div>
                            <p class="mt-1.5 font-body text-[11px] text-slate-500">
                                Dibuat oleh: <strong class="font-semibold text-[#1B3800]" x-text="detailTransaction?.created_by"></strong>
                                <span> &middot; </span><span x-text="detailTransaction?.created_label"></span>
                            </p>
                        </div>
                        <button @click="detailTransaction = null" type="button" aria-label="Tutup detail" class="p-1.5 rounded-full text-slate-400 hover:bg-[#F4F6EE] hover:text-[#1B3800] transition-colors cursor-pointer shrink-0">
                            <iconify-icon icon="lucide:x" width="16" height="16" class="block"></iconify-icon>
                        </button>
                    </div>

                    {{-- Informasi Pesanan --}}
                    <div class="px-5">
                        <div class="rounded-2xl bg-[#F6F8EF] p-4 space-y-3.5">
                            <div class="grid grid-cols-1 sm:grid-cols-12 gap-4">
                                <div class="sm:col-span-5">
                                    <h4 class="font-sans text-[10px] font-bold uppercase tracking-wide text-[#5B7300]">Pelanggan / Lokasi</h4>
                                    <p class="mt-1 font-sans text-xs font-bold text-[#1B3800] leading-snug" x-text="detailTransaction?.customer_location"></p>
                                </div>

                                <div class="sm:col-span-3">
                                    <h4 class="font-sans text-[10px] font-bold uppercase tracking-wide text-[#5B7300]">Metode Pembayaran</h4>
                                    <p class="mt-1 font-sans text-xs font-bold text-[#1B3800]" x-text="detailTransaction?.method"></p>
                                </div>

                                <div class="sm:col-span-4 sm:text-right">
                                    <h4 class="font-sans text-[10px] font-bold uppercase tracking-wide text-[#5B7300]">Total Pembayaran</h4>
                                    <p class="mt-1 font-mono text-base font-extrabold text-[#1B3800]" x-text="formatRupiah(detailTransaction?.total)"></p>
                                </div>
                            </div>

                            <div class="border-t border-slate-200/80 pt-3">
                                <h4 class="font-sans text-[10px] font-bold uppercase tracking-wide text-[#5B7300]">Rincian Item Pesanan</h4>
                                <ul class="mt-1.5 space-y-1.5">
                                    <template x-for="(line, i) in (detailTransaction?.item_lines || [])" :key="i">
                                        <li class="flex items-start justify-between gap-4 text-xs">
                                            <span class="font-body text-slate-700 leading-snug" x-text="line"></span>
                                            <span class="font-mono font-bold text-[#1B3800] whitespace-nowrap shrink-0" x-text="(detailTransaction?.amount_lines || [])[i] !== undefined ? formatRupiah((detailTransaction?.amount_lines || [])[i]) : ''"></span>
                                        </li>
                                    </template>
                                </ul>
                            </div>
                        </div>
                    </div>

                    {{-- Riwayat Perubahan Status --}}
                    <div class="px-5 pt-4 pb-3">
                        <div class="flex items-center justify-between">
                            <h4 class="font-sans text-xs font-extrabold text-[#1B3800]">Riwayat Perubahan Status</h4>
                            <span class="font-body text-[11px] text-slate-400" x-text="`${detailTransaction?.notes_count || 0} catatan`"></span>
                        </div>
                        <ol class="mt-3 space-y-2.5">
                            <template x-for="(entry, i) in (detailTransaction?.status_history || [])" :key="i">
                                <li
                                    class="flex items-start justify-between gap-4 rounded-xl border px-3.5 py-3"
                                    :class="i === 0 ? 'border-[#94DD22] bg-[#F4FBE8]' : 'border-slate-200/80 bg-[#F8FAF6]'"
                                >
                                    <div class="min-w-0 space-y-1.5">
                                        <p class="font-sans text-xs font-bold text-[#1B3800]" x-text="entry.label"></p>
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-[#D7F59E] text-[#1B3800] font-sans text-[11px] font-bold">
                                                <iconify-icon icon="lucide:user" width="11" height="11" class="block"></iconify-icon>
                                                <span x-text="entry.actor"></span>
                                            </span>
                                            <span x-show="entry.reason" class="font-body text-[10px] text-slate-500" x-text="entry.reason"></span>
                                        </div>
                                    </div>
                                    <span class="font-mono text-[10px] text-slate-500 whitespace-nowrap shrink-0 mt-0.5" x-text="entry.time"></span>
                                </li>
                            </template>
                        </ol>
                    </div>

                    {{-- Footer --}}
                    <div class="px-5 pb-5 pt-1 flex justify-end">
                        <button @click="detailTransaction = null" type="button" class="px-7 py-2 rounded-full bg-[#94DD22] hover:bg-[#83CA10] active:scale-95 font-sans text-xs font-extrabold text-[#1B3800] transition-all cursor-pointer">Tutup</button>
                    </div>
                </div>
            </div>
        </template>
    </div>
@endsection
