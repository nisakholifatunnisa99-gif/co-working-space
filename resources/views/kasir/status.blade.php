@extends('layouts.kasir')

@php
    $menuOrders = $menuOrders ?? [
        [
            'code'     => 'TRX-9045',
            'time'     => '11:18 WIB',
            'date'     => '2026-12-01',
            'customer' => 'Dina Aulia',
            'location' => 'Corner #3',
            'items'    => '2x Kopi Susu Gula Aren (Less Sugar), 1x Butter Croissant',
            'status'   => 'Sedang Disiapkan',
        ],
        [
            'code'     => 'TRX-9046',
            'time'     => '11:24 WIB',
            'date'     => '2026-12-01',
            'customer' => 'Fajar Nugroho',
            'location' => 'Loft #4',
            'items'    => '1x Pangrango Pour Over (Hot), 1x Truffle Fries',
            'status'   => 'Sedang Disiapkan',
        ],
    ];

    $roomOrders = $roomOrders ?? [
        [
            'code'     => 'PGW-2056',
            'time'     => '10:00 – 18:00 WIB',
            'date'     => '2026-12-01',
            'customer' => 'Dina Aulia',
            'room'     => 'Dedicated Desk — Corner #3',
            'guests'   => '1 Tamu',
            'status'   => 'Menunggu',
        ],
        [
            'code'     => 'PGW-2057',
            'time'     => '11:00 – 14:00 WIB',
            'date'     => '2026-12-01',
            'customer' => 'Raka Pratama',
            'room'     => 'Private Room — Saga',
            'guests'   => '6 Tamu',
            'status'   => 'Menunggu',
        ],
        [
            'code'     => 'PGW-2058',
            'time'     => '13:00 – 16:00 WIB',
            'date'     => '2026-12-01',
            'customer' => 'Clara Sinta',
            'room'     => 'Chill Corner — Sofa #2',
            'guests'   => '3 Tamu',
            'status'   => 'Menunggu',
        ],
    ];

    $initialTab = request('tab', 'menu') === 'ruangan' ? 'ruangan' : 'menu';
@endphp

@section('title', 'Perubahan Status Transaksi — Pangrango Space')

@section('content')
    <div x-data="kasirStatus()" class="space-y-6">

        {{-- Header --}}
        <div class="pb-4 border-b border-slate-200/80 space-y-3">
            <div>
                <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">Perubahan Status Transaksi</h1>
                <p class="mt-0.5 font-body text-xs text-slate-500">
                    Perbarui status penyajian pesanan menu serta status kedatangan tamu ruangan (Check-in, Check-out, No Show)
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <span class="px-3 py-1 rounded-full bg-orange-100 text-orange-700 font-sans text-[11px] font-bold" x-text="`${preparingCount} Menu Disiapkan`"></span>
                <span class="px-3 py-1 rounded-full bg-[#D7F59E] text-[#1B3800] font-sans text-[11px] font-bold" x-text="`${waitingRoomsCount} Ruangan Menunggu`"></span>
            </div>
        </div>

        {{-- Toolbar Filter & Tab --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-3.5 flex flex-col lg:flex-row lg:items-center gap-3">
            <div class="grid grid-cols-2 lg:inline-flex items-center p-1 rounded-full bg-[#F4F6EE] border border-slate-200/70 w-full lg:w-auto">
                <button
                    @click="activeTab = 'menu'"
                    :class="activeTab === 'menu' ? 'bg-[#1B3800] text-white' : 'text-[#1B3800] hover:bg-white/70'"
                    type="button"
                    class="w-full lg:w-auto text-center px-4 py-1.5 rounded-full font-sans text-xs font-bold transition-colors cursor-pointer"
                >
                    Transaksi Menu
                </button>
                <button
                    @click="activeTab = 'ruangan'"
                    :class="activeTab === 'ruangan' ? 'bg-[#1B3800] text-white' : 'text-[#1B3800] hover:bg-white/70'"
                    type="button"
                    class="w-full lg:w-auto text-center px-4 py-1.5 rounded-full font-sans text-xs font-bold transition-colors cursor-pointer"
                >
                    Transaksi Ruangan
                </button>
            </div>

            <div class="relative w-full lg:flex-1">
                <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">
                    <iconify-icon icon="lucide:search" width="15" height="15" class="block"></iconify-icon>
                </span>
                <input
                    x-model="search"
                    type="search"
                    placeholder="Cari kode, nama pelanggan..."
                    class="w-full pl-9 pr-4 py-2 rounded-full bg-[#F4F6EE] text-xs text-[#333333] placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                >
            </div>

            <div class="grid grid-cols-[1fr_auto_1fr] lg:flex items-center gap-2 w-full lg:w-auto shrink-0">
                <input x-model="dateStart" type="date" aria-label="Tanggal Mulai" class="w-full lg:w-auto min-w-0 px-3 lg:px-3.5 py-2 rounded-full bg-[#F4F6EE] text-xs text-[#333333]">
                <span class="font-body text-xs text-slate-400">s/d</span>
                <input x-model="dateEnd" type="date" aria-label="Tanggal Akhir" class="w-full lg:w-auto min-w-0 px-3 lg:px-3.5 py-2 rounded-full bg-[#F4F6EE] text-xs text-[#333333]">
            </div>
        </div>

        {{-- TAB 1: Status Penyajian Pesanan Menu --}}
        <div x-show="activeTab === 'menu'" class="space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <h2 class="font-sans text-lg font-extrabold text-[#1B3800]">Status Penyajian Pesanan Menu</h2>
                <span class="font-body text-xs text-slate-500">Klik tombol untuk menandai pesanan telah disajikan ke pelanggan</span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <template x-for="order in filteredMenus" :key="order.code">
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 flex flex-col justify-between gap-4">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="font-mono text-[11px] font-semibold text-slate-500" x-text="`${order.code} · ${order.time}`"></p>
                                <h3 class="mt-1 font-sans text-base font-extrabold text-[#1B3800]" x-text="`${order.customer} — ${order.location}`"></h3>
                            </div>
                            <span
                                :class="order.status === 'Sedang Disiapkan' ? 'bg-orange-100 text-orange-700' : 'bg-[#D7F59E] text-[#1B3800]'"
                                class="px-3 py-1 rounded-full text-[11px] font-bold shrink-0"
                                x-text="order.status"
                            ></span>
                        </div>

                        <p class="font-body text-xs text-slate-600" x-text="order.items"></p>

                        <div class="flex justify-end">
                            <button
                                x-show="order.status === 'Sedang Disiapkan'"
                                @click="markServed(order.code)"
                                type="button"
                                class="px-5 py-2 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans text-xs font-extrabold transition-colors cursor-pointer"
                            >
                                Tandai Telah Disajikan
                            </button>
                            <span
                                x-show="order.status !== 'Sedang Disiapkan'"
                                class="inline-flex items-center gap-1.5 font-sans text-xs font-bold text-[#1B3800]"
                            >
                                <iconify-icon icon="lucide:check-circle-2" width="15" height="15" class="text-emerald-600"></iconify-icon>
                                Selesai Disajikan
                            </span>
                        </div>
                    </div>
                </template>
            </div>

            <div x-cloak x-show="filteredMenus.length === 0" class="rounded-2xl border border-dashed border-slate-300 bg-[#F4F6EE]/50 p-10 text-center font-body text-xs text-slate-500">
                Tidak ada pesanan menu yang cocok dengan filter.
            </div>
        </div>

        {{-- TAB 2: Status Kedatangan Tamu Ruangan --}}
        <div x-cloak x-show="activeTab === 'ruangan'" class="space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <h2 class="font-sans text-lg font-extrabold text-[#1B3800]">Status Kedatangan Tamu Ruangan</h2>
                <span class="font-body text-xs text-slate-500">Perbarui status Check-in, Check-out, atau No Show tamu ruangan</span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <template x-for="room in filteredRooms" :key="room.code">
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 flex flex-col justify-between gap-4">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="font-mono text-[11px] font-semibold text-slate-500" x-text="`${room.code} · ${room.time}`"></p>
                                <h3 class="mt-1 font-sans text-base font-extrabold text-[#1B3800]" x-text="`${room.customer} — ${room.room}`"></h3>
                            </div>
                            <span
                                :class="{
                                    'bg-[#D7F59E] text-[#1B3800]': room.status === 'Menunggu',
                                    'bg-emerald-100 text-emerald-800': room.status === 'Check-in',
                                    'bg-slate-100 text-slate-700': room.status === 'Check-out',
                                    'bg-red-100 text-red-700': room.status === 'No Show'
                                }"
                                class="px-3 py-1 rounded-full text-[11px] font-bold shrink-0"
                                x-text="room.status"
                            ></span>
                        </div>

                        <p class="font-body text-xs text-slate-600" x-text="`Kapasitas: ${room.guests}`"></p>

                        <div class="flex flex-wrap items-center justify-end gap-2">
                            <button
                                @click="setRoomStatus(room.code, 'Check-in')"
                                :class="room.status === 'Check-in' ? 'ring-2 ring-[#1B3800]' : ''"
                                type="button"
                                class="px-4 py-1.5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans text-xs font-extrabold cursor-pointer"
                            >
                                Check-in
                            </button>
                            <button
                                @click="setRoomStatus(room.code, 'Check-out')"
                                :class="room.status === 'Check-out' ? 'ring-2 ring-[#1B3800]' : ''"
                                type="button"
                                class="px-4 py-1.5 rounded-full border border-slate-200 hover:bg-[#F4F6EE] text-[#1B3800] font-sans text-xs font-bold cursor-pointer"
                            >
                                Check-out
                            </button>
                            <button
                                @click="setRoomStatus(room.code, 'No Show')"
                                :class="room.status === 'No Show' ? 'ring-2 ring-red-600' : ''"
                                type="button"
                                class="px-4 py-1.5 rounded-full border border-red-200 hover:bg-red-50 text-red-600 font-sans text-xs font-bold cursor-pointer"
                            >
                                No Show
                            </button>
                        </div>
                    </div>
                </template>
            </div>

            <div x-cloak x-show="filteredRooms.length === 0" class="rounded-2xl border border-dashed border-slate-300 bg-[#F4F6EE]/50 p-10 text-center font-body text-xs text-slate-500">
                Tidak ada booking ruangan yang cocok dengan filter.
            </div>
        </div>
    </div>

    <script>
        function kasirStatus() {
            return {
                activeTab: @js($initialTab),
                search: '',
                dateStart: '',
                dateEnd: '',
                menuOrders: @js($menuOrders),
                roomOrders: @js($roomOrders),
                get preparingCount() {
                    return this.menuOrders.filter((m) => m.status === 'Sedang Disiapkan').length;
                },
                get waitingRoomsCount() {
                    return this.roomOrders.filter((r) => r.status === 'Menunggu').length;
                },
                get filteredMenus() {
                    const q = this.search.trim().toLowerCase();
                    return this.menuOrders.filter((m) =>
                        (!q || `${m.code} ${m.customer} ${m.location} ${m.items}`.toLowerCase().includes(q)) &&
                        (!this.dateStart || m.date >= this.dateStart) &&
                        (!this.dateEnd || m.date <= this.dateEnd)
                    );
                },
                get filteredRooms() {
                    const q = this.search.trim().toLowerCase();
                    return this.roomOrders.filter((r) =>
                        (!q || `${r.code} ${r.customer} ${r.room}`.toLowerCase().includes(q)) &&
                        (!this.dateStart || r.date >= this.dateStart) &&
                        (!this.dateEnd || r.date <= this.dateEnd)
                    );
                },
                markServed(code) {
                    const target = this.menuOrders.find((m) => m.code === code);
                    if (target) target.status = 'Telah Disajikan';
                },
                setRoomStatus(code, status) {
                    const target = this.roomOrders.find((r) => r.code === code);
                    if (target) target.status = status;
                },
            };
        }
    </script>
@endsection
