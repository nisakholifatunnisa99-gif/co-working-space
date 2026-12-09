@extends('layouts.admin')

@php
    $spaces = $spaces ?? [];
    $spacesConfig = [
        'spaces' => $spaces,
    ];
@endphp

@section('title', 'Manajemen Ruangan — Admin Pangrango Space')

@section('content')
    <script type="application/json" id="admin-spaces-config">@json($spacesConfig)</script>

    <div
        x-data="{
            search: '',
            type: 'all',
            statusFilter: 'all',
            page: 1,
            perPage: 6,
            deleteItem: null,
            targetItem: null,
            targetAction: 'deactivate',
            submitting: false,
            toast: '',
            errorMsg: '',
            spaces: [],
            init() {
                const el = document.getElementById('admin-spaces-config');
                if (el) {
                    const cfg = JSON.parse(el.textContent || '{}');
                    this.spaces = Array.isArray(cfg.spaces) ? cfg.spaces : [];
                }
            },
            formatRupiah(n) { return 'Rp' + new Intl.NumberFormat('id-ID').format(Number(n) || 0); },
            get filtered() {
                const q = this.search.trim().toLowerCase();
                return this.spaces.filter((s) =>
                    (this.type === 'all' || s.category === this.type) &&
                    (this.statusFilter === 'all' || (this.statusFilter === 'active' ? s.status_aktif : !s.status_aktif)) &&
                    (!q || s.name.toLowerCase().includes(q) || s.desc.toLowerCase().includes(q))
                );
            },
            get totalPages() { return Math.max(1, Math.ceil(this.filtered.length / this.perPage)); },
            get paginated() {
                const start = (this.page - 1) * this.perPage;
                return this.filtered.slice(start, start + this.perPage);
            },
            openActionModal(space, action) {
                this.targetItem = space;
                this.targetAction = action;
                this.errorMsg = '';
            },
            confirmDelete() {
                if (!this.deleteItem) return;
                this.spaces = this.spaces.filter((s) => s.id !== this.deleteItem.id);
                this.deleteItem = null;
                if (this.page > this.totalPages) this.page = this.totalPages;
            },
            async confirmStatusChange() {
                if (!this.targetItem || this.submitting) return;
                this.submitting = true;
                this.errorMsg = '';
                const url = this.targetAction === 'deactivate' ? this.targetItem.deactivate_url : this.targetItem.activate_url;
                try {
                    const res = await fetch(url, {
                        method: 'PATCH',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || ''
                        }
                    });
                    const data = await res.json();
                    if (!res.ok || !data.ok) {
                        this.errorMsg = data.message || 'Gagal memperbarui status ruangan.';
                        return;
                    }
                    this.spaces = this.spaces.map((s) => s.id === this.targetItem.id ? { ...s, status_aktif: Boolean(data.status_aktif) } : s);
                    this.toast = data.message || 'Status ruangan diperbarui.';
                    this.targetItem = null;
                    setTimeout(() => { this.toast = ''; }, 4000);
                } catch (e) {
                    this.errorMsg = 'Terjadi kesalahan jaringan saat memperbarui status ruangan.';
                } finally {
                    this.submitting = false;
                }
            }
        }"
        @keydown.escape.window="targetItem = null; deleteItem = null"
        class="space-y-6"
    >
        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">Manajemen Ruangan</h1>
                <p class="mt-0.5 font-body text-xs sm:text-sm text-slate-600">Kelola daftar ruangan coworking, foto ruangan, kapasitas, status aktif, dan tarif per jam</p>
            </div>
            <a href="{{ route('admin.spaces.create') }}" class="self-start sm:self-auto px-5 py-2.5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans text-xs font-extrabold transition-all shrink-0">
                + Tambah Ruangan
            </a>
        </div>

        @if (session('success'))
            <div class="p-3.5 rounded-2xl bg-lime-50 border border-[#C3E69A] text-xs font-semibold text-[#1B3800]">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="p-3.5 rounded-2xl bg-red-50 border border-red-200 text-xs font-semibold text-red-700">
                {{ session('error') }}
            </div>
        @endif

        {{-- Filter Bar --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-3 flex flex-col sm:flex-row items-center gap-3">
            <div class="relative flex-1 w-full">
                <span class="absolute inset-y-0 left-3.5 flex items-center text-slate-400 pointer-events-none">
                    <iconify-icon icon="lucide:search" width="16" height="16" class="block"></iconify-icon>
                </span>
                <input x-model="search" @input="page = 1" type="search" placeholder="Cari nama ruangan..." class="w-full pl-9 pr-4 py-2 rounded-full bg-[#F8FAF4] border border-slate-200 text-xs focus:outline-none focus:border-[#94DD22]">
            </div>

            <select x-model="type" @change="page = 1" class="w-full sm:w-auto px-4 py-2 rounded-full bg-[#F4F6EE] border border-slate-200 text-xs font-semibold text-[#1B3800] cursor-pointer">
                <option value="all">Semua Jenis</option>
                <option value="Private">Private</option>
                <option value="Shared">Shared</option>
            </select>

            <select x-model="statusFilter" @change="page = 1" class="w-full sm:w-auto px-4 py-2 rounded-full bg-[#F4F6EE] border border-slate-200 text-xs font-semibold text-[#1B3800] cursor-pointer">
                <option value="all">Semua Status</option>
                <option value="active">Aktif</option>
                <option value="inactive">Nonaktif</option>
            </select>
        </div>

        {{-- Grid 3 Kartu --}}
        <div x-show="paginated.length > 0" class="grid grid-cols-1 md:grid-cols-3 gap-5">
            <template x-for="space in paginated" :key="space.id">
                <article
                    :class="space.status_aktif ? 'border-slate-200 bg-white' : 'border-slate-200 bg-slate-50/70 opacity-85'"
                    class="rounded-3xl border overflow-hidden shadow-xs flex flex-col justify-between transition-all"
                >
                    <div>
                        <div class="aspect-[16/10] bg-slate-100 overflow-hidden relative">
                            <img :src="space.image" :alt="space.name" :class="!space.status_aktif && 'grayscale'" class="w-full h-full object-cover transition-all">
                            <span
                                :class="space.status_aktif ? 'bg-[#1B3800]/90 text-[#94DD22]' : 'bg-red-600/90 text-white'"
                                class="absolute top-3 right-3 px-2.5 py-1 rounded-full font-sans text-[10px] font-extrabold shadow-xs"
                                x-text="space.status_aktif ? 'Aktif' : 'Nonaktif'"
                            ></span>
                        </div>
                        <div class="p-5 pb-3">
                            <div class="flex items-center justify-between text-[11px]">
                                <span
                                    :class="space.category === 'Private' ? 'bg-[#D7F59E] text-[#1B3800]' : 'bg-[#94DD22] text-[#1B3800]'"
                                    class="px-2.5 py-0.5 rounded-full font-bold"
                                    x-text="space.category"
                                ></span>
                                <span class="text-slate-500 font-medium" x-text="`${space.seats} Kursi`"></span>
                            </div>
                            <h2 x-text="space.name" class="mt-3 font-sans text-base font-extrabold text-[#1B3800]"></h2>
                            <p x-text="space.desc" class="mt-1 font-body text-[11px] text-slate-500 leading-relaxed line-clamp-2"></p>
                            <p class="mt-3 font-sans text-lg font-extrabold text-[#1B3800]" x-text="`${formatRupiah(space.price)}/jam`"></p>
                        </div>
                    </div>

                    <div class="px-5 pb-5 space-y-2">
                        <div class="grid grid-cols-2 gap-2">
                            <a href="{{ route('admin.spaces.create') }}" class="py-2 rounded-full border border-slate-200 hover:bg-[#F4F6EE] text-center font-sans text-xs font-bold text-[#1B3800]">
                                Edit
                            </a>
                            <button
                                @click="deleteItem = space"
                                type="button"
                                class="py-2 rounded-full border border-red-200 hover:bg-red-50 text-center font-sans text-xs font-bold text-red-600 cursor-pointer"
                            >
                                Hapus
                            </button>
                        </div>

                        <template x-if="space.status_aktif">
                            <button
                                @click="openActionModal(space, 'deactivate')"
                                type="button"
                                class="w-full py-2 rounded-full border border-amber-300 bg-amber-50 hover:bg-amber-100 text-center font-sans text-xs font-bold text-amber-800 cursor-pointer inline-flex items-center justify-center gap-1.5"
                            >
                                <iconify-icon icon="lucide:power-off" width="13" height="13"></iconify-icon>
                                <span>Nonaktifkan</span>
                            </button>
                        </template>
                        <template x-if="!space.status_aktif">
                            <button
                                @click="openActionModal(space, 'activate')"
                                type="button"
                                class="w-full py-2 rounded-full border border-[#C3E69A] bg-[#F7FAF1] hover:bg-[#D7F59E]/50 text-center font-sans text-xs font-bold text-[#1B3800] cursor-pointer inline-flex items-center justify-center gap-1.5"
                            >
                                <iconify-icon icon="lucide:power" width="13" height="13"></iconify-icon>
                                <span>Aktifkan</span>
                            </button>
                        </template>
                    </div>
                </article>
            </template>
        </div>

        <div x-cloak x-show="filtered.length === 0" class="rounded-2xl border border-dashed border-slate-300 bg-[#F8FAF4] p-8 text-center font-body text-xs text-slate-500">
            Belum ada ruangan yang sesuai dengan filter pencarian.
        </div>

        {{-- Pagination --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 font-body text-xs text-slate-500">
            <span x-text="`Menampilkan halaman ${page} dari ${totalPages} (${filtered.length} ruangan)`"></span>
            <div class="flex items-center gap-1.5">
                <button @click="if (page > 1) page--" :disabled="page === 1" class="px-3.5 py-1.5 rounded-full border border-slate-200 text-[#1B3800] font-semibold disabled:opacity-40 cursor-pointer">Sebelumnya</button>
                <template x-for="p in totalPages" :key="p">
                    <button @click="page = p" :class="page === p ? 'bg-[#1B3800] text-white border-[#1B3800]' : 'bg-white text-[#1B3800] border-slate-200'" class="w-8 h-8 rounded-full border font-bold cursor-pointer" x-text="p"></button>
                </template>
                <button @click="if (page < totalPages) page++" :disabled="page === totalPages" class="px-3.5 py-1.5 rounded-full border border-slate-200 text-[#1B3800] font-semibold disabled:opacity-40 cursor-pointer">Berikutnya</button>
            </div>
        </div>

        {{-- Toast Notifikasi --}}
        <template x-teleport="body">
            <div x-cloak x-show="toast" x-transition class="fixed top-5 right-5 z-[60] max-w-sm rounded-2xl border border-[#C3E69A] bg-[#1B3800] text-white px-4 py-3 shadow-xl flex items-center gap-3">
                <span class="w-6 h-6 rounded-full bg-[#94DD22] text-[#1B3800] flex items-center justify-center shrink-0">
                    <iconify-icon icon="lucide:check" width="14" height="14"></iconify-icon>
                </span>
                <p x-text="toast" class="font-body text-xs font-medium leading-snug"></p>
            </div>
        </template>

        {{-- Modal Konfirmasi Nonaktifkan / Aktifkan Ruangan --}}
        <template x-teleport="body">
            <div x-cloak x-show="targetItem" x-transition.opacity @click.self="targetItem = null" class="fixed inset-0 z-50 flex items-center justify-center bg-black/55 backdrop-blur-xs p-4">
                <div x-show="targetItem" x-transition class="w-full max-w-sm rounded-3xl bg-white p-6 text-center shadow-2xl space-y-4">
                    <h3 class="font-sans text-lg font-extrabold text-[#1B3800]" x-text="targetAction === 'deactivate' ? 'Nonaktifkan Ruangan?' : 'Aktifkan Ruangan?'"></h3>
                    <p class="font-body text-xs text-slate-600 leading-relaxed">
                        <span x-show="targetAction === 'deactivate'">Yakin ingin menonaktifkan <strong x-text="targetItem?.name"></strong>? Ruangan yang nonaktif tidak akan muncul di katalog pelanggan.</span>
                        <span x-show="targetAction === 'activate'">Aktifkan kembali ruangan <strong x-text="targetItem?.name"></strong> agar tampil di katalog pelanggan?</span>
                    </p>
                    <p x-cloak x-show="errorMsg" x-text="errorMsg" class="p-2.5 rounded-xl bg-red-50 border border-red-200 text-red-700 text-[11px] font-medium"></p>
                    <div class="grid grid-cols-2 gap-2.5">
                        <button @click="targetItem = null" type="button" class="py-2.5 rounded-full border border-slate-300 font-sans text-xs font-bold text-[#1B3800] cursor-pointer">Batal</button>
                        <button
                            @click="confirmStatusChange()"
                            :disabled="submitting"
                            type="button"
                            :class="targetAction === 'deactivate' ? 'bg-red-600 hover:bg-red-700 text-white' : 'bg-[#1B3800] hover:bg-[#274f02] text-white'"
                            class="py-2.5 rounded-full font-sans text-xs font-bold disabled:opacity-60 cursor-pointer"
                            x-text="submitting ? 'Memproses...' : (targetAction === 'deactivate' ? 'Ya, Nonaktifkan' : 'Ya, Aktifkan')"
                        ></button>
                    </div>
                </div>
            </div>
        </template>
        {{-- Modal Konfirmasi Hapus --}}
        <template x-teleport="body">
            <div x-cloak x-show="deleteItem" x-transition.opacity @click.self="deleteItem = null" class="fixed inset-0 z-50 flex items-center justify-center bg-black/55 backdrop-blur-xs p-4">
                <div x-show="deleteItem" x-transition class="w-full max-w-sm rounded-3xl bg-white p-6 text-center shadow-2xl space-y-4">
                    <h3 class="font-sans text-lg font-extrabold text-[#1B3800]">Hapus Ruangan?</h3>
                    <p class="font-body text-xs text-slate-600">Yakin ingin menghapus <strong x-text="deleteItem?.name"></strong>?</p>
                    <div class="grid grid-cols-2 gap-2.5">
                        <button @click="deleteItem = null" type="button" class="py-2.5 rounded-full border border-slate-300 font-sans text-xs font-bold text-[#1B3800] cursor-pointer">Batal</button>
                        <button @click="confirmDelete()" type="button" class="py-2.5 rounded-full bg-red-600 hover:bg-red-700 font-sans text-xs font-bold text-white cursor-pointer">Ya, Hapus</button>
                    </div>
                </div>
            </div>
        </template>
    </div>
@endsection
