@extends(app(\App\Services\RolePermissionService::class)->layoutForUser(auth()->user(), 'layouts.owner'))

@php
    $periodLabel = $periodLabel ?? ('Periode '.\Carbon\Carbon::now()->locale('id')->translatedFormat('F Y'));
    $summary = $summary ?? [
        'booking' => 0,
        'checkin' => 0,
        'checkout' => 0,
        'no_show' => 0,
        'attendance_rate' => 0.0,
    ];
    $roomReports = $roomReports ?? [];
    $masterRooms = $masterRooms ?? [];
    $bookingEvents = $bookingEvents ?? [];
    $visitorEvents = $visitorEvents ?? [];
    $visitorFirstDates = $visitorFirstDates ?? [];
    $visitorAllCounts = $visitorAllCounts ?? [];
    $initialFilters = $initialFilters ?? [
        'search' => '',
        'date_start' => null,
        'date_end' => null,
    ];

    $permService = app(\App\Services\RolePermissionService::class);
    $userRole = (string) (auth()->user()?->peran ?? \App\Models\Pengguna::PERAN_OWNER);
    $canExportExcel = $permService->hasRoutePermission($userRole, ['ekspor_laporan_operasional_excel'], ['R'], [\App\Models\Pengguna::PERAN_OWNER], ['R', 'C', 'U', 'D', 'A']);
    $canExportPdf = $permService->hasRoutePermission($userRole, ['ekspor_laporan_operasional_pdf'], ['R'], [\App\Models\Pengguna::PERAN_OWNER], ['R', 'C', 'U', 'D', 'A']);

    $operationalConfig = [
        'defaultPeriodLabel' => $periodLabel,
        'masterRooms' => $masterRooms,
        'bookingEvents' => $bookingEvents,
        'visitorEvents' => $visitorEvents,
        'visitorFirstDates' => $visitorFirstDates,
        'visitorAllCounts' => $visitorAllCounts,
        'initialFilters' => $initialFilters,
        'exportPdfUrl' => $exportPdfUrl ?? route('owner.operational.export.pdf'),
        'exportExcelUrl' => $exportExcelUrl ?? route('owner.operational.export.excel'),
    ];
@endphp

@section('title', 'Laporan Operasional Penggunaan Ruangan — Pangrango Space')

@section('content')
    <script type="application/json" id="owner-operational-config">@json($operationalConfig)</script>

    <div x-data="ownerOperationalReport()" class="space-y-6">

        {{-- ================= HEADER & TOMBOL EKSPOR ================= --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200/80">
            <div>
                <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">
                    Laporan Operasional Penggunaan Ruangan
                </h1>
                <p class="mt-0.5 font-body text-xs sm:text-sm text-slate-500">
                    Rekap total booking, check-in, check-out, dan no show per ruangan
                </p>
            </div>

            @if ($canExportExcel || $canExportPdf)
                <div class="grid grid-cols-2 sm:flex items-center gap-2.5 w-full sm:w-auto shrink-0">
                    @if ($canExportExcel)
                        <button
                            @click="triggerExport('excel')"
                            type="button"
                            class="w-full sm:w-auto justify-center px-4 py-2.5 sm:py-2 rounded-xl border border-slate-200 bg-white hover:bg-[#F4F6EE] text-[#1B3800] font-sans text-xs font-bold inline-flex items-center gap-1.5 transition-colors cursor-pointer"
                        >
                            <iconify-icon icon="lucide:file-spreadsheet" width="14" height="14" class="block"></iconify-icon>
                            <span>Ekspor Excel</span>
                        </button>
                    @endif
                    @if ($canExportPdf)
                        <button
                            @click="triggerExport('pdf')"
                            type="button"
                            class="w-full sm:w-auto justify-center px-4 py-2.5 sm:py-2 rounded-xl bg-[#1B3800] hover:bg-[#274f02] text-white font-sans text-xs font-bold inline-flex items-center gap-1.5 transition-colors cursor-pointer"
                        >
                            <iconify-icon icon="lucide:file-text" width="14" height="14" class="block"></iconify-icon>
                            <span>Ekspor PDF</span>
                        </button>
                    @endif
                </div>
            @endif
        </div>

        @if ($errors->any())
            <div class="p-3.5 rounded-2xl bg-red-50 border border-red-200 text-xs font-semibold text-red-700">
                {{ $errors->first() }}
            </div>
        @endif

        <div x-cloak x-show="errorMsg !== ''" class="p-3.5 rounded-2xl bg-red-50 border border-red-200 text-xs font-semibold text-red-700" x-text="errorMsg"></div>

        {{-- ================= SECTION: FILTER PERIODE LAPORAN ================= --}}
        <div class="rounded-2xl border border-[#C3E69A] bg-white p-4 sm:p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4 shadow-2xs">
            <div class="max-w-md">
                <h2 class="font-sans text-sm font-extrabold text-[#1B3800]">Periode Laporan</h2>
                <p class="mt-0.5 font-body text-xs text-slate-500 leading-relaxed">
                    Pilih rentang tanggal mulai dan tanggal berakhir untuk menampilkan data laporan operasional.
                </p>
            </div>

            <div class="grid grid-cols-2 sm:flex sm:flex-wrap lg:flex-nowrap items-end gap-2.5 w-full lg:w-auto">
                <div class="w-full sm:w-44">
                    <label class="block font-sans text-[11px] font-bold text-[#1B3800] mb-1">Tanggal Mulai</label>
                    <input
                        x-model="dateStart"
                        :max="dateEnd || ''"
                        @change="errorMsg = ''; visitorPage = 1"
                        type="date"
                        aria-label="Tanggal Mulai"
                        class="w-full px-3.5 py-2 rounded-full bg-[#F4F6EE] border border-slate-200/80 text-xs text-[#1B3800] focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                    >
                </div>

                <div class="w-full sm:w-44">
                    <label class="block font-sans text-[11px] font-bold text-[#1B3800] mb-1">Tanggal Berakhir</label>
                    <input
                        x-model="dateEnd"
                        :min="dateStart || ''"
                        @change="errorMsg = ''; visitorPage = 1"
                        type="date"
                        aria-label="Tanggal Berakhir"
                        class="w-full px-3.5 py-2 rounded-full bg-[#F4F6EE] border border-slate-200/80 text-xs text-[#1B3800] focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                    >
                </div>

                <button
                    @click="resetFilters()"
                    type="button"
                    class="col-span-2 sm:col-span-1 w-full sm:w-auto px-6 py-2 rounded-full border border-slate-200 hover:bg-[#F4F6EE] font-sans text-xs font-bold text-[#1B3800] transition-colors cursor-pointer"
                >
                    Reset
                </button>
            </div>
        </div>

        <div x-cloak x-show="dateRangeError !== ''" class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-xs font-semibold text-red-700" x-text="dateRangeError"></div>

        {{-- ================= 4 KARTU RINGKASAN PENGUNJUNG ================= --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            {{-- 1. Total Pengunjung --}}
            <div class="rounded-2xl border border-[#C3E69A] bg-white p-4 sm:p-5 flex flex-col justify-between gap-3 shadow-2xs">
                <div class="flex items-start justify-between gap-2">
                    <span class="font-body text-xs text-slate-600">Total Pengunjung</span>
                    <span class="w-8 h-8 rounded-xl bg-[#D7F59E] text-[#1B3800] inline-flex items-center justify-center shrink-0">
                        <iconify-icon icon="lucide:users" width="16" height="16" class="block"></iconify-icon>
                    </span>
                </div>
                <div>
                    <p class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800]" x-text="formatNumber(visitorSummary.uniqueVisitors)">0</p>
                    <p class="mt-1 font-body text-[11px] text-slate-500">Jumlah pelanggan unik dalam periode yang dipilih.</p>
                </div>
            </div>

            {{-- 2. Pengunjung Baru --}}
            <div class="rounded-2xl border border-[#C3E69A] bg-white p-4 sm:p-5 flex flex-col justify-between gap-3 shadow-2xs">
                <div class="flex items-start justify-between gap-2">
                    <span class="font-body text-xs text-slate-600">Pengunjung Baru</span>
                    <span class="w-8 h-8 rounded-xl bg-[#D7F59E] text-[#1B3800] inline-flex items-center justify-center shrink-0">
                        <iconify-icon icon="lucide:user-plus" width="16" height="16" class="block"></iconify-icon>
                    </span>
                </div>
                <div>
                    <p class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800]" x-text="formatNumber(visitorSummary.newVisitors)">0</p>
                    <p class="mt-1 font-body text-[11px] text-slate-500">Pelanggan yang pertama kali berkunjung.</p>
                </div>
            </div>

            {{-- 3. Pengunjung Kembali --}}
            <div class="rounded-2xl border border-[#C3E69A] bg-white p-4 sm:p-5 flex flex-col justify-between gap-3 shadow-2xs">
                <div class="flex items-start justify-between gap-2">
                    <span class="font-body text-xs text-slate-600">Pengunjung Kembali</span>
                    <span class="w-8 h-8 rounded-xl bg-[#D7F59E] text-[#1B3800] inline-flex items-center justify-center shrink-0">
                        <iconify-icon icon="lucide:repeat" width="16" height="16" class="block"></iconify-icon>
                    </span>
                </div>
                <div>
                    <p class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800]" x-text="formatNumber(visitorSummary.returningVisitors)">0</p>
                    <p class="mt-1 font-body text-[11px] text-slate-500">Pelanggan yang pernah berkunjung sebelumnya.</p>
                </div>
            </div>

            {{-- 4. Total Kunjungan --}}
            <div class="rounded-2xl border border-[#C3E69A] bg-white p-4 sm:p-5 flex flex-col justify-between gap-3 shadow-2xs">
                <div class="flex items-start justify-between gap-2">
                    <span class="font-body text-xs text-slate-600">Total Kunjungan</span>
                    <span class="w-8 h-8 rounded-xl bg-[#F4F6EE] text-[#1B3800] inline-flex items-center justify-center shrink-0">
                        <iconify-icon icon="lucide:user-check" width="16" height="16" class="block"></iconify-icon>
                    </span>
                </div>
                <div>
                    <p class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800]" x-text="formatNumber(visitorSummary.totalVisits)">0</p>
                    <p class="mt-1 font-body text-[11px] text-slate-500">Jumlah seluruh kedatangan pelanggan.</p>
                </div>
            </div>
        </div>

        {{-- ================= TABEL 1: LAPORAN PENGGUNAAN RUANGAN ================= --}}
        <section class="rounded-2xl border border-[#C3E69A] bg-white overflow-hidden shadow-2xs">
            <div class="p-5 sm:p-6 border-b border-slate-100 flex flex-col md:flex-row md:items-center justify-between gap-3">
                <div>
                    <h2 class="font-sans text-base sm:text-lg font-extrabold text-[#1B3800]">Laporan Penggunaan Ruangan</h2>
                    <p class="mt-0.5 font-body text-xs text-slate-500">Rekap aktivitas pemesanan dan penggunaan setiap ruangan coworking.</p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <div class="relative w-full sm:w-52">
                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">
                            <iconify-icon icon="lucide:search" width="13" height="13" class="block"></iconify-icon>
                        </span>
                        <input
                            x-model="search"
                            type="search"
                            placeholder="Cari ruangan..."
                            class="w-full pl-8 pr-3 py-1.5 rounded-full bg-[#F4F6EE] border border-slate-200/70 text-[11px] text-[#1B3800] placeholder:text-slate-400 focus:outline-none focus:border-[#94DD22]"
                        >
                    </div>
                    <span
                        class="px-3.5 py-1.5 rounded-full bg-[#F4F6EE] border border-[#C3E69A]/70 font-sans text-[11px] font-bold text-[#1B3800]"
                        x-text="`Periode: ${activePeriodBadge}`"
                    ></span>
                    @include('partials.view-mode-toggle', ['model' => 'roomViewMode', 'label' => 'Tampilan penggunaan ruangan'])
                </div>
            </div>

            <div x-show="roomViewMode === 'table'" class="overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-[680px]">
                    <thead>
                        <tr class="bg-[#F4F6EE]/85 text-[#1B3800] font-sans text-xs font-bold border-b border-slate-200/70">
                            <th class="py-3.5 px-6 w-16 text-center">No</th>
                            <th class="py-3.5 px-4">Nama Ruangan</th>
                            <th class="py-3.5 px-4 text-right">Total Booking</th>
                            <th class="py-3.5 px-4 text-right">Check-in</th>
                            <th class="py-3.5 px-4 text-right">Check-out</th>
                            <th class="py-3.5 px-6 text-right">No Show</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-body text-xs">
                        <template x-for="(row, idx) in filtered" :key="row.room_id">
                            <tr class="hover:bg-[#F8FAF4]/80 transition-colors">
                                <td class="py-4 px-6 text-center text-slate-500 font-mono" x-text="idx + 1"></td>
                                <td class="py-4 px-4">
                                    <p class="font-sans text-xs sm:text-sm font-bold text-[#1B3800]" x-text="row.room"></p>
                                </td>
                                <td class="py-4 px-4 text-right font-sans font-bold text-[#1B3800]" x-text="formatNumber(row.booking)"></td>
                                <td class="py-4 px-4 text-right font-sans font-semibold text-[#1B3800]" x-text="formatNumber(row.checkin)"></td>
                                <td class="py-4 px-4 text-right font-sans font-semibold text-[#1B3800]" x-text="formatNumber(row.checkout)"></td>
                                <td class="py-4 px-6 text-right font-sans font-extrabold text-red-600" x-text="formatNumber(row.no_show)"></td>
                            </tr>
                        </template>

                        <tr x-cloak x-show="filtered.length > 0" class="bg-[#F4F6EE]/70 font-sans text-xs font-extrabold text-[#1B3800]">
                            <td class="py-3.5 px-6 text-center">&bull;</td>
                            <td class="py-3.5 px-4" x-text="`Total (${filtered.length} Ruangan)`"></td>
                            <td class="py-3.5 px-4 text-right" x-text="formatNumber(summary.booking)"></td>
                            <td class="py-3.5 px-4 text-right" x-text="formatNumber(summary.checkin)"></td>
                            <td class="py-3.5 px-4 text-right" x-text="formatNumber(summary.checkout)"></td>
                            <td class="py-3.5 px-6 text-right text-red-700" x-text="formatNumber(summary.no_show)"></td>
                        </tr>

                        <tr x-cloak x-show="filtered.length === 0">
                            <td colspan="6" class="py-10 px-6 text-center text-slate-400">
                                <span x-text="masterRooms.length === 0 ? 'Belum ada data ruangan operasional di database.' : 'Tidak ada data ruangan yang cocok dengan filter.'"></span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            {{-- Mode Kartu Grid Penggunaan Ruangan --}}
            <div x-cloak x-show="roomViewMode === 'grid'" class="p-4 sm:p-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5">
                <template x-for="(row, idx) in filtered" :key="`card-room-${row.room_id}`">
                    <article class="rounded-2xl border border-slate-200 bg-[#F9FAF6]/70 p-4 space-y-3 hover:border-[#C3E69A] transition-colors">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <span class="font-mono text-[10px] font-bold text-slate-400" x-text="`#${idx + 1}`"></span>
                                <h3 class="font-sans text-sm font-extrabold text-[#1B3800]" x-text="row.room"></h3>
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-2 text-xs">
                            <div class="rounded-xl bg-white border border-slate-200/70 px-3 py-2">
                                <span class="block text-[10px] text-slate-500">Total Booking</span>
                                <span class="font-sans font-extrabold text-[#1B3800]" x-text="formatNumber(row.booking)"></span>
                            </div>
                            <div class="rounded-xl bg-white border border-slate-200/70 px-3 py-2">
                                <span class="block text-[10px] text-slate-500">Check-in</span>
                                <span class="font-sans font-bold text-[#1B3800]" x-text="formatNumber(row.checkin)"></span>
                            </div>
                            <div class="rounded-xl bg-white border border-slate-200/70 px-3 py-2">
                                <span class="block text-[10px] text-slate-500">Check-out</span>
                                <span class="font-sans font-bold text-[#1B3800]" x-text="formatNumber(row.checkout)"></span>
                            </div>
                            <div class="rounded-xl bg-white border border-slate-200/70 px-3 py-2">
                                <span class="block text-[10px] text-slate-500">No Show</span>
                                <span class="font-sans font-extrabold text-red-600" x-text="formatNumber(row.no_show)"></span>
                            </div>
                        </div>
                    </article>
                </template>
                <div x-cloak x-show="filtered.length === 0" class="sm:col-span-2 lg:col-span-3 py-10 px-6 text-center text-xs text-slate-400">
                    <span x-text="masterRooms.length === 0 ? 'Belum ada data ruangan operasional di database.' : 'Tidak ada data ruangan yang cocok dengan filter.'"></span>
                </div>
            </div>
        </section>

        {{-- ================= TABEL 2: LAPORAN AKTIVITAS PENGUNJUNG ================= --}}
        <section class="rounded-2xl border border-[#C3E69A] bg-white overflow-hidden shadow-2xs">
            <div class="p-5 sm:p-6 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="font-sans text-base sm:text-lg font-extrabold text-[#1B3800]">Laporan Aktivitas Pengunjung</h2>
                    <p class="mt-0.5 font-body text-xs text-slate-500">Pantau pelanggan baru dan pelanggan yang kembali menggunakan layanan Pangrango Space.</p>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <span class="px-3.5 py-1.5 rounded-full bg-[#F4F6EE] border border-[#C3E69A]/70 font-sans text-[11px] font-bold text-[#1B3800]">
                        Layanan: Coworking Space &amp; Cafe
                    </span>
                    @include('partials.view-mode-toggle', ['model' => 'visitorViewMode', 'label' => 'Tampilan aktivitas pengunjung'])
                </div>
            </div>

            <div x-show="visitorViewMode === 'table'" class="overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-[620px]">
                    <thead>
                        <tr class="bg-[#F4F6EE]/85 text-[#1B3800] font-sans text-xs font-bold border-b border-slate-200/70">
                            <th class="py-3.5 px-6 w-16 text-center">No</th>
                            <th class="py-3.5 px-4">Nama Pelanggan</th>
                            <th class="py-3.5 px-4 text-center">Total Kunjungan</th>
                            <th class="py-3.5 px-6 text-right">Kunjungan Terakhir</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-body text-xs">
                        <template x-for="(v, vIdx) in paginatedVisitors" :key="v.visitor_key">
                            <tr class="hover:bg-[#F8FAF4]/80 transition-colors">
                                <td class="py-4 px-6 text-center text-slate-500 font-mono" x-text="(visitorPage - 1) * visitorPerPage + vIdx + 1"></td>
                                <td class="py-4 px-4">
                                    <p class="font-sans text-xs sm:text-sm font-bold text-[#1B3800]" x-text="v.name"></p>
                                    <p class="mt-0.5 font-body text-[11px] text-slate-500" x-text="v.service_label"></p>
                                </td>
                                <td class="py-4 px-4 text-center font-sans font-extrabold text-[#1B3800]" x-text="`${v.visits_count}×`"></td>
                                <td class="py-4 px-6 text-right text-slate-500 whitespace-nowrap" x-text="v.last_visit_label"></td>
                            </tr>
                        </template>

                        <tr x-cloak x-show="visitors.length === 0">
                            <td colspan="4" class="py-10 px-6 text-center text-slate-400">
                                Belum ada aktivitas pengunjung pada periode yang dipilih.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            {{-- Mode Kartu Grid Pengunjung --}}
            <div x-cloak x-show="visitorViewMode === 'grid'" class="p-4 sm:p-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5">
                <template x-for="(v, vIdx) in paginatedVisitors" :key="`card-v-${v.visitor_key}`">
                    <article class="rounded-2xl border border-slate-200 bg-[#F9FAF6]/70 p-4 space-y-2.5 hover:border-[#C3E69A] transition-colors">
                        <div class="flex items-start justify-between gap-2">
                            <span class="font-mono text-[10px] font-bold text-slate-400" x-text="`#${(visitorPage - 1) * visitorPerPage + vIdx + 1}`"></span>
                            <span class="px-2.5 py-0.5 rounded-full bg-[#D7F59E] text-[#1B3800] font-sans text-[11px] font-extrabold" x-text="`${v.visits_count}× Kunjungan`"></span>
                        </div>
                        <div>
                            <h3 class="font-sans text-sm font-extrabold text-[#1B3800]" x-text="v.name"></h3>
                            <p class="mt-0.5 font-body text-[11px] text-slate-500" x-text="v.service_label"></p>
                        </div>
                        <p class="pt-2 border-t border-slate-200/70 font-body text-[11px] text-slate-500" x-text="`Terakhir: ${v.last_visit_label}`"></p>
                    </article>
                </template>
                <div x-cloak x-show="visitors.length === 0" class="sm:col-span-2 lg:col-span-3 py-10 px-6 text-center text-xs text-slate-400">
                    Belum ada aktivitas pengunjung pada periode yang dipilih.
                </div>
            </div>

            <div x-cloak x-show="visitorTotalPages > 1" class="px-5 py-3.5 border-t border-slate-100 bg-[#F9FAF6] flex items-center justify-between gap-3 text-xs text-slate-600">
                <span x-text="`Halaman ${visitorPage} dari ${visitorTotalPages} (${visitors.length} pengunjung)`"></span>
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        @click="if (visitorPage > 1) visitorPage--"
                        :disabled="visitorPage <= 1"
                        class="px-3.5 py-1.5 rounded-full border border-slate-200 bg-white hover:bg-[#F4F6EE] text-[#1B3800] font-semibold disabled:opacity-40 cursor-pointer"
                    >
                        &larr; Sebelumnya
                    </button>
                    <button
                        type="button"
                        @click="if (visitorPage < visitorTotalPages) visitorPage++"
                        :disabled="visitorPage >= visitorTotalPages"
                        class="px-3.5 py-1.5 rounded-full border border-slate-200 bg-white hover:bg-[#F4F6EE] text-[#1B3800] font-semibold disabled:opacity-40 cursor-pointer"
                    >
                        Berikutnya &rarr;
                    </button>
                </div>
            </div>
        </section>
    </div>

    <script>
        function ownerOperationalReport() {
            return {
                roomViewMode: 'table',
                visitorViewMode: 'table',
                dateStart: '',
                dateEnd: '',
                search: '',
                errorMsg: '',
                defaultPeriodLabel: 'Semua Periode',
                masterRooms: [],
                bookingEvents: [],
                visitorEvents: [],
                visitorFirstDates: {},
                visitorAllCounts: {},
                visitorPage: 1,
                visitorPerPage: 10,
                exportPdfUrl: '',
                exportExcelUrl: '',
                init() {
                    const el = document.getElementById('owner-operational-config');
                    if (el) {
                        const cfg = JSON.parse(el.textContent || '{}');
                        this.defaultPeriodLabel = cfg.defaultPeriodLabel || 'Semua Periode';
                        this.masterRooms = Array.isArray(cfg.masterRooms) ? cfg.masterRooms : [];
                        this.bookingEvents = Array.isArray(cfg.bookingEvents) ? cfg.bookingEvents : [];
                        this.visitorEvents = Array.isArray(cfg.visitorEvents) ? cfg.visitorEvents : [];
                        this.visitorFirstDates = cfg.visitorFirstDates || {};
                        this.visitorAllCounts = cfg.visitorAllCounts || {};
                        this.exportPdfUrl = cfg.exportPdfUrl || '';
                        this.exportExcelUrl = cfg.exportExcelUrl || '';
                        if (cfg.initialFilters) {
                            this.search = cfg.initialFilters.search || '';
                            this.dateStart = cfg.initialFilters.date_start || '';
                            this.dateEnd = cfg.initialFilters.date_end || '';
                        }
                    }
                },
                formatNumber(n) {
                    return new Intl.NumberFormat('id-ID').format(Number(n) || 0);
                },
                formatShortDate(ymd) {
                    if (!ymd) return '';
                    const d = new Date(ymd + 'T00:00:00');
                    if (Number.isNaN(d.getTime())) return ymd;
                    return d.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
                },
                get activePeriodBadge() {
                    if (this.dateStart && this.dateEnd) {
                        return `${this.formatShortDate(this.dateStart)} – ${this.formatShortDate(this.dateEnd)}`;
                    }
                    if (this.dateStart) return `Mulai ${this.formatShortDate(this.dateStart)}`;
                    if (this.dateEnd) return `Sampai ${this.formatShortDate(this.dateEnd)}`;
                    return this.defaultPeriodLabel;
                },
                resetFilters() {
                    this.search = '';
                    this.dateStart = '';
                    this.dateEnd = '';
                    this.visitorPage = 1;
                    this.errorMsg = '';
                },
                get dateRangeError() {
                    if (this.dateStart && this.dateEnd && this.dateEnd < this.dateStart) {
                        return 'Tanggal berakhir tidak boleh lebih awal dari tanggal mulai.';
                    }
                    return '';
                },
                get filtered() {
                    if (this.dateRangeError !== '') return [];
                    const q = this.search.trim().toLowerCase();
                    const byId = new Map();

                    this.masterRooms.forEach((rm) => {
                        const haystack = `${rm.room} ${rm.type_label}`.toLowerCase();
                        if (q && !haystack.includes(q)) return;
                        byId.set(rm.room_id, {
                            room_id: rm.room_id,
                            room: rm.room,
                            type_label: rm.type_label,
                            booking: 0,
                            checkin: 0,
                            checkout: 0,
                            no_show: 0,
                        });
                    });

                    this.bookingEvents.forEach((ev) => {
                        const bucket = byId.get(ev.room_id);
                        if (!bucket) return;
                        if (this.dateStart && (!ev.date || ev.date < this.dateStart)) return;
                        if (this.dateEnd && (!ev.date || ev.date > this.dateEnd)) return;
                        bucket.booking += 1;
                        bucket.checkin += Number(ev.checkin) || 0;
                        bucket.checkout += Number(ev.checkout) || 0;
                        bucket.no_show += Number(ev.no_show) || 0;
                    });

                    const rows = Array.from(byId.values());
                    rows.sort((a, b) => {
                        if (b.booking !== a.booking) return b.booking - a.booking;
                        return a.room.localeCompare(b.room, 'id');
                    });

                    return rows;
                },
                get summary() {
                    return this.filtered.reduce((acc, r) => {
                        acc.booking += r.booking;
                        acc.checkin += r.checkin;
                        acc.checkout += r.checkout;
                        acc.no_show += r.no_show;
                        return acc;
                    }, { booking: 0, checkin: 0, checkout: 0, no_show: 0 });
                },
                get visitors() {
                    if (this.dateRangeError !== '') return [];
                    const map = new Map();

                    this.visitorEvents.forEach((ev) => {
                        if (this.dateStart && (!ev.date || ev.date < this.dateStart)) return;
                        if (this.dateEnd && (!ev.date || ev.date > this.dateEnd)) return;

                        let row = map.get(ev.visitor_key);
                        if (!row) {
                            row = {
                                visitor_key: ev.visitor_key,
                                name: ev.name,
                                visits_count: 0,
                                has_room: false,
                                has_menu: false,
                                last_ts: -1,
                                last_visit_label: '-',
                            };
                            map.set(ev.visitor_key, row);
                        }

                        row.visits_count += 1;
                        if (ev.has_room) row.has_room = true;
                        if (ev.has_menu) row.has_menu = true;
                        if (Number(ev.ts || 0) >= row.last_ts) {
                            row.last_ts = Number(ev.ts || 0);
                            row.last_visit_label = ev.time_label || '-';
                        }
                    });

                    const list = Array.from(map.values()).map((row) => {
                        let serviceLabel = 'Coworking Space';
                        if (row.has_room && row.has_menu) serviceLabel = 'Coworking & Cafe';
                        else if (row.has_menu && !row.has_room) serviceLabel = 'Cafe';

                        return {
                            ...row,
                            service_label: serviceLabel,
                        };
                    });

                    list.sort((a, b) => {
                        if (b.last_ts !== a.last_ts) return b.last_ts - a.last_ts;
                        return b.visits_count - a.visits_count;
                    });

                    return list;
                },
                get visitorTotalPages() {
                    return Math.max(1, Math.ceil(this.visitors.length / this.visitorPerPage));
                },
                get paginatedVisitors() {
                    const safePage = Math.min(this.visitorPage, this.visitorTotalPages);
                    const start = (safePage - 1) * this.visitorPerPage;
                    return this.visitors.slice(start, start + this.visitorPerPage);
                },
                get visitorSummary() {
                    let uniqueVisitors = 0;
                    let newVisitors = 0;
                    let returningVisitors = 0;
                    let totalVisits = 0;

                    this.visitors.forEach((v) => {
                        uniqueVisitors += 1;
                        totalVisits += v.visits_count;

                        if (this.dateStart) {
                            const firstDate = this.visitorFirstDates[v.visitor_key] || '';
                            if (firstDate && firstDate < this.dateStart) {
                                returningVisitors += 1;
                            } else {
                                newVisitors += 1;
                            }
                        } else {
                            const allCount = Number(this.visitorAllCounts[v.visitor_key] || v.visits_count);
                            if (allCount > 1) {
                                returningVisitors += 1;
                            } else {
                                newVisitors += 1;
                            }
                        }
                    });

                    return {
                        uniqueVisitors,
                        newVisitors,
                        returningVisitors,
                        totalVisits,
                    };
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
                        this.errorMsg = 'Tanggal berakhir harus sama atau setelah tanggal mulai.';
                        return;
                    }
                    const baseUrl = type === 'pdf' ? this.exportPdfUrl : this.exportExcelUrl;
                    if (!baseUrl) return;
                    window.location.href = this.buildExportUrl(baseUrl);
                },
            };
        }
    </script>
@endsection
