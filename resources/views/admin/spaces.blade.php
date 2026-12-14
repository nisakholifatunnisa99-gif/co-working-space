@extends('layouts.admin')

@php
    $spaces = $spaces ?? [];
@endphp

@section('title', 'Manajemen Ruangan — Admin Pangrango Space')

@section('content')
    <div
        x-data="{
            search: '',
            type: 'all',
            page: 1,
            perPage: 6,
            deleteItem: null,
            spaces: @js($spaces),
            formatRupiah(n) { return 'Rp' + new Intl.NumberFormat('id-ID').format(Number(n) || 0); },
            get filtered() {
                const q = this.search.trim().toLowerCase();
                return this.spaces.filter((s) =>
                    (this.type === 'all' || s.category === this.type) &&
                    (!q || s.name.toLowerCase().includes(q) || (s.desc || '').toLowerCase().includes(q))
                );
            },
            get totalPages() { return Math.max(1, Math.ceil(this.filtered.length / this.perPage)); },
            get paginated() {
                const start = (this.page - 1) * this.perPage;
                return this.filtered.slice(start, start + this.perPage);
            },
            statusLabel(s) {
                if (s.status_persetujuan === 'menunggu') return 'Menunggu Owner';
                if (s.status_persetujuan === 'ditolak') return 'Ditolak';
                return s.status_aktif ? 'Aktif' : 'Nonaktif';
            },
            statusClass(s) {
                if (s.status_persetujuan === 'menunggu') return 'bg-amber-100 text-amber-800';
                if (s.status_persetujuan === 'ditolak') return 'bg-red-100 text-red-700';
                return s.status_aktif ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600';
            }
        }"
        @keydown.escape.window="deleteItem = null"
        class="space-y-6"
    >
        {{-- Flash Message --}}
        @if (session('success'))
            <div class="rounded-2xl border border-[#C3E69A] bg-lime-50 px-4 py-3 text-xs font-body font-semibold text-[#1B3800] flex items-center gap-2">
                <iconify-icon icon="lucide:check-circle-2" width="16" height="16" class="text-emerald-700 shrink-0"></iconify-icon>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if (session('warning'))
            <div class="rounded-2xl border border-amber-300 bg-amber-50 px-4 py-3 text-xs font-body font-semibold text-amber-900 flex items-center gap-2">
                <iconify-icon icon="lucide:alert-triangle" width="16" height="16" class="text-amber-600 shrink-0"></iconify-icon>
                <span>{{ session('warning') }}</span>
            </div>
        @endif

        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">Manajemen Ruangan</h1>
                <p class="mt-0.5 font-body text-xs sm:text-sm text-slate-600">Kelola daftar ruangan coworking, foto ruangan, kapasitas, dan tarif per jam</p>
            </div>
            <a href="{{ route('admin.spaces.create') }}" class="self-start sm:self-auto px-5 py-2.5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans text-xs font-extrabold transition-all shrink-0">
                + Tambah Ruangan
            </a>
        </div>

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
        </div>

        {{-- Grid 3 Kartu --}}
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <template x-for="space in paginated" :key="space.id">
                <div
                    :class="space.status_aktif && space.status_persetujuan === 'disetujui'
                        ? 'border-slate-200/90 bg-white'
                        : 'border-slate-200/80 bg-white'"
                    class="rounded-3xl border overflow-hidden shadow-xs flex flex-col justify-between transition-colors"
                >
                    <div>
                        {{-- Foto Ruangan --}}
                        <div class="aspect-[16/10] bg-[#EFEFE9] overflow-hidden relative">
                            <img
                                :src="space.image"
                                :alt="space.name"
                                :class="(!space.status_aktif || space.status_persetujuan !== 'disetujui') && 'grayscale opacity-75'"
                                class="w-full h-full object-cover transition-all duration-300"
                            >
                            <span
                                x-show="!space.status_aktif || space.status_persetujuan !== 'disetujui'"
                                :class="space.status_persetujuan === 'menunggu'
                                    ? 'bg-amber-50/95 text-amber-800 border-amber-200'
                                    : (space.status_persetujuan === 'ditolak'
                                        ? 'bg-red-50/95 text-red-700 border-red-200'
                                        : 'bg-white/95 text-[#3F453D] border-slate-200/80')"
                                class="absolute top-3 left-3 px-3 py-1 rounded-full border font-sans text-[11px] font-bold shadow-2xs"
                                x-text="statusLabel(space)"
                            ></span>
                        </div>

                        {{-- Konten Kartu --}}
                        <div class="p-5 pb-4">
                            {{-- Baris Kategori & Toggle Aktif/Nonaktif --}}
                            <div class="flex items-center justify-between gap-2">
                                <span
                                    :class="space.status_aktif && space.status_persetujuan === 'disetujui'
                                        ? (space.category === 'Private' ? 'bg-[#D7F59E] text-[#1B3800]' : 'bg-[#94DD22]/45 text-[#1B3800]')
                                        : 'bg-[#EFEFE9] text-[#5C615A]'"
                                    class="px-3 py-0.5 rounded-full font-sans text-[11px] font-bold transition-colors"
                                    x-text="space.category"
                                ></span>

                                <template x-if="space.status_persetujuan === 'disetujui'">
                                    <form :action="space.status_aktif ? space.deactivate_url : space.activate_url" method="POST" class="inline-flex items-center">
                                        @csrf
                                        @method('PATCH')
                                        <button
                                            type="submit"
                                            :aria-label="space.status_aktif ? 'Nonaktifkan ruangan' : 'Aktifkan ruangan'"
                                            class="inline-flex items-center gap-2 cursor-pointer group/toggle"
                                        >
                                            <span
                                                :class="space.status_aktif ? 'text-[#1B3800]' : 'text-[#5C615A]'"
                                                class="font-sans text-[11px] font-bold transition-colors"
                                                x-text="space.status_aktif ? 'Aktif' : 'Nonaktif'"
                                            ></span>
                                            <span
                                                :class="space.status_aktif ? 'bg-[#1B3800]' : 'bg-[#DFDFD9]'"
                                                class="w-11 h-6 rounded-full p-0.5 inline-flex items-center transition-colors duration-250"
                                            >
                                                <span
                                                    :class="space.status_aktif ? 'translate-x-5 bg-[#94DD22]' : 'translate-x-0 bg-white'"
                                                    class="w-5 h-5 rounded-full shadow-xs transition-all duration-250"
                                                ></span>
                                            </span>
                                        </button>
                                    </form>
                                </template>

                                <template x-if="space.status_persetujuan !== 'disetujui'">
                                    <span
                                        :class="statusClass(space)"
                                        class="px-2.5 py-0.5 rounded-full font-sans text-[10px] font-bold"
                                        x-text="statusLabel(space)"
                                    ></span>
                                </template>
                            </div>

                            {{-- Judul, Deskripsi & Harga --}}
                            <h2
                                x-text="space.name"
                                :class="space.status_aktif && space.status_persetujuan === 'disetujui' ? 'text-[#1B3800]' : 'text-[#4A4E48]'"
                                class="mt-3.5 font-sans text-lg font-extrabold tracking-tight transition-colors"
                            ></h2>
                            <p x-text="space.desc" class="mt-1 font-body text-xs text-slate-500 leading-relaxed line-clamp-2"></p>
                            <p
                                :class="space.status_aktif && space.status_persetujuan === 'disetujui' ? 'text-[#1B3800]' : 'text-[#4A4E48]'"
                                class="mt-4 font-sans text-xl font-extrabold tracking-tight transition-colors"
                                x-text="`${formatRupiah(space.price)}/jam`"
                            ></p>
                        </div>
                    </div>

                    {{-- Footer Aksi: Edit Ruangan + Ikon Hapus --}}
                    <div class="px-5 pb-5">
                        <div class="pt-4 border-t border-slate-200/80 flex items-center gap-2.5">
                            <a
                                :href="space.edit_url"
                                :class="space.status_aktif && space.status_persetujuan === 'disetujui'
                                    ? 'border-[#1B3800]/25 hover:border-[#1B3800] hover:bg-[#F4F6EE] text-[#1B3800]'
                                    : 'border-slate-200 hover:border-slate-300 hover:bg-slate-50 text-[#4A4E48]'"
                                class="flex-1 py-2.5 px-4 rounded-full border inline-flex items-center justify-center gap-1.5 font-sans text-xs font-bold transition-colors"
                            >
                                <iconify-icon icon="lucide:pencil" width="14" height="14" class="shrink-0"></iconify-icon>
                                <span>Edit Ruangan</span>
                            </a>
                            <button
                                @click="deleteItem = space"
                                type="button"
                                aria-label="Hapus ruangan"
                                class="w-10 h-10 rounded-full border border-slate-200 hover:border-red-300 hover:bg-red-50 text-slate-600 hover:text-red-600 inline-flex items-center justify-center shrink-0 transition-colors cursor-pointer"
                            >
                                <iconify-icon icon="lucide:trash-2" width="15" height="15" class="block"></iconify-icon>
                            </button>
                        </div>
                    </div>
                </div>
            </template>
        </div>

        <div x-cloak x-show="filtered.length === 0" class="rounded-2xl border border-slate-200 bg-[#F4F6EE] p-8 text-center font-body text-xs text-slate-600">
            Tidak ada data ruangan yang ditemukan.
        </div>

        {{-- Pagination --}}
        <div x-show="filtered.length > 0" class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 font-body text-xs text-slate-500">
            <span x-text="`Menampilkan halaman ${page} dari ${totalPages} (${filtered.length} ruangan)`"></span>
            <div class="flex items-center gap-1.5">
                <button @click="if (page > 1) page--" :disabled="page === 1" type="button" class="px-3.5 py-1.5 rounded-full border border-slate-200 text-[#1B3800] font-semibold disabled:opacity-40 cursor-pointer">Sebelumnya</button>
                <template x-for="p in totalPages" :key="p">
                    <button @click="page = p" :class="page === p ? 'bg-[#1B3800] text-white border-[#1B3800]' : 'bg-white text-[#1B3800] border-slate-200'" type="button" class="w-8 h-8 rounded-full border font-bold cursor-pointer" x-text="p"></button>
                </template>
                <button @click="if (page < totalPages) page++" :disabled="page === totalPages" type="button" class="px-3.5 py-1.5 rounded-full border border-slate-200 text-[#1B3800] font-semibold disabled:opacity-40 cursor-pointer">Berikutnya</button>
            </div>
        </div>

        {{-- Modal Konfirmasi Hapus --}}
        <template x-teleport="body">
            <div x-cloak x-show="deleteItem" x-transition.opacity @click.self="deleteItem = null" class="fixed inset-0 z-50 flex items-center justify-center bg-black/55 backdrop-blur-xs p-4">
                <div x-show="deleteItem" x-transition class="w-full max-w-sm rounded-3xl bg-white p-6 text-center shadow-2xl space-y-4">
                    <h3 class="font-sans text-lg font-extrabold text-[#1B3800]">Hapus Ruangan?</h3>
                    <p class="font-body text-xs text-slate-600">Yakin ingin menghapus <strong x-text="deleteItem?.name"></strong>?</p>
                    <div class="grid grid-cols-2 gap-2.5">
                        <button @click="deleteItem = null" type="button" class="py-2.5 rounded-full border border-slate-300 font-sans text-xs font-bold text-[#1B3800] cursor-pointer">Batal</button>
                        <form :action="deleteItem?.delete_url" method="POST" class="w-full">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="w-full py-2.5 rounded-full bg-red-600 hover:bg-red-700 font-sans text-xs font-bold text-white cursor-pointer">Ya, Hapus</button>
                        </form>
                    </div>
                </div>
            </div>
        </template>
    </div>
@endsection
