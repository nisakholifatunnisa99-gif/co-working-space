@extends(app(\App\Services\RolePermissionService::class)->layoutForUser(auth()->user(), 'layouts.owner'))

@php
    $stats = $stats ?? [
        'total_activities' => 0,
        'today_activities' => 0,
        'active_users'     => 0,
    ];

    $modules = $modules ?? [];
    $logs = $logs ?? [];

    $auditConfig = [
        'logs' => $logs,
    ];
@endphp

@section('title', 'Audit Log — Pangrango Space')

@section('content')
    <script type="application/json" id="owner-audit-config">@json($auditConfig)</script>

    <div
        x-data="{
            search: '',
            viewMode: 'table',
            dateFilter: '',
            roleFilter: 'all',
            moduleFilter: 'all',
            page: 1,
            perPage: 10,
            logs: [],
            detailModal: null,
            init() {
                const el = document.getElementById('owner-audit-config');
                if (el) {
                    const cfg = JSON.parse(el.textContent || '{}');
                    this.logs = Array.isArray(cfg.logs) ? cfg.logs : [];
                }
            },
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
            }
        }"
        @keydown.escape.window="detailModal = null"
        class="space-y-6"
    >

        {{-- Header --}}
        <div class="pb-4 border-b border-slate-200/80">
            <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">Audit Log</h1>
            <p class="mt-0.5 font-body text-xs text-slate-500">Pantau dan lihat seluruh riwayat aktivitas pengguna dari database sistem Pangrango Space.</p>
        </div>

        {{-- 3 Kartu Statistik --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 flex items-center justify-between gap-3">
                <div>
                    <span class="font-body text-xs text-slate-500">Total Aktivitas</span>
                    <p class="mt-2 font-sans text-2xl font-extrabold text-[#1B3800]">{{ number_format((int) $stats['total_activities'], 0, ',', '.') }}</p>
                </div>
                <span class="w-10 h-10 rounded-xl bg-[#D7F59E] text-[#1B3800] inline-flex items-center justify-center shrink-0">
                    <iconify-icon icon="lucide:history" width="18" height="18" class="block"></iconify-icon>
                </span>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 flex items-center justify-between gap-3">
                <div>
                    <span class="font-body text-xs text-slate-500">Aktivitas Hari Ini</span>
                    <p class="mt-2 font-sans text-2xl font-extrabold text-[#1B3800]">{{ number_format((int) $stats['today_activities'], 0, ',', '.') }}</p>
                </div>
                <span class="w-10 h-10 rounded-xl bg-[#D7F59E] text-[#1B3800] inline-flex items-center justify-center shrink-0">
                    <iconify-icon icon="lucide:calendar" width="18" height="18" class="block"></iconify-icon>
                </span>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 flex items-center justify-between gap-3">
                <div>
                    <span class="font-body text-xs text-slate-500">Total Pengguna yang Beraktivitas</span>
                    <p class="mt-2 font-sans text-2xl font-extrabold text-[#1B3800]">{{ number_format((int) $stats['active_users'], 0, ',', '.') }}</p>
                </div>
                <span class="w-10 h-10 rounded-xl bg-[#D7F59E] text-[#1B3800] inline-flex items-center justify-center shrink-0">
                    <iconify-icon icon="lucide:users" width="18" height="18" class="block"></iconify-icon>
                </span>
            </div>
        </div>

        {{-- Filter Card --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-4 grid grid-cols-2 lg:grid-cols-12 gap-2.5 sm:gap-3">
            <div class="col-span-2 lg:col-span-4">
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
                    <option value="Customer">Customer</option>
                    <option value="Sistem">Sistem</option>
                </select>
            </div>

            <div class="lg:col-span-2">
                <label class="block font-sans text-[11px] font-bold text-[#1B3800] mb-1.5">Modul</label>
                <select x-model="moduleFilter" @change="page = 1" class="w-full px-3.5 py-2 rounded-xl bg-[#F4F6EE] font-sans text-xs font-semibold text-[#1B3800]">
                    <option value="all">Semua Modul</option>
                    @foreach ($modules as $mod)
                        <option value="{{ $mod }}">{{ $mod }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        {{-- Tabel Riwayat Aktivitas --}}
        <div class="rounded-2xl border border-slate-200 bg-white overflow-hidden">
            <div class="px-5 py-4 flex flex-wrap items-center justify-between gap-2.5 border-b border-slate-100">
                <div>
                    <h2 class="font-sans text-base font-extrabold text-[#1B3800]">Riwayat Aktivitas</h2>
                    <span class="font-body text-xs text-slate-500" x-text="`Menampilkan ${filtered.length} catatan terbaru`"></span>
                </div>
                @include('partials.view-mode-toggle', ['model' => 'viewMode', 'label' => 'Tampilan audit log'])
            </div>

            <div x-show="viewMode === 'table'" class="overflow-x-auto">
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
                                <td class="py-4 px-4 text-slate-600 whitespace-nowrap" x-text="log.datetime"></td>
                                <td class="py-4 px-4 font-sans font-bold text-[#1B3800]" x-text="log.user"></td>
                                <td class="py-4 px-4 whitespace-nowrap">
                                    <span
                                        :class="log.role === 'Owner' ? 'bg-[#D7F59E] text-[#1B3800]' : 'bg-[#F4F6EE] text-[#1B3800]'"
                                        class="px-3 py-1 rounded-full font-sans text-[11px] font-bold"
                                        x-text="log.role"
                                    ></span>
                                </td>
                                <td class="py-4 px-4 text-[#1B3800]" x-text="log.activity"></td>
                                <td class="py-4 px-4 font-sans font-semibold text-[#1B3800]" x-text="log.module"></td>
                                <td class="py-4 px-5 text-right whitespace-nowrap">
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
                            <td colspan="7" class="py-10 px-5 text-center text-slate-400">
                                <span x-show="logs.length === 0">Belum ada catatan audit log di database.</span>
                                <span x-show="logs.length > 0">Tidak ada catatan aktivitas yang cocok dengan filter.</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            {{-- Mode Kartu Grid Audit Log --}}
            <div x-cloak x-show="viewMode === 'grid'" class="p-4 sm:p-5 grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-3.5">
                <template x-for="(log, idx) in paginated" :key="`card-${log.id ?? idx}`">
                    <article class="rounded-2xl border border-slate-200 bg-[#F9FAF6]/70 p-4 flex flex-col justify-between gap-3 hover:border-[#C3E69A] transition-colors">
                        <div class="space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono text-[11px] text-slate-500" x-text="log.timestamp"></span>
                                <span class="px-2.5 py-0.5 rounded-full bg-[#D7F59E] text-[#1B3800] font-sans text-[10px] font-bold" x-text="log.role"></span>
                            </div>
                            <div>
                                <p class="font-sans text-sm font-extrabold text-[#1B3800]" x-text="log.user"></p>
                                <p class="font-sans text-xs font-semibold text-slate-700 mt-1 leading-snug" x-text="log.activity"></p>
                            </div>
                        </div>
                        <div class="pt-2.5 border-t border-slate-200/70 flex items-center justify-between gap-2">
                            <span class="px-2.5 py-0.5 rounded-full bg-white border border-slate-200 text-[10px] font-semibold text-slate-600" x-text="log.module"></span>
                            <button
                                @click="detailModal = log"
                                type="button"
                                class="px-3.5 py-1 rounded-full bg-[#1B3800] hover:bg-[#274f02] text-white font-sans text-[11px] font-bold transition-all active:scale-95 cursor-pointer"
                            >
                                Detail
                            </button>
                        </div>
                    </article>
                </template>
                <div x-cloak x-show="paginated.length === 0" class="sm:col-span-2 xl:col-span-3 py-10 px-5 text-center text-xs text-slate-400">
                    <span x-show="logs.length === 0">Belum ada catatan audit log di database.</span>
                    <span x-show="logs.length > 0">Tidak ada catatan aktivitas yang cocok dengan filter.</span>
                </div>
            </div>

            <div class="px-5 py-3.5 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-slate-500">
                <span x-text="`Halaman ${page} dari ${totalPages} (${filtered.length} aktivitas)`"></span>
                <div class="flex flex-wrap items-center justify-center sm:justify-end gap-1.5">
                    <button @click="if (page > 1) page--" :disabled="page === 1" type="button" class="h-9 px-3.5 rounded-full border border-slate-200 text-[#1B3800] font-semibold disabled:opacity-40 inline-flex items-center justify-center shrink-0 transition-all active:scale-95 cursor-pointer">Sebelumnya</button>
                    <template x-for="p in totalPages" :key="p">
                        <button @click="page = p" :class="page === p ? 'bg-[#1B3800] text-white border-[#1B3800]' : 'bg-white text-[#1B3800] border-slate-200 hover:bg-[#F4F6EE]'" type="button" class="w-9 h-9 aspect-square shrink-0 rounded-full border font-bold inline-flex items-center justify-center transition-all active:scale-95 cursor-pointer" x-text="p"></button>
                    </template>
                    <button @click="if (page < totalPages) page++" :disabled="page === totalPages" type="button" class="h-9 px-3.5 rounded-full border border-slate-200 text-[#1B3800] font-semibold disabled:opacity-40 inline-flex items-center justify-center shrink-0 transition-all active:scale-95 cursor-pointer">Berikutnya</button>
                </div>
            </div>
        </div>

        {{-- Modal Detail Audit Log --}}
        <template x-teleport="body">
            <div x-cloak x-show="detailModal !== null" x-transition.opacity.duration.200ms class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/45 backdrop-blur-xs">
                <div x-show="detailModal !== null" x-transition.scale.95.duration.220ms @click.outside="detailModal = null" class="w-full max-w-md rounded-3xl bg-white p-6 shadow-xl space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="font-sans text-base font-extrabold text-[#1B3800]">Detail Aktivitas Sistem</h3>
                        <button @click="detailModal = null" type="button" class="text-slate-400 hover:text-slate-700 cursor-pointer">
                            <iconify-icon icon="lucide:x" width="18" height="18" class="block"></iconify-icon>
                        </button>
                    </div>

                    <div class="rounded-2xl bg-[#F4F6EE] p-4 space-y-2 text-xs" x-show="detailModal">
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-500">Waktu</span>
                            <span class="font-semibold text-[#1B3800]" x-text="detailModal?.datetime"></span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-500">Pengguna &amp; Role</span>
                            <span class="font-bold text-[#1B3800]" x-text="detailModal ? `${detailModal.user} (${detailModal.role})` : ''"></span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-500">Aktivitas / Modul</span>
                            <span class="font-semibold text-[#1B3800]" x-text="detailModal ? `${detailModal.activity} · ${detailModal.module}` : ''"></span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-500">Alamat IP</span>
                            <span class="font-mono text-[#1B3800]" x-text="detailModal?.ip"></span>
                        </div>
                    </div>

                    <div>
                        <p class="font-sans text-xs font-bold text-[#1B3800] mb-1">Ringkasan Perubahan</p>
                        <p class="font-body text-xs text-slate-600 leading-relaxed break-words" x-text="detailModal?.detail"></p>
                    </div>

                    <div class="flex justify-end">
                        <button @click="detailModal = null" type="button" class="px-5 py-2 rounded-full bg-[#1B3800] text-white font-sans text-xs font-bold cursor-pointer">Tutup</button>
                    </div>
                </div>
            </div>
        </template>
    </div>
@endsection
