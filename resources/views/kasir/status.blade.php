@extends(app(\App\Services\RolePermissionService::class)->layoutForUser(auth()->user(), 'layouts.kasir'))

@php
    $menuOrders = $menuOrders ?? [];
    $roomOrders = $roomOrders ?? [];
    $initialTab = $initialTab ?? (request('tab', 'menu') === 'ruangan' ? 'ruangan' : 'menu');
    $permService = app(\App\Services\RolePermissionService::class);
    $userRole = (string) (auth()->user()?->peran ?? \App\Models\Pengguna::PERAN_KASIR);
    $canUpdateStatus = $permService->hasPermission($userRole, 'perubahan_status_transaksi', 'U');

    $statusPayload = [
        'initialTab' => $initialTab,
        'menuOrders' => $menuOrders,
        'roomOrders' => $roomOrders,
    ];
@endphp

@section('title', 'Perubahan Status Transaksi — Pangrango Space')

@section('content')
    <script type="application/json" id="kasir-status-data">@json($statusPayload)</script>

    <div
        x-data="{
            activeTab: 'menu',
            viewMode: 'table',
            search: '',
            dateStart: '',
            dateEnd: '',
            menuOrders: [],
            roomOrders: [],
            loadingMap: {},
            errorMessage: '',
            toastMessage: '',
            toastTimer: null,
            init() {
                const el = document.getElementById('kasir-status-data');
                if (el) {
                    const data = JSON.parse(el.textContent || '{}');
                    this.activeTab = data.initialTab === 'ruangan' ? 'ruangan' : 'menu';
                    this.menuOrders = Array.isArray(data.menuOrders) ? data.menuOrders : [];
                    this.roomOrders = Array.isArray(data.roomOrders) ? data.roomOrders : [];
                }
            },
            get preparingCount() {
                return this.menuOrders.filter((m) => m.status_key === 'disiapkan' || m.status === 'Disiapkan').length;
            },
            get waitingRoomsCount() {
                return this.roomOrders.filter((r) => r.status_key === 'booked' || r.status === 'Booked').length;
            },
            get dateRangeError() {
                if (this.dateStart && this.dateEnd && this.dateEnd < this.dateStart) {
                    return 'Tanggal akhir tidak boleh lebih awal dari tanggal mulai.';
                }
                return '';
            },
            get filteredMenus() {
                if (this.dateRangeError !== '') return [];
                const q = this.search.trim().toLowerCase();
                return this.menuOrders.filter((m) =>
                    (!q || `${m.order_number || ''} ${m.code} ${m.customer} ${m.location} ${m.items}`.toLowerCase().includes(q)) &&
                    (!this.dateStart || m.date >= this.dateStart) &&
                    (!this.dateEnd || m.date <= this.dateEnd)
                );
            },
            get filteredRooms() {
                if (this.dateRangeError !== '') return [];
                const q = this.search.trim().toLowerCase();
                return this.roomOrders.filter((r) =>
                    (!q || `${r.order_number || ''} ${r.code} ${r.customer} ${r.room}`.toLowerCase().includes(q)) &&
                    (!this.dateStart || r.date >= this.dateStart) &&
                    (!this.dateEnd || r.date <= this.dateEnd)
                );
            },
            showToast(msg) {
                this.toastMessage = msg;
                clearTimeout(this.toastTimer);
                this.toastTimer = setTimeout(() => { this.toastMessage = ''; }, 3500);
            },
            isMenuLoading(id) {
                return Boolean(this.loadingMap['menu-' + id]);
            },
            isRoomLoading(id) {
                return Boolean(this.loadingMap['room-' + id]);
            },
            syncSidebarBadge(count) {
                const badge = document.querySelector('[data-pending-status-badge]');
                if (!badge) return;
                const val = Number(count) || 0;
                if (val > 0) {
                    badge.textContent = String(val);
                    badge.classList.remove('hidden');
                    badge.classList.add('inline-flex');
                } else {
                    badge.textContent = '';
                    badge.classList.remove('inline-flex');
                    badge.classList.add('hidden');
                }
            },
            async updateMenuStatus(order, nextStatus) {
                const key = `menu-${order.id}`;
                if (this.loadingMap[key] || !order.update_url) return;

                this.loadingMap[key] = true;
                this.errorMessage = '';

                try {
                    const token = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
                    const response = await fetch(order.update_url, {
                        method: 'PATCH',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': token,
                        },
                        body: JSON.stringify({ status: nextStatus }),
                    });

                    const payload = await response.json().catch(() => ({}));
                    if (!response.ok || !payload.ok) {
                        this.errorMessage = payload.message || 'Gagal memperbarui status pesanan menu.';
                        return;
                    }

                    order.status = payload.status;
                    if (payload.status_key) order.status_key = payload.status_key;
                    if (typeof payload.pending_status_badge !== 'undefined') {
                        this.syncSidebarBadge(payload.pending_status_badge);
                    }
                    this.showToast(payload.message || `Status ${order.code} diperbarui.`);
                } catch (e) {
                    this.errorMessage = 'Terjadi gangguan koneksi saat menyimpan perubahan status menu.';
                } finally {
                    this.loadingMap[key] = false;
                }
            },
            async setRoomStatus(room, action) {
                const key = `room-${room.id}`;
                if (this.loadingMap[key] || !room.update_url) return;

                this.loadingMap[key] = true;
                this.errorMessage = '';

                try {
                    const token = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
                    const response = await fetch(room.update_url, {
                        method: 'PATCH',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': token,
                        },
                        body: JSON.stringify({ action }),
                    });

                    const payload = await response.json().catch(() => ({}));
                    if (!response.ok || !payload.ok) {
                        this.errorMessage = payload.message || 'Gagal memperbarui status tamu ruangan.';
                        return;
                    }

                    room.status = payload.status;
                    if (payload.status_key) room.status_key = payload.status_key;
                    if (payload.checkin_time) room.checkin_time = payload.checkin_time;
                    if (payload.checkout_time) room.checkout_time = payload.checkout_time;
                    if (typeof payload.pending_status_badge !== 'undefined') {
                        this.syncSidebarBadge(payload.pending_status_badge);
                    }
                    this.showToast(payload.message || `Status ${room.code} diperbarui.`);
                } catch (e) {
                    this.errorMessage = 'Terjadi gangguan koneksi saat menyimpan perubahan status ruangan.';
                } finally {
                    this.loadingMap[key] = false;
                }
            }
        }"
        class="space-y-6"
    >

        {{-- Header --}}
        <div class="pb-4 border-b border-slate-200/80 space-y-3">
            <div>
                <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">Perubahan Status Transaksi</h1>
                <p class="mt-0.5 font-body text-xs text-slate-500">
                    Perbarui status penyajian pesanan menu serta status kedatangan tamu ruangan (Check-in, Check-out, No Show) langsung ke database
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <span class="px-3 py-1 rounded-full bg-orange-100 text-orange-700 font-sans text-[11px] font-bold" x-text="`${preparingCount} Menu Disiapkan`"></span>
                <span class="px-3 py-1 rounded-full bg-[#94DD22]/40 text-[#1B3800] font-sans text-[11px] font-bold" x-text="`${waitingRoomsCount} Ruangan Booked`"></span>
            </div>
        </div>

        {{-- Error Banner --}}
        <div x-cloak x-show="errorMessage !== ''" class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-xs font-semibold text-red-700 flex items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <iconify-icon icon="lucide:alert-circle" width="16" height="16" class="shrink-0"></iconify-icon>
                <span x-text="errorMessage"></span>
            </div>
            <button @click="errorMessage = ''" type="button" class="text-red-500 hover:text-red-800 cursor-pointer">
                <iconify-icon icon="lucide:x" width="15" height="15" class="block"></iconify-icon>
            </button>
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
                <input x-model="dateStart" :max="dateEnd || ''" type="date" aria-label="Tanggal Mulai" class="w-full lg:w-auto min-w-0 px-3 lg:px-3.5 py-2 rounded-full bg-[#F4F6EE] text-xs text-[#333333]">
                <span class="font-body text-xs text-slate-400">s/d</span>
                <input x-model="dateEnd" :min="dateStart || ''" type="date" aria-label="Tanggal Akhir" class="w-full lg:w-auto min-w-0 px-3 lg:px-3.5 py-2 rounded-full bg-[#F4F6EE] text-xs text-[#333333]">
            </div>

            <div class="flex justify-end shrink-0">
                @include('partials.view-mode-toggle', ['model' => 'viewMode', 'label' => 'Tampilan status transaksi'])
            </div>
        </div>

        <div x-cloak x-show="dateRangeError !== ''" class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-xs font-semibold text-red-700" x-text="dateRangeError"></div>

        {{-- TAB 1: Status Penyajian Pesanan Menu (Tabel Rapi) --}}
        <div x-show="activeTab === 'menu'" class="space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <h2 class="font-sans text-lg font-extrabold text-[#1B3800]">Status Penyajian Pesanan Menu</h2>
                <span class="font-body text-xs text-slate-500">Klik tombol aksi untuk menyimpan perubahan status penyajian ke database</span>
            </div>

            <div x-show="viewMode === 'table'" class="rounded-2xl border border-slate-200 bg-white overflow-x-auto shadow-2xs">
                <table class="w-full text-left border-collapse min-w-[780px]">
                    <thead>
                        <tr class="bg-[#F4F6EE] text-[#1B3800] font-sans text-xs font-bold border-b border-slate-200/80">
                            <th class="py-3.5 px-5">Nomor Pesanan &amp; Waktu</th>
                            <th class="py-3.5 px-4">Pelanggan &amp; Lokasi</th>
                            <th class="py-3.5 px-4">Detail Pesanan</th>
                            <th class="py-3.5 px-4">Status</th>
                            <th class="py-3.5 px-5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-body text-xs">
                        <template x-for="order in filteredMenus" :key="order.id ?? order.code">
                            <tr class="hover:bg-[#F8FAF4]/80 transition-colors">
                                <td class="py-3.5 px-5 whitespace-nowrap align-middle">
                                    <p class="font-mono font-extrabold text-sm text-[#1B3800]" x-text="order.order_number || '-'"></p>
                                    <p class="font-mono text-[11px] text-slate-500" x-text="order.code"></p>
                                    <p class="text-[11px] text-slate-500 mt-0.5" x-text="order.time"></p>
                                </td>
                                <td class="py-3.5 px-4 align-middle">
                                    <p class="font-sans font-bold text-[#1B3800]" x-text="order.customer"></p>
                                    <p class="text-[11px] text-slate-500 mt-0.5" x-text="order.location"></p>
                                </td>
                                <td class="py-3.5 px-4 text-slate-600 align-middle max-w-xs" x-text="order.items"></td>
                                <td class="py-3.5 px-4 whitespace-nowrap align-middle">
                                    <span
                                        :class="(order.status_key === 'disiapkan' || order.status === 'Disiapkan') ? 'bg-orange-100 text-orange-700' : 'bg-[#D7F59E] text-[#1B3800]'"
                                        class="inline-flex px-3 py-1 rounded-full text-[11px] font-bold"
                                        x-text="order.status"
                                    ></span>
                                </td>
                                <td class="py-3.5 px-5 whitespace-nowrap text-right align-middle">
                                    @if ($canUpdateStatus)
                                        <div class="inline-flex items-center justify-end gap-2">
                                            <button
                                                x-show="order.status_key === 'disiapkan' || order.status === 'Disiapkan'"
                                                @click="updateMenuStatus(order, 'disajikan')"
                                                :disabled="isMenuLoading(order.id)"
                                                type="button"
                                                class="px-4 py-1.5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] disabled:opacity-50 text-[#1B3800] font-sans text-xs font-extrabold transition-colors cursor-pointer"
                                            >
                                                <span x-text="isMenuLoading(order.id) ? 'Menyimpan...' : 'Tandai Selesai (Telah Disajikan)'"></span>
                                            </button>

                                            <template x-if="order.status_key !== 'disiapkan' && order.status !== 'Disiapkan'">
                                                <div class="inline-flex items-center gap-2">
                                                    <span class="inline-flex items-center gap-1 font-sans text-[11px] font-bold text-emerald-700">
                                                        <iconify-icon icon="lucide:check-circle-2" width="14" height="14"></iconify-icon>
                                                        Selesai
                                                    </span>
                                                    <button
                                                        @click="updateMenuStatus(order, 'diproses')"
                                                        :disabled="isMenuLoading(order.id)"
                                                        type="button"
                                                        class="px-3 py-1 rounded-full border border-slate-200 hover:bg-[#F4F6EE] text-slate-600 font-sans text-[11px] font-semibold disabled:opacity-50 cursor-pointer"
                                                    >
                                                        Kembalikan
                                                    </button>
                                                </div>
                                            </template>
                                        </div>
                                    @else
                                        <span class="text-[11px] text-slate-400">Hanya Lihat</span>
                                    @endif
                                </td>
                            </tr>
                        </template>
                        <tr x-cloak x-show="filteredMenus.length === 0">
                            <td colspan="5" class="py-10 px-5 text-center text-slate-500">
                                Tidak ada pesanan menu yang cocok dengan filter.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            {{-- Mode Kartu Grid Menu --}}
            <div x-cloak x-show="viewMode === 'grid'" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                <template x-for="order in filteredMenus" :key="`card-m-${order.id ?? order.code}`">
                    <article class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 flex flex-col justify-between gap-3.5 hover:border-[#C3E69A] transition-colors shadow-2xs">
                        <div class="space-y-2">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <p class="font-mono text-sm font-extrabold text-[#1B3800]" x-text="order.order_number || '-'"></p>
                                    <p class="font-mono text-[11px] font-semibold text-slate-500" x-text="order.code"></p>
                                    <p class="text-[11px] text-slate-500 mt-0.5" x-text="order.time"></p>
                                </div>
                                <span
                                    :class="(order.status_key === 'disiapkan' || order.status === 'Disiapkan') ? 'bg-orange-100 text-orange-700' : 'bg-[#D7F59E] text-[#1B3800]'"
                                    class="inline-flex px-3 py-1 rounded-full text-[11px] font-bold shrink-0"
                                    x-text="order.status"
                                ></span>
                            </div>
                            <div>
                                <p class="font-sans text-sm font-extrabold text-[#1B3800]" x-text="order.customer"></p>
                                <p class="text-[11px] text-slate-500" x-text="order.location"></p>
                            </div>
                            <p class="rounded-xl bg-[#F4F6EE]/80 px-3 py-2 text-xs text-slate-700 leading-relaxed" x-text="order.items"></p>
                        </div>

                        <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                            @if ($canUpdateStatus)
                                <button
                                    x-show="order.status_key === 'disiapkan' || order.status === 'Disiapkan'"
                                    @click="updateMenuStatus(order, 'disajikan')"
                                    :disabled="isMenuLoading(order.id)"
                                    type="button"
                                    class="w-full py-2 px-4 rounded-full bg-[#94DD22] hover:bg-[#83CA10] disabled:opacity-50 text-[#1B3800] font-sans text-xs font-extrabold transition-all active:scale-95 cursor-pointer"
                                >
                                    <span x-text="isMenuLoading(order.id) ? 'Menyimpan...' : 'Tandai Selesai (Telah Disajikan)'"></span>
                                </button>
                                <template x-if="order.status_key !== 'disiapkan' && order.status !== 'Disiapkan'">
                                    <div class="w-full flex items-center justify-between gap-2">
                                        <span class="inline-flex items-center gap-1 font-sans text-[11px] font-bold text-emerald-700">
                                            <iconify-icon icon="lucide:check-circle-2" width="14" height="14"></iconify-icon>
                                            Selesai
                                        </span>
                                        <button
                                            @click="updateMenuStatus(order, 'diproses')"
                                            :disabled="isMenuLoading(order.id)"
                                            type="button"
                                            class="px-3.5 py-1.5 rounded-full border border-slate-200 hover:bg-[#F4F6EE] text-slate-600 font-sans text-[11px] font-semibold disabled:opacity-50 active:scale-95 cursor-pointer"
                                        >
                                            Kembalikan
                                        </button>
                                    </div>
                                </template>
                            @else
                                <span class="text-[11px] text-slate-400">Hanya Lihat</span>
                            @endif
                        </div>
                    </article>
                </template>
                <div x-cloak x-show="filteredMenus.length === 0" class="md:col-span-2 xl:col-span-3 rounded-2xl border border-dashed border-slate-200 bg-white py-10 px-5 text-center text-xs text-slate-500">
                    Tidak ada pesanan menu yang cocok dengan filter.
                </div>
            </div>
        </div>

        {{-- TAB 2: Status Kedatangan Tamu Ruangan (Tabel Rapi) --}}
        <div x-cloak x-show="activeTab === 'ruangan'" class="space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <h2 class="font-sans text-lg font-extrabold text-[#1B3800]">Status Kedatangan Tamu Ruangan</h2>
                <span class="font-body text-xs text-slate-500">Alur status: Booked &rarr; Check-in &rarr; Selesai (Check-out) / Selesai (No Show)</span>
            </div>

            <div x-show="viewMode === 'table'" class="rounded-2xl border border-slate-200 bg-white overflow-x-auto shadow-2xs">
                <table class="w-full text-left border-collapse min-w-[820px]">
                    <thead>
                        <tr class="bg-[#F4F6EE] text-[#1B3800] font-sans text-xs font-bold border-b border-slate-200/80">
                            <th class="py-3.5 px-5">Nomor Pesanan &amp; Waktu</th>
                            <th class="py-3.5 px-4">Pelanggan &amp; Ruangan</th>
                            <th class="py-3.5 px-4">Kapasitas &amp; Log</th>
                            <th class="py-3.5 px-4">Status</th>
                            <th class="py-3.5 px-5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-body text-xs">
                        <template x-for="room in filteredRooms" :key="room.id ?? room.code">
                            <tr class="hover:bg-[#F8FAF4]/80 transition-colors">
                                <td class="py-3.5 px-5 whitespace-nowrap align-middle">
                                    <p class="font-mono font-extrabold text-sm text-[#1B3800]" x-text="room.order_number || '-'"></p>
                                    <p class="font-mono text-[11px] text-slate-500" x-text="room.code"></p>
                                    <p class="text-[11px] text-slate-500 mt-0.5" x-text="room.time"></p>
                                </td>
                                <td class="py-3.5 px-4 align-middle">
                                    <p class="font-sans font-bold text-[#1B3800]" x-text="room.customer"></p>
                                    <p class="text-[11px] text-slate-500 mt-0.5" x-text="room.room"></p>
                                </td>
                                <td class="py-3.5 px-4 align-middle">
                                    <p class="text-slate-700 font-medium" x-text="room.guests"></p>
                                    <p x-show="room.checkin_time || room.checkout_time" class="text-[11px] text-slate-500 mt-0.5">
                                        <span x-show="room.checkin_time" x-text="`In: ${room.checkin_time}`"></span>
                                        <span x-show="room.checkin_time && room.checkout_time"> &middot; </span>
                                        <span x-show="room.checkout_time" x-text="`Out: ${room.checkout_time}`"></span>
                                    </p>
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap align-middle">
                                    <span
                                        :class="{
                                            'bg-[#94DD22]/40 text-[#1B3800]': room.status_key === 'booked' || room.status === 'Booked',
                                            'bg-emerald-100 text-emerald-800': room.status_key === 'check_in' || room.status === 'Check-in',
                                            'bg-[#D7F59E] text-[#1B3800]': room.status_key === 'check_out' || room.status === 'Selesai (Check-out)',
                                            'bg-red-100 text-red-700': room.status_key === 'no_show' || room.status === 'Selesai (No Show)'
                                        }"
                                        class="inline-flex px-3 py-1 rounded-full text-[11px] font-bold"
                                        x-text="room.status"
                                    ></span>
                                </td>
                                <td class="py-3.5 px-5 whitespace-nowrap text-right align-middle">
                                    @if ($canUpdateStatus)
                                        <div class="inline-flex items-center justify-end gap-1.5">
                                            <button
                                                @click="setRoomStatus(room, 'checkin')"
                                                :disabled="isRoomLoading(room.id) || (room.status_key !== 'booked' && room.status !== 'Booked')"
                                                :class="(room.status_key === 'check_in' || room.status === 'Check-in') ? 'ring-2 ring-[#1B3800]' : ''"
                                                type="button"
                                                class="px-3.5 py-1.5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] disabled:opacity-40 disabled:cursor-not-allowed text-[#1B3800] font-sans text-xs font-extrabold cursor-pointer"
                                            >
                                                Check-in
                                            </button>
                                            <button
                                                @click="setRoomStatus(room, 'checkout')"
                                                :disabled="isRoomLoading(room.id) || (room.status_key !== 'check_in' && room.status !== 'Check-in')"
                                                :class="(room.status_key === 'check_out' || room.status === 'Selesai (Check-out)') ? 'ring-2 ring-[#1B3800]' : ''"
                                                type="button"
                                                class="px-3.5 py-1.5 rounded-full border border-slate-200 hover:bg-[#F4F6EE] disabled:opacity-40 disabled:cursor-not-allowed text-[#1B3800] font-sans text-xs font-bold cursor-pointer"
                                            >
                                                Check-out
                                            </button>
                                            <button
                                                @click="setRoomStatus(room, 'no_show')"
                                                :disabled="isRoomLoading(room.id) || (room.status_key !== 'booked' && room.status !== 'Booked')"
                                                :class="(room.status_key === 'no_show' || room.status === 'Selesai (No Show)') ? 'ring-2 ring-red-600' : ''"
                                                type="button"
                                                class="px-3.5 py-1.5 rounded-full border border-red-200 hover:bg-red-50 disabled:opacity-40 disabled:cursor-not-allowed text-red-600 font-sans text-xs font-bold cursor-pointer"
                                            >
                                                No Show
                                            </button>
                                        </div>
                                    @else
                                        <span class="text-[11px] text-slate-400">Hanya Lihat</span>
                                    @endif
                                </td>
                            </tr>
                        </template>
                        <tr x-cloak x-show="filteredRooms.length === 0">
                            <td colspan="5" class="py-10 px-5 text-center text-slate-500">
                                Tidak ada booking ruangan yang cocok dengan filter.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            {{-- Mode Kartu Grid Ruangan --}}
            <div x-cloak x-show="viewMode === 'grid'" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                <template x-for="room in filteredRooms" :key="`card-r-${room.id ?? room.code}`">
                    <article class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 flex flex-col justify-between gap-3.5 hover:border-[#C3E69A] transition-colors shadow-2xs">
                        <div class="space-y-2">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <p class="font-mono text-sm font-extrabold text-[#1B3800]" x-text="room.order_number || '-'"></p>
                                    <p class="font-mono text-[11px] font-semibold text-slate-500" x-text="room.code"></p>
                                    <p class="text-[11px] text-slate-500 mt-0.5" x-text="room.time"></p>
                                </div>
                                <span
                                    :class="{
                                        'bg-[#94DD22]/40 text-[#1B3800]': room.status_key === 'booked' || room.status === 'Booked',
                                        'bg-emerald-100 text-emerald-800': room.status_key === 'check_in' || room.status === 'Check-in',
                                        'bg-[#D7F59E] text-[#1B3800]': room.status_key === 'check_out' || room.status === 'Selesai (Check-out)',
                                        'bg-red-100 text-red-700': room.status_key === 'no_show' || room.status === 'Selesai (No Show)'
                                    }"
                                    class="inline-flex px-3 py-1 rounded-full text-[11px] font-bold shrink-0"
                                    x-text="room.status"
                                ></span>
                            </div>
                            <div>
                                <p class="font-sans text-sm font-extrabold text-[#1B3800]" x-text="room.customer"></p>
                                <p class="text-[11px] text-slate-500" x-text="room.room"></p>
                            </div>
                            <div class="rounded-xl bg-[#F4F6EE]/80 px-3 py-2 text-xs text-slate-700">
                                <p class="font-medium" x-text="room.guests"></p>
                                <p x-show="room.checkin_time || room.checkout_time" class="text-[11px] text-slate-500 mt-0.5">
                                    <span x-show="room.checkin_time" x-text="`In: ${room.checkin_time}`"></span>
                                    <span x-show="room.checkin_time && room.checkout_time"> &middot; </span>
                                    <span x-show="room.checkout_time" x-text="`Out: ${room.checkout_time}`"></span>
                                </p>
                            </div>
                        </div>

                        <div class="pt-3 border-t border-slate-100 flex flex-wrap items-center justify-end gap-1.5">
                            @if ($canUpdateStatus)
                                <button
                                    @click="setRoomStatus(room, 'checkin')"
                                    :disabled="isRoomLoading(room.id) || (room.status_key !== 'booked' && room.status !== 'Booked')"
                                    :class="(room.status_key === 'check_in' || room.status === 'Check-in') ? 'ring-2 ring-[#1B3800]' : ''"
                                    type="button"
                                    class="flex-1 px-3 py-1.5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] disabled:opacity-40 disabled:cursor-not-allowed text-[#1B3800] font-sans text-xs font-extrabold transition-all active:scale-95 cursor-pointer"
                                >
                                    Check-in
                                </button>
                                <button
                                    @click="setRoomStatus(room, 'checkout')"
                                    :disabled="isRoomLoading(room.id) || (room.status_key !== 'check_in' && room.status !== 'Check-in')"
                                    :class="(room.status_key === 'check_out' || room.status === 'Selesai (Check-out)') ? 'ring-2 ring-[#1B3800]' : ''"
                                    type="button"
                                    class="flex-1 px-3 py-1.5 rounded-full border border-slate-200 hover:bg-[#F4F6EE] disabled:opacity-40 disabled:cursor-not-allowed text-[#1B3800] font-sans text-xs font-bold transition-all active:scale-95 cursor-pointer"
                                >
                                    Check-out
                                </button>
                                <button
                                    @click="setRoomStatus(room, 'no_show')"
                                    :disabled="isRoomLoading(room.id) || (room.status_key !== 'booked' && room.status !== 'Booked')"
                                    :class="(room.status_key === 'no_show' || room.status === 'Selesai (No Show)') ? 'ring-2 ring-red-600' : ''"
                                    type="button"
                                    class="px-3 py-1.5 rounded-full border border-red-200 hover:bg-red-50 disabled:opacity-40 disabled:cursor-not-allowed text-red-600 font-sans text-xs font-bold transition-all active:scale-95 cursor-pointer"
                                >
                                    No Show
                                </button>
                            @else
                                <span class="text-[11px] text-slate-400">Hanya Lihat</span>
                            @endif
                        </div>
                    </article>
                </template>
                <div x-cloak x-show="filteredRooms.length === 0" class="md:col-span-2 xl:col-span-3 rounded-2xl border border-dashed border-slate-200 bg-white py-10 px-5 text-center text-xs text-slate-500">
                    Tidak ada booking ruangan yang cocok dengan filter.
                </div>
            </div>
        </div>

        {{-- Toast Notifikasi --}}
        <div
            x-cloak
            x-show="toastMessage !== ''"
            x-transition
            class="fixed bottom-5 right-5 z-50 px-5 py-3 rounded-2xl bg-[#1B3800] text-white font-sans text-xs font-bold shadow-lg flex items-center gap-2"
        >
            <iconify-icon icon="lucide:check-circle-2" width="16" height="16" class="text-[#94DD22]"></iconify-icon>
            <span x-text="toastMessage"></span>
        </div>
    </div>
@endsection
