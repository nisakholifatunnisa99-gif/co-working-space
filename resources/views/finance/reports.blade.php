@extends(app(\App\Services\RolePermissionService::class)->layoutForUser(auth()->user(), 'layouts.finance'))

@php
    $periodLabel = $periodLabel ?? ('Periode ' . \Carbon\Carbon::now()->locale('id')->translatedFormat('F Y'));

    $incomeSummary = $incomeSummary ?? [
        'booking'      => 0,
        'food_online'  => 0,
        'food_offline' => 0,
        'total'        => 0,
    ];

    $incomes = $incomes ?? [];
    $reportsConfig = [
        'incomes'        => $incomes,
        'exportPdfUrl'   => $exportPdfUrl ?? route('finance.reports.export.pdf'),
        'exportExcelUrl' => $exportExcelUrl ?? route('finance.reports.export.excel'),
    ];
@endphp

@section('title', 'Laporan Keuangan Finance — Pangrango Space')

@section('content')
    <script type="application/json" id="finance-reports-config">@json($reportsConfig)</script>

    <div
        x-data="{
            search: '',
            dateStart: '',
            dateEnd: '',
            errorMsg: '',
            incomes: [],
            exportPdfUrl: '',
            exportExcelUrl: '',
            init() {
                const el = document.getElementById('finance-reports-config');
                if (el) {
                    const cfg = JSON.parse(el.textContent || '{}');
                    this.incomes = Array.isArray(cfg.incomes) ? cfg.incomes : [];
                    this.exportPdfUrl = cfg.exportPdfUrl || '';
                    this.exportExcelUrl = cfg.exportExcelUrl || '';
                }
            },
            formatRupiah(n) {
                return 'Rp ' + new Intl.NumberFormat('id-ID').format(Number(n) || 0);
            },
            get filtered() {
                if (this.dateRangeError !== '') return [];
                const q = this.search.trim().toLowerCase();
                return this.incomes.filter((i) =>
                    (!q || `${i.code} ${i.room} ${i.buyer} ${i.method}`.toLowerCase().includes(q)) &&
                    (!this.dateStart || (i.date && i.date >= this.dateStart)) &&
                    (!this.dateEnd || (i.date && i.date <= this.dateEnd))
                );
            },
            get summary() {
                return this.filtered.reduce((acc, row) => {
                    acc.booking += Number(row.booking_amount) || 0;
                    acc.food_online += Number(row.food_online_amount) || 0;
                    acc.food_offline += Number(row.food_offline_amount) || 0;
                    acc.total += Number(row.amount) || 0;
                    return acc;
                }, { booking: 0, food_online: 0, food_offline: 0, total: 0 });
            },
            get dateRangeError() {
                if (this.dateStart && this.dateEnd && this.dateEnd < this.dateStart) {
                    return 'Tanggal akhir tidak boleh lebih awal dari tanggal mulai.';
                }
                return '';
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
        }"
        class="space-y-6"
    >
        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-200">
            <div>
                <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">Laporan Keuangan Finance</h1>
                <p class="mt-0.5 font-body text-xs sm:text-sm text-slate-600">Rekap pemasukan berdasarkan kanal dan rincian transaksi pemasukan dari database</p>
            </div>
            <span class="self-start sm:self-auto px-4 py-1.5 rounded-full bg-[#D7F59E] text-[#1B3800] font-sans text-xs font-bold">
                {{ $periodLabel }}
            </span>
        </div>

        @if ($errors->any())
            <div class="p-3.5 rounded-2xl bg-red-50 border border-red-200 text-xs font-semibold text-red-700">
                {{ $errors->first() }}
            </div>
        @endif

        <div x-cloak x-show="errorMsg !== '' || dateRangeError !== ''" class="p-3.5 rounded-2xl bg-red-50 border border-red-200 text-xs font-semibold text-red-700" x-text="errorMsg || dateRangeError"></div>

        {{-- Rekap Pemasukan (4 Kartu) --}}
        <div class="space-y-3">
            <h2 class="font-sans text-base font-extrabold text-[#1B3800]">Rekap Pemasukan</h2>
            <div class="grid grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-4">
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <span class="font-body text-xs text-slate-500">Booking Ruangan</span>
                    <p class="mt-2 font-sans text-xl font-extrabold text-[#1B3800]" x-text="formatRupiah(summary.booking)">
                        Rp {{ number_format((int) $incomeSummary['booking'], 0, ',', '.') }}
                    </p>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <span class="font-body text-xs text-slate-500">Pesanan Makanan Online</span>
                    <p class="mt-2 font-sans text-xl font-extrabold text-[#1B3800]" x-text="formatRupiah(summary.food_online)">
                        Rp {{ number_format((int) $incomeSummary['food_online'], 0, ',', '.') }}
                    </p>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <span class="font-body text-xs text-slate-500">Pesanan Makanan Offline</span>
                    <p class="mt-2 font-sans text-xl font-extrabold text-[#1B3800]" x-text="formatRupiah(summary.food_offline)">
                        Rp {{ number_format((int) $incomeSummary['food_offline'], 0, ',', '.') }}
                    </p>
                </div>

                <div class="rounded-2xl bg-[#1B3800] p-5 text-white">
                    <span class="font-body text-xs text-slate-200">Total Pemasukan</span>
                    <p class="mt-2 font-sans text-xl font-extrabold text-[#94DD22]" x-text="formatRupiah(summary.total)">
                        Rp {{ number_format((int) $incomeSummary['total'], 0, ',', '.') }}
                    </p>
                </div>
            </div>
        </div>

        {{-- Filter & Ekspor Toolbar --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-3.5 flex flex-col lg:flex-row lg:items-center gap-2.5">
            <div class="relative w-full lg:flex-1 lg:min-w-[200px]">
                <span class="absolute inset-y-0 left-3.5 flex items-center text-slate-400 pointer-events-none">
                    <iconify-icon icon="lucide:search" width="16" height="16" class="block"></iconify-icon>
                </span>
                <input x-model="search" type="search" placeholder="Cari kode transaksi, ruangan, atau pembeli..." class="w-full pl-9 pr-4 py-2 rounded-full bg-[#F4F6EE] text-xs focus:outline-none focus:ring-2 focus:ring-[#94DD22]">
            </div>

            <div class="grid grid-cols-[1fr_auto_1fr] sm:flex items-center gap-2 w-full lg:w-auto">
                <input x-model="dateStart" :max="dateEnd || ''" @change="errorMsg = ''" type="date" aria-label="Tanggal Mulai" class="w-full sm:w-auto min-w-0 px-3 sm:px-3.5 py-2 rounded-full bg-[#F4F6EE] text-xs text-[#333333]">
                <span class="text-xs text-slate-400">s/d</span>
                <input x-model="dateEnd" :min="dateStart || ''" @change="errorMsg = ''" type="date" aria-label="Tanggal Akhir" class="w-full sm:w-auto min-w-0 px-3 sm:px-3.5 py-2 rounded-full bg-[#F4F6EE] text-xs text-[#333333]">
            </div>

            <div class="grid grid-cols-2 sm:flex items-center gap-2 w-full lg:w-auto shrink-0">
                <button
                    @click="triggerExport('excel')"
                    type="button"
                    class="w-full sm:w-auto justify-center inline-flex items-center gap-1.5 px-4 py-2.5 sm:py-2 rounded-full bg-[#1B3800] hover:bg-[#274f02] text-white font-sans text-xs font-bold transition-colors cursor-pointer"
                >
                    <iconify-icon icon="lucide:file-spreadsheet" width="14" height="14" class="block"></iconify-icon>
                    <span>Ekspor Excel</span>
                </button>
                <button
                    @click="triggerExport('pdf')"
                    type="button"
                    class="w-full sm:w-auto justify-center inline-flex items-center gap-1.5 px-4 py-2.5 sm:py-2 rounded-full border border-slate-200 hover:bg-[#F4F6EE] text-[#1B3800] font-sans text-xs font-bold transition-colors cursor-pointer"
                >
                    <iconify-icon icon="lucide:file-text" width="14" height="14" class="block"></iconify-icon>
                    <span>Ekspor PDF</span>
                </button>
            </div>
        </div>

        {{-- Rincian Transaksi Pemasukan --}}
        <div class="space-y-3">
            <h2 class="font-sans text-base font-extrabold text-[#1B3800]">Rincian Transaksi Pemasukan</h2>

            <div class="rounded-2xl border border-slate-200 bg-white overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-[680px]">
                    <thead>
                        <tr class="bg-[#F4F6EE] text-[#1B3800] font-sans text-xs font-bold">
                            <th class="py-3.5 px-5">Kode Transaksi</th>
                            <th class="py-3.5 px-4">Nama Ruangan / Pesanan</th>
                            <th class="py-3.5 px-4">Pembeli</th>
                            <th class="py-3.5 px-4">Metode Bayar</th>
                            <th class="py-3.5 px-4">Tanggal Pesanan</th>
                            <th class="py-3.5 px-5 text-right">Nominal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 font-body text-xs">
                        <template x-for="row in filtered" :key="row.code">
                            <tr class="hover:bg-slate-50/70">
                                <td class="py-4 px-5 font-mono font-semibold text-slate-600 whitespace-nowrap" x-text="row.code"></td>
                                <td class="py-4 px-4 font-sans font-bold text-[#1B3800]" x-text="row.room"></td>
                                <td class="py-4 px-4 text-slate-600" x-text="row.buyer"></td>
                                <td class="py-4 px-4 font-mono text-[11px] font-semibold text-[#1B3800] whitespace-nowrap" x-text="row.method"></td>
                                <td class="py-4 px-4 font-mono text-[11px] text-slate-600 whitespace-nowrap" x-text="row.date_label"></td>
                                <td class="py-4 px-5 text-right font-mono font-bold text-[#1B3800] whitespace-nowrap" x-text="formatRupiah(row.amount)"></td>
                            </tr>
                        </template>
                        <tr x-cloak x-show="filtered.length === 0">
                            <td colspan="6" class="py-10 px-5 text-center text-slate-500">
                                <span x-show="incomes.length === 0">Belum ada transaksi pemasukan di database.</span>
                                <span x-show="incomes.length > 0">Tidak ada transaksi pemasukan yang cocok dengan filter pencarian.</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
@endsection
