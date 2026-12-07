@extends('layouts.owner')

@php
    $roomReports = $roomReports ?? [
        ['room' => 'Private Room — Saga',        'booking' => 64,  'checkin' => 61,  'checkout' => 60,  'no_show' => 3, 'date' => '2026-12-01'],
        ['room' => 'Private Room — Gede',        'booking' => 48,  'checkin' => 46,  'checkout' => 46,  'no_show' => 2, 'date' => '2026-12-01'],
        ['room' => 'Dedicated Corner (8 Kursi)', 'booking' => 182, 'checkin' => 176, 'checkout' => 174, 'no_show' => 6, 'date' => '2026-12-01'],
        ['room' => 'Hot Desk — Loft Area',       'booking' => 230, 'checkin' => 221, 'checkout' => 220, 'no_show' => 9, 'date' => '2026-12-01'],
    ];
@endphp

@section('title', 'Laporan Operasional Penggunaan Ruangan — Pangrango Space')

@section('content')
    <div x-data="ownerOperationalReport()" class="space-y-6">

        {{-- Header & Tombol Ekspor --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200/80">
            <div>
                <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">Laporan Operasional Penggunaan Ruangan</h1>
                <p class="mt-0.5 font-body text-xs text-slate-500">Rekap total booking, check-in, check-out, dan no show per ruangan</p>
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
                    <template x-for="row in filtered" :key="row.room">
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-4 px-6 font-sans text-sm font-bold text-[#1B3800]" x-text="row.room"></td>
                            <td class="py-4 px-4 font-mono font-bold text-[#1B3800]" x-text="row.booking"></td>
                            <td class="py-4 px-4 font-mono font-bold text-emerald-700" x-text="row.checkin"></td>
                            <td class="py-4 px-4 font-mono font-semibold text-slate-600" x-text="row.checkout"></td>
                            <td class="py-4 px-6 font-mono font-bold text-red-600" x-text="row.no_show"></td>
                        </tr>
                    </template>

                    <tr x-cloak x-show="filtered.length === 0">
                        <td colspan="5" class="py-10 px-6 text-center text-slate-400">Tidak ada data ruangan yang cocok dengan filter.</td>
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
                rows: @js($roomReports),
                get filtered() {
                    const q = this.search.trim().toLowerCase();
                    return this.rows.filter((r) =>
                        (!q || r.room.toLowerCase().includes(q)) &&
                        (!this.dateStart || r.date >= this.dateStart) &&
                        (!this.dateEnd || r.date <= this.dateEnd)
                    );
                },
                exportCsv() {
                    const data = [
                        ['Ruangan', 'Total Booking', 'Check-in', 'Check-out', 'No Show'],
                        ...this.filtered.map((r) => [r.room, r.booking, r.checkin, r.checkout, r.no_show]),
                    ];
                    const blob = new Blob([data.map((r) => r.join(',')).join('\n')], { type: 'text/csv;charset=utf-8;' });
                    const a = document.createElement('a');
                    a.href = URL.createObjectURL(blob);
                    a.download = 'laporan-operasional-ruangan.csv';
                    a.click();
                },
            };
        }
    </script>
@endsection
