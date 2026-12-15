@extends('layouts.owner')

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
    $initialFilters = $initialFilters ?? [
        'search' => '',
        'date_start' => null,
        'date_end' => null,
    ];

    $operationalConfig = [
        'masterRooms' => $masterRooms,
        'bookingEvents' => $bookingEvents,
        'initialFilters' => $initialFilters,
        'exportPdfUrl' => $exportPdfUrl ?? route('owner.operational.export.pdf'),
        'exportExcelUrl' => $exportExcelUrl ?? route('owner.operational.export.excel'),
    ];
@endphp

@section('title', 'Laporan Operasional Penggunaan Ruangan — Pangrango Space')

@section('content')
    <script type="application/json" id="owner-operational-config">@json($operationalConfig)</script>

    <div x-data="ownerOperationalReport()" class="space-y-6">

        {{-- Header & Tombol Ekspor --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200/80">
            <div>
                <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">Laporan Operasional Penggunaan Ruangan</h1>
                <p class="mt-0.5 font-body text-xs text-slate-500">Rekap total booking, check-in, check-out, dan no show per ruangan dari database</p>
            </div>

            <div class="flex flex-col sm:flex-row sm:flex-wrap sm:items-center gap-2.5 w-full sm:w-auto shrink-0">
                <span class="self-start sm:self-auto px-3.5 py-1.5 rounded-full bg-[#D7F59E] text-[#1B3800] font-sans text-xs font-bold">
                    {{ $periodLabel }}
                </span>
                <div class="grid grid-cols-2 sm:flex items-center gap-2 w-full sm:w-auto">
                    <button
                        @click="triggerExport('excel')"
                        type="button"
                        class="w-full sm:w-auto justify-center px-4 py-2.5 sm:py-2 rounded-full border border-slate-200 hover:bg-[#F4F6EE] text-[#1B3800] font-sans text-xs font-bold inline-flex items-center gap-1.5 transition-colors cursor-pointer"
                    >
                        <iconify-icon icon="lucide:file-spreadsheet" width="14" height="14" class="block"></iconify-icon>
                        <span>Ekspor Excel</span>
                    </button>
                    <button
                        @click="triggerExport('pdf')"
                        type="button"
                        class="w-full sm:w-auto justify-center px-4 py-2.5 sm:py-2 rounded-full bg-[#1B3800] hover:bg-[#274f02] text-white font-sans text-xs font-bold inline-flex items-center gap-1.5 transition-colors cursor-pointer"
                    >
                        <iconify-icon icon="lucide:file-text" width="14" height="14" class="block"></iconify-icon>
                        <span>Ekspor PDF</span>
                    </button>
                </div>
            </div>
        </div>

        @if ($errors->any())
            <div class="p-3.5 rounded-2xl bg-red-50 border border-red-200 text-xs font-semibold text-red-700">
                {{ $errors->first() }}
            </div>
        @endif

        <div x-cloak x-show="errorMsg !== ''" class="p-3.5 rounded-2xl bg-red-50 border border-red-200 text-xs font-semibold text-red-700" x-text="errorMsg"></div>

        {{-- 4 Kartu Ringkasan Operasional --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="rounded-2xl bg-[#1B3800] p-5 text-white">
                <span class="font-body text-xs text-slate-200">Total Booking</span>
                <p class="mt-2 font-sans text-2xl font-extrabold text-[#94DD22]" x-text="formatNumber(summary.booking)">
                    {{ number_format((int) $summary['booking'], 0, ',', '.') }}
                </p>
                <p class="mt-1 font-body text-[11px] text-slate-200/90" x-text="`Kehadiran: ${formatPercent(summary.attendance_rate)}`">
                    Kehadiran: {{ number_format((float) $summary['attendance_rate'], 1, ',', '.') }}%
                </p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <span class="font-body text-xs text-slate-500">Total Check-in</span>
                <p class="mt-2 font-sans text-2xl font-extrabold text-emerald-700" x-text="formatNumber(summary.checkin)">
                    {{ number_format((int) $summary['checkin'], 0, ',', '.') }}
                </p>
                <p class="mt-1 font-body text-[11px] text-slate-400">Tamu hadir di lokasi</p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <span class="font-body text-xs text-slate-500">Total Check-out</span>
                <p class="mt-2 font-sans text-2xl font-extrabold text-[#1B3800]" x-text="formatNumber(summary.checkout)">
                    {{ number_format((int) $summary['checkout'], 0, ',', '.') }}
                </p>
                <p class="mt-1 font-body text-[11px] text-slate-400">Sesi kunjungan selesai</p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <span class="font-body text-xs text-slate-500">Total No Show</span>
                <p class="mt-2 font-sans text-2xl font-extrabold text-red-600" x-text="formatNumber(summary.no_show)">
                    {{ number_format((int) $summary['no_show'], 0, ',', '.') }}
                </p>
                <p class="mt-1 font-body text-[11px] text-slate-400">Tidak hadir sesuai jadwal</p>
            </div>
        </div>

        {{-- Filter Card --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-4 grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
            <div class="sm:col-span-3">
                <label class="block font-sans text-[11px] font-bold text-[#1B3800] mb-1.5">Tanggal Mulai</label>
                <input
                    x-model="dateStart"
                    :max="dateEnd || ''"
                    @change="errorMsg = ''"
                    type="date"
                    aria-label="Tanggal Mulai"
                    class="w-full px-3.5 py-2 rounded-full bg-[#F4F6EE] text-xs text-[#333333] focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                >
            </div>
            <div class="sm:col-span-3">
                <label class="block font-sans text-[11px] font-bold text-[#1B3800] mb-1.5">Tanggal Berakhir</label>
                <input
                    x-model="dateEnd"
                    :min="dateStart || ''"
                    @change="errorMsg = ''"
                    type="date"
                    aria-label="Tanggal Berakhir"
                    class="w-full px-3.5 py-2 rounded-full bg-[#F4F6EE] text-xs text-[#333333] focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                >
            </div>
            <div class="sm:col-span-5">
                <label class="block font-sans text-[11px] font-bold text-[#1B3800] mb-1.5">Cari Ruangan</label>
                <input
                    x-model="search"
                    type="search"
                    placeholder="Cari nama atau jenis ruangan..."
                    class="w-full px-4 py-2 rounded-full bg-[#F4F6EE] text-xs text-[#333333] placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                >
            </div>
            <div class="sm:col-span-1">
                <button
                    @click="resetFilters()"
                    type="button"
                    class="w-full px-3 py-2 rounded-full border border-slate-200 hover:bg-[#F4F6EE] font-sans text-xs font-bold text-slate-600 transition-colors cursor-pointer"
                >
                    Reset
                </button>
            </div>
        </div>

        <div x-cloak x-show="dateRangeError !== ''" class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-xs font-semibold text-red-700" x-text="dateRangeError"></div>

        {{-- Tabel Penggunaan Ruangan --}}
        <div class="rounded-2xl border border-slate-200 bg-white overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[700px]">
                <thead>
                    <tr class="bg-[#F4F6EE] text-[#1B3800] font-sans text-xs font-bold">
                        <th class="py-3.5 px-6">Ruangan</th>
                        <th class="py-3.5 px-4 text-right">Total Booking</th>
                        <th class="py-3.5 px-4 text-right">Check-in</th>
                        <th class="py-3.5 px-4 text-right">Check-out</th>
                        <th class="py-3.5 px-4 text-right">No Show</th>
                        <th class="py-3.5 px-6 text-right">Kehadiran</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 font-body text-xs">
                    <template x-for="row in filtered" :key="row.room_id">
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-4 px-6">
                                <p class="font-sans text-sm font-bold text-[#1B3800]" x-text="row.room"></p>
                                <span class="inline-block mt-0.5 px-2 py-0.5 rounded-full bg-[#F4F6EE] text-[#1B3800] font-sans text-[10px] font-bold" x-text="row.type_label"></span>
                            </td>
                            <td class="py-4 px-4 text-right font-mono font-bold text-[#1B3800]" x-text="formatNumber(row.booking)"></td>
                            <td class="py-4 px-4 text-right font-mono font-bold text-emerald-700" x-text="formatNumber(row.checkin)"></td>
                            <td class="py-4 px-4 text-right font-mono font-semibold text-slate-600" x-text="formatNumber(row.checkout)"></td>
                            <td class="py-4 px-4 text-right font-mono font-bold text-red-600" x-text="formatNumber(row.no_show)"></td>
                            <td class="py-4 px-6 text-right font-mono font-semibold text-[#1B3800]" x-text="formatPercent(row.attendance_rate)"></td>
                        </tr>
                    </template>

                    <tr x-cloak x-show="filtered.length > 0" class="bg-[#D7F59E]/55 font-sans text-xs font-extrabold text-[#1B3800]">
                        <td class="py-3.5 px-6" x-text="`Total (${filtered.length} Ruangan)`"></td>
                        <td class="py-3.5 px-4 text-right font-mono" x-text="formatNumber(summary.booking)"></td>
                        <td class="py-3.5 px-4 text-right font-mono text-emerald-800" x-text="formatNumber(summary.checkin)"></td>
                        <td class="py-3.5 px-4 text-right font-mono" x-text="formatNumber(summary.checkout)"></td>
                        <td class="py-3.5 px-4 text-right font-mono text-red-700" x-text="formatNumber(summary.no_show)"></td>
                        <td class="py-3.5 px-6 text-right font-mono" x-text="formatPercent(summary.attendance_rate)"></td>
                    </tr>

                    <tr x-cloak x-show="filtered.length === 0">
                        <td colspan="6" class="py-10 px-6 text-center text-slate-400">
                            <span x-text="masterRooms.length === 0 ? 'Belum ada data ruangan operasional di database.' : 'Tidak ada data ruangan yang cocok dengan filter.'"></span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        function ownerOperationalReport() {
            return {
                dateStart: '',
                dateEnd: '',
                search: '',
                errorMsg: '',
                masterRooms: [],
                bookingEvents: [],
                exportPdfUrl: '',
                exportExcelUrl: '',
                init() {
                    const el = document.getElementById('owner-operational-config');
                    if (el) {
                        const cfg = JSON.parse(el.textContent || '{}');
                        this.masterRooms = Array.isArray(cfg.masterRooms) ? cfg.masterRooms : [];
                        this.bookingEvents = Array.isArray(cfg.bookingEvents) ? cfg.bookingEvents : [];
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
                formatPercent(n) {
                    return `${new Intl.NumberFormat('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 1 }).format(Number(n) || 0)}%`;
                },
                resetFilters() {
                    this.search = '';
                    this.dateStart = '';
                    this.dateEnd = '';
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
                            attendance_rate: 0.0,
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

                    const rows = Array.from(byId.values()).map((r) => ({
                        ...r,
                        attendance_rate: r.booking > 0 ? Math.round((r.checkin / r.booking) * 1000) / 10 : 0.0,
                    }));

                    rows.sort((a, b) => {
                        if (b.booking !== a.booking) return b.booking - a.booking;
                        return a.room.localeCompare(b.room, 'id');
                    });

                    return rows;
                },
                get summary() {
                    const totals = this.filtered.reduce((acc, r) => {
                        acc.booking += r.booking;
                        acc.checkin += r.checkin;
                        acc.checkout += r.checkout;
                        acc.no_show += r.no_show;
                        return acc;
                    }, { booking: 0, checkin: 0, checkout: 0, no_show: 0 });

                    return {
                        ...totals,
                        attendance_rate: totals.booking > 0 ? Math.round((totals.checkin / totals.booking) * 1000) / 10 : 0.0,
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
