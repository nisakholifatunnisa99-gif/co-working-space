@extends('layouts.owner')

@php
    $rooms = $rooms ?? [];
    $events = $events ?? [];
    $operationalConfig = [
        'rooms'  => $rooms,
        'events' => $events,
    ];
@endphp

@section('title', 'Laporan Operasional Penggunaan Ruangan — Pangrango Space')

@section('content')
    <script type="application/json" id="owner-operational-config">@json($operationalConfig)</script>

    <div
        x-data="{
            dateStart: '',
            dateEnd: '',
            search: '',
            rooms: [],
            events: [],
            init() {
                const el = document.getElementById('owner-operational-config');
                if (el) {
                    const cfg = JSON.parse(el.textContent || '{}');
                    this.rooms = Array.isArray(cfg.rooms) ? cfg.rooms : [];
                    this.events = Array.isArray(cfg.events) ? cfg.events : [];
                }
            },
            get aggregatedRows() {
                const map = new Map();
                for (const r of this.rooms) {
                    map.set(Number(r.id), {
                        room_id: Number(r.id),
                        room: r.name,
                        booking: 0,
                        checkin: 0,
                        checkout: 0,
                        no_show: 0
                    });
                }
                for (const ev of this.events) {
                    if (this.dateStart && ev.date && ev.date < this.dateStart) continue;
                    if (this.dateEnd && ev.date && ev.date > this.dateEnd) continue;
                    const key = Number(ev.room_id);
                    if (!map.has(key)) {
                        map.set(key, {
                            room_id: key,
                            room: ev.room,
                            booking: 0,
                            checkin: 0,
                            checkout: 0,
                            no_show: 0
                        });
                    }
                    const row = map.get(key);
                    row.booking++;
                    if (ev.is_checkin) row.checkin++;
                    if (ev.is_checkout) row.checkout++;
                    if (ev.is_no_show) row.no_show++;
                }
                return Array.from(map.values());
            },
            get filtered() {
                const q = this.search.trim().toLowerCase();
                return this.aggregatedRows.filter((r) => !q || r.room.toLowerCase().includes(q));
            },
            exportCsv() {
                const dq = String.fromCharCode(34);
                const data = [
                    ['Ruangan', 'Total Booking', 'Check-in', 'Check-out', 'No Show'],
                    ...this.filtered.map((r) => [r.room, r.booking, r.checkin, r.checkout, r.no_show])
                ];
                const blob = new Blob([data.map((r) => r.map((c) => dq + String(c).split(dq).join(dq + dq) + dq).join(',')).join('\n')], { type: 'text/csv;charset=utf-8;' });
                const a = document.createElement('a');
                a.href = URL.createObjectURL(blob);
                a.download = 'laporan-operasional-ruangan.csv';
                a.click();
            }
        }"
        class="space-y-6"
    >

        {{-- Header & Tombol Ekspor --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200/80">
            <div>
                <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">Laporan Operasional Penggunaan Ruangan</h1>
                <p class="mt-0.5 font-body text-xs text-slate-500">Rekap total booking, check-in, check-out, dan no show per ruangan dari database</p>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <button
                    @click="exportCsv()"
                    type="button"
                    class="px-4 py-2 rounded-full border border-slate-200 hover:bg-[#F4F6EE] text-[#1B3800] font-sans text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer"
                >
                    <iconify-icon icon="lucide:file-spreadsheet" width="14" height="14" class="block"></iconify-icon>
                    <span>Ekspor Excel</span>
                </button>
                <button
                    @click="window.print()"
                    type="button"
                    class="px-4 py-2 rounded-full bg-[#1B3800] hover:bg-[#274f02] text-white font-sans text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer"
                >
                    <iconify-icon icon="lucide:file-text" width="14" height="14" class="block"></iconify-icon>
                    <span>Ekspor PDF</span>
                </button>
            </div>
        </div>

        {{-- Filter Card --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-4 grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
            <div class="sm:col-span-3">
                <label class="block font-sans text-[11px] font-bold text-[#1B3800] mb-1.5">Tanggal Mulai</label>
                <input x-model="dateStart" type="date" class="w-full px-3.5 py-2 rounded-full bg-[#F4F6EE] text-xs text-[#333333]">
            </div>
            <div class="sm:col-span-3">
                <label class="block font-sans text-[11px] font-bold text-[#1B3800] mb-1.5">Tanggal Berakhir</label>
                <input x-model="dateEnd" type="date" class="w-full px-3.5 py-2 rounded-full bg-[#F4F6EE] text-xs text-[#333333]">
            </div>
            <div class="sm:col-span-6">
                <label class="block font-sans text-[11px] font-bold text-[#1B3800] mb-1.5">Cari Ruangan</label>
                <input
                    x-model="search"
                    type="search"
                    placeholder="Cari nama ruangan..."
                    class="w-full px-4 py-2 rounded-full bg-[#F4F6EE] text-xs text-[#333333] placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                >
            </div>
        </div>

        {{-- Tabel Penggunaan Ruangan --}}
        <div class="rounded-2xl border border-slate-200 bg-white overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[640px]">
                <thead>
                    <tr class="bg-[#F4F6EE] text-[#1B3800] font-sans text-xs font-bold">
                        <th class="py-3.5 px-6">Ruangan</th>
                        <th class="py-3.5 px-4">Total Booking</th>
                        <th class="py-3.5 px-4">Check-in</th>
                        <th class="py-3.5 px-4">Check-out</th>
                        <th class="py-3.5 px-6">No Show</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 font-body text-xs">
                    <template x-for="row in filtered" :key="row.room_id">
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-4 px-6 font-sans text-sm font-bold text-[#1B3800]" x-text="row.room"></td>
                            <td class="py-4 px-4 font-mono font-bold text-[#1B3800]" x-text="row.booking"></td>
                            <td class="py-4 px-4 font-mono font-bold text-emerald-700" x-text="row.checkin"></td>
                            <td class="py-4 px-4 font-mono font-semibold text-slate-600" x-text="row.checkout"></td>
                            <td class="py-4 px-6 font-mono font-bold text-red-600" x-text="row.no_show"></td>
                        </tr>
                    </template>

                    <tr x-cloak x-show="filtered.length === 0">
                        <td colspan="5" class="py-10 px-6 text-center text-slate-400">
                            <span x-show="rooms.length === 0">Belum ada data ruangan di database.</span>
                            <span x-show="rooms.length > 0">Tidak ada data ruangan yang cocok dengan filter.</span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
@endsection
