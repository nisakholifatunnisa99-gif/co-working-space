@extends('layouts.owner')

@php
    $stats = $stats ?? [
        'total_activities' => 148,
        'today_activities' => 12,
        'active_users'     => 4,
    ];

    $logs = $logs ?? [
        [
            'id'        => 1,
            'datetime'  => '06 Des 2026, 14:25',
            'date'      => '2026-12-06',
            'user'      => 'Admin 01',
            'role'      => 'Admin',
            'activity'  => 'Menambahkan',
            'module'    => 'Ruangan',
            'detail'    => 'Menambahkan ruangan baru "Pod Salak (Private)" kapasitas 4 orang dengan tarif Rp95.000/jam.',
            'ip'        => '192.168.1.24',
        ],
        [
            'id'        => 2,
            'datetime'  => '06 Des 2026, 13:10',
            'date'      => '2026-12-06',
            'user'      => 'Admin 02',
            'role'      => 'Admin',
            'activity'  => 'Mengubah',
            'module'    => 'Menu',
            'detail'    => 'Memperbarui harga Butterscotch Sea Salt Latte dari Rp32.000 menjadi Rp34.000.',
            'ip'        => '192.168.1.28',
        ],
        [
            'id'        => 3,
            'datetime'  => '06 Des 2026, 11:42',
            'date'      => '2026-12-06',
            'user'      => 'Owner 01',
            'role'      => 'Owner',
            'activity'  => 'Menyetujui Pengajuan',
            'module'    => 'Fasilitas',
            'detail'    => 'Menyetujui pengajuan penambahan fasilitas "Smart TV 55\" & HDMI" untuk ruang rapat.',
            'ip'        => '192.168.1.10',
        ],
        [
            'id'        => 4,
            'datetime'  => '05 Des 2026, 16:08',
            'date'      => '2026-12-05',
            'user'      => 'Admin 01',
            'role'      => 'Admin',
            'activity'  => 'Menghapus',
            'module'    => 'Fasilitas',
            'detail'    => 'Menghapus data fasilitas duplikat "Proyektor Lama (Unit #2)".',
            'ip'        => '192.168.1.24',
        ],
    ];
@endphp

@section('title', 'Audit Log — Pangrango Space')

@section('content')
    <div x-data="ownerAuditLog()" @keydown.escape.window="detailModal = null" class="space-y-6">

        {{-- Header --}}
        <div class="pb-4 border-b border-slate-200/80">
            <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">Audit Log</h1>
            <p class="mt-0.5 font-body text-xs text-slate-500">Pantau dan lihat seluruh riwayat aktivitas pengguna dalam sistem Pangrango Space.</p>
        </div>

        {{-- 3 Kartu Statistik --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 flex items-center justify-between gap-3">
                <div>
                    <span class="font-body text-xs text-slate-500">Total Aktivitas</span>
                    <p class="mt-2 font-sans text-2xl font-extrabold text-[#1B3800]">{{ $stats['total_activities'] }}</p>
                </div>
                <span class="w-10 h-10 rounded-xl bg-[#D7F59E] text-[#1B3800] inline-flex items-center justify-center shrink-0">
                    <iconify-icon icon="lucide:history" width="18" height="18" class="block"></iconify-icon>
                </span>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 flex items-center justify-between gap-3">
                <div>
                    <span class="font-body text-xs text-slate-500">Aktivitas Hari Ini</span>
                    <p class="mt-2 font-sans text-2xl font-extrabold text-[#1B3800]">{{ $stats['today_activities'] }}</p>
                </div>
                <span class="w-10 h-10 rounded-xl bg-[#D7F59E] text-[#1B3800] inline-flex items-center justify-center shrink-0">
                    <iconify-icon icon="lucide:calendar" width="18" height="18" class="block"></iconify-icon>
                </span>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 flex items-center justify-between gap-3">
                <div>
                    <span class="font-body text-xs text-slate-500">Total Pengguna yang Beraktivitas</span>
                    <p class="mt-2 font-sans text-2xl font-extrabold text-[#1B3800]">{{ $stats['active_users'] }}</p>
                </div>
                <span class="w-10 h-10 rounded-xl bg-[#D7F59E] text-[#1B3800] inline-flex items-center justify-center shrink-0">
                    <iconify-icon icon="lucide:users" width="18" height="18" class="block"></iconify-icon>
                </span>
            </div>
        </div>

        {{-- Filter Card --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3">
            <div class="lg:col-span-4">
                <label class="block font-sans text-[11px] font-bold text-[#1B3800] mb-1.5">Cari Aktivitas</label>
                <div class="relative">
                    <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">
                        <iconify-icon icon="lucide:search" width="15" height="15" class="block"></iconify-icon>
                    </span>
                    <input
                        x-model="search"
                        @input="page = 1"
                        type="search"
                        placeholder="Nama pengguna atau aktivitas..."
                        class="w-full pl-9 pr-4 py-2 rounded-xl bg-[#F4F6EE] text-xs text-[#333333] placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                    >
                </div>
            </div>

            <div class="lg:col-span-3">
                <label class="block font-sans text-[11px] font-bold text-[#1B3800] mb-1.5">Tanggal Aktivitas</label>
                <input x-model="dateFilter" @change="page = 1" type="date" class="w-full px-3.5 py-2 rounded-xl bg-[#F4F6EE] text-xs text-[#333333]">
            </div>

            <div class="lg:col-span-3">
                <label class="block font-sans text-[11px] font-bold text-[#1B3800] mb-1.5">Role</label>
                <select x-model="roleFilter" @change="page = 1" class="w-full px-3.5 py-2 rounded-xl bg-[#F4F6EE] font-sans text-xs font-semibold text-[#1B3800]">
                    <option value="all">Semua Role</option>
                    <option value="Admin">Admin</option>
                    <option value="Owner">Owner</option>
                    <option value="Finance">Finance</option>
                    <option value="Kasir">Kasir</option>
                    <option value="Super Admin">Super Admin</option>
                </select>
            </div>

            <div class="lg:col-span-2">
                <label class="block font-sans text-[11px] font-bold text-[#1B3800] mb-1.5">Modul</label>
                <select x-model="moduleFilter" @change="page = 1" class="w-full px-3.5 py-2 rounded-xl bg-[#F4F6EE] font-sans text-xs font-semibold text-[#1B3800]">
                    <option value="all">Semua Modul</option>
                    <option value="Ruangan">Ruangan</option>
                    <option value="Menu">Menu</option>
                    <option value="Fasilitas">Fasilitas</option>
                </select>
            </div>
        </div>

        {{-- Tabel Riwayat Aktivitas --}}
        <div class="rounded-2xl border border-slate-200 bg-white overflow-hidden">
            <div class="px-5 py-4 flex items-center justify-between gap-2 border-b border-slate-100">
                <h2 class="font-sans text-base font-extrabold text-[#1B3800]">Riwayat Aktivitas</h2>
                <span class="font-body text-xs text-slate-500" x-text="`Menampilkan ${filtered.length} catatan terbaru`"></span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-[740px]">
                    <thead>
                        <tr class="bg-[#F4F6EE] text-[#1B3800] font-sans text-xs font-bold">
                            <th class="py-3.5 px-5 w-14">No</th>
                            <th class="py-3.5 px-4">Waktu dan Tanggal</th>
                            <th class="py-3.5 px-4">Nama Pengguna</th>
                            <th class="py-3.5 px-4">Role</th>
                            <th class="py-3.5 px-4">Aktivitas</th>
                            <th class="py-3.5 px-4">Modul</th>
                            <th class="py-3.5 px-5 text-right">Detail</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 font-body text-xs">
                        <template x-for="(log, idx) in paginated" :key="log.id">
                            <tr class="hover:bg-slate-50/70">
                                <td class="py-4 px-5 text-slate-500" x-text="(page - 1) * perPage + idx + 1"></td>
                                <td class="py-4 px-4 text-slate-600" x-text="log.datetime"></td>
                                <td class="py-4 px-4 font-sans font-bold text-[#1B3800]" x-text="log.user"></td>
                                <td class="py-4 px-4">
                                    <span
                                        :class="log.role === 'Owner' ? 'bg-[#D7F59E] text-[#1B3800]' : 'bg-[#F4F6EE] text-[#1B3800]'"
                                        class="px-3 py-1 rounded-full font-sans text-[11px] font-bold"
                                        x-text="log.role"
                                    ></span>
                                </td>
                                <td class="py-4 px-4 text-[#1B3800]" x-text="log.activity"></td>
                                <td class="py-4 px-4 font-sans font-semibold text-[#1B3800]" x-text="log.module"></td>
                                <td class="py-4 px-5 text-right">
                                    <button
                                        @click="detailModal = log"
                                        type="button"
                                        class="px-3.5 py-1.5 rounded-full border border-slate-200 hover:bg-[#F4F6EE] text-[#1B3800] font-sans text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer"
                                    >
                                        <iconify-icon icon="lucide:eye" width="13" height="13" class="block"></iconify-icon>
                                        <span>Detail</span>
                                    </button>
                                </td>
                            </tr>
                        </template>

                        <tr x-cloak x-show="paginated.length === 0">
                            <td colspan="7" class="py-10 px-5 text-center text-slate-400">Tidak ada catatan aktivitas yang cocok dengan filter.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="px-5 py-3.5 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-slate-500">
                <span x-text="`Halaman ${page} dari ${totalPages} (${filtered.length} aktivitas)`"></span>
                <div class="flex items-center gap-1.5">
                    <button @click="if (page > 1) page--" :disabled="page === 1" type="button" class="px-3.5 py-1.5 rounded-full border border-slate-200 text-[#1B3800] font-semibold disabled:opacity-40 cursor-pointer">Sebelumnya</button>
                    <template x-for="p in totalPages" :key="p">
                        <button @click="page = p" :class="page === p ? 'bg-[#1B3800] text-white border-[#1B3800]' : 'bg-white text-[#1B3800] border-slate-200'" type="button" class="w-8 h-8 rounded-full border font-bold cursor-pointer" x-text="p"></button>
                    </template>
                    <button @click="if (page < totalPages) page++" :disabled="page === totalPages" type="button" class="px-3.5 py-1.5 rounded-full border border-slate-200 text-[#1B3800] font-semibold disabled:opacity-40 cursor-pointer">Berikutnya</button>
                </div>
            </div>
        </div>

        {{-- Modal Detail Audit Log --}}
        <div x-cloak x-show="detailModal !== null" x-transition.opacity.duration.200ms class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/45 backdrop-blur-xs">
            <div x-show="detailModal !== null" x-transition.scale.95.duration.220ms @click.outside="detailModal = null" class="w-full max-w-md rounded-3xl bg-white p-6 shadow-xl space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="font-sans text-base font-extrabold text-[#1B3800]">Detail Aktivitas Sistem</h3>
                    <button @click="detailModal = null" type="button" class="text-slate-400 hover:text-slate-700 cursor-pointer">
                        <iconify-icon icon="lucide:x" width="18" height="18" class="block"></iconify-icon>
                    </button>
                </div>

                <div class="rounded-2xl bg-[#F4F6EE] p-4 space-y-2 text-xs" x-show="detailModal">
                    <div class="flex justify-between">
                        <span class="text-slate-500">Waktu</span>
                        <span class="font-semibold text-[#1B3800]" x-text="detailModal?.datetime"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Pengguna &amp; Role</span>
                        <span class="font-bold text-[#1B3800]" x-text="detailModal ? `${detailModal.user} (${detailModal.role})` : ''"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Aktivitas / Modul</span>
                        <span class="font-semibold text-[#1B3800]" x-text="detailModal ? `${detailModal.activity} · ${detailModal.module}` : ''"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Alamat IP</span>
                        <span class="font-mono text-[#1B3800]" x-text="detailModal?.ip"></span>
                    </div>
                </div>

                <div>
                    <p class="font-sans text-xs font-bold text-[#1B3800] mb-1">Ringkasan Perubahan</p>
                    <p class="font-body text-xs text-slate-600 leading-relaxed" x-text="detailModal?.detail"></p>
                </div>

                <div class="flex justify-end">
                    <button @click="detailModal = null" type="button" class="px-5 py-2 rounded-full bg-[#1B3800] text-white font-sans text-xs font-bold cursor-pointer">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        function ownerAuditLog() {
            return {
                search: '',
                dateFilter: '',
                roleFilter: 'all',
                moduleFilter: 'all',
                page: 1,
                perPage: 10,
                logs: @js($logs),
                detailModal: null,
                get filtered() {
                    const q = this.search.trim().toLowerCase();
                    return this.logs.filter((l) =>
                        (this.roleFilter === 'all' || l.role === this.roleFilter) &&
                        (this.moduleFilter === 'all' || l.module === this.moduleFilter) &&
                        (!this.dateFilter || l.date === this.dateFilter) &&
                        (!q || `${l.user} ${l.role} ${l.activity} ${l.module} ${l.detail}`.toLowerCase().includes(q))
                    );
                },
                get totalPages() {
                    return Math.max(1, Math.ceil(this.filtered.length / this.perPage));
                },
                get paginated() {
                    const start = (this.page - 1) * this.perPage;
                    return this.filtered.slice(start, start + this.perPage);
                },
            };
        }
    </script>
@endsection
