@extends('layouts.admin')

@php
    $spaces = $spaces ?? [
        ['id' => 1, 'name' => 'Private Room — Saga',   'category' => 'Private', 'seats' => 8, 'price' => 150000, 'desc' => 'Smart TV 55", Whiteboard, Wi-Fi 600 Mbps',    'image' => asset('images/private.jpg'), 'active' => true],
        ['id' => 2, 'name' => 'Dedicated Corner',      'category' => 'Shared',  'seats' => 8, 'price' => 35000,  'desc' => 'Meja ergonomis, colokan tiap kursi, loker',    'image' => asset('images/chill.jpg'),   'active' => true],
        ['id' => 3, 'name' => 'Private Room — Gede',   'category' => 'Private', 'seats' => 6, 'price' => 135000, 'desc' => 'Ruang rapat akustik + proyektor & kopi',      'image' => asset('images/private.jpg'), 'active' => true],
        ['id' => 4, 'name' => 'Shared Desk B',         'category' => 'Shared',  'seats' => 6, 'price' => 12000,  'desc' => 'Meja ergonomis dekat taman indoor + monitor', 'image' => asset('images/share.jpg'),   'active' => true],
    ];
@endphp

@section('title', 'Manajemen Ruangan — Admin Pangrango Space')

@section('content')
    <div
        x-data="{
            search: '',
            type: 'all',
            page: 1,
            perPage: 3,
            deleteItem: null,
            spaces: @js($spaces),
            formatRupiah(n) { return 'Rp' + new Intl.NumberFormat('id-ID').format(Number(n) || 0); },
            get filtered() {
                const q = this.search.trim().toLowerCase();
                return this.spaces.filter((s) =>
                    (this.type === 'all' || s.category === this.type) &&
                    (!q || s.name.toLowerCase().includes(q) || s.desc.toLowerCase().includes(q))
                );
            },
            get totalPages() { return Math.max(1, Math.ceil(this.filtered.length / this.perPage)); },
            get paginated() {
                const start = (this.page - 1) * this.perPage;
                return this.filtered.slice(start, start + this.perPage);
            },
            toggleStatus(space) {
                space.active = !space.active;
            },
            confirmDelete() {
                this.spaces = this.spaces.filter((s) => s.id !== this.deleteItem.id);
                this.deleteItem = null;
                if (this.page > this.totalPages) this.page = this.totalPages;
            }
        }"
        @keydown.escape.window="deleteItem = null"
        class="space-y-6"
    >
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
        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            <template x-for="space in paginated" :key="space.id">
                <article class="rounded-3xl border border-slate-200 bg-white overflow-hidden shadow-xs flex flex-col justify-between">
                    <div>
                        <div class="relative aspect-[16/10] bg-slate-100 overflow-hidden">
                            <img :src="space.image" :alt="space.name" :class="!space.active && 'grayscale opacity-65'" class="w-full h-full object-cover transition-all duration-200">
                            <span
                                :class="space.active ? 'bg-[#D7F59E] text-[#1B3800]' : 'bg-slate-800/80 text-white'"
                                class="absolute top-3 right-3 px-2.5 py-0.5 rounded-full text-[11px] font-bold shadow-xs"
                                x-text="space.active ? 'Aktif' : 'Nonaktif'"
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
                            <p x-text="space.desc" class="mt-1 font-body text-[11px] text-slate-500 leading-relaxed"></p>
                            <p class="mt-3 font-sans text-lg font-extrabold text-[#1B3800]" x-text="`${formatRupiah(space.price)}/jam`"></p>
                        </div>
                    </div>

                    <div class="px-5 pb-5 grid grid-cols-3 gap-2">
                        <a href="{{ route('admin.spaces.create') }}" class="py-2 rounded-full border border-slate-200 hover:bg-[#F4F6EE] text-center font-sans text-xs font-bold text-[#1B3800] transition-colors">
                            Edit
                        </a>
                        <button
                            @click="toggleStatus(space)"
                            type="button"
                            :class="space.active
                                ? 'border-amber-200 bg-amber-50/70 hover:bg-amber-100 text-amber-800'
                                : 'border-[#C3E69A] bg-[#E9F9CE] hover:bg-[#D7F59E] text-[#1B3800]'"
                            class="py-2 rounded-full border text-center font-sans text-xs font-bold cursor-pointer transition-colors"
                            x-text="space.active ? 'Nonaktif' : 'Aktif'"
                        ></button>
                        <button @click="deleteItem = space" type="button" class="py-2 rounded-full border border-red-200 hover:bg-red-50 text-center font-sans text-xs font-bold text-red-600 cursor-pointer transition-colors">
                            Hapus
                        </button>
                    </div>
                </article>
            </template>
        </div>

        {{-- Pagination --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 font-body text-xs text-slate-500">
            <span x-text="`Menampilkan halaman ${page} dari ${totalPages}`"></span>
            <div class="flex items-center gap-1.5">
                <button @click="if (page > 1) page--" :disabled="page === 1" class="px-3.5 py-1.5 rounded-full border border-slate-200 text-[#1B3800] font-semibold disabled:opacity-40 cursor-pointer">Sebelumnya</button>
                <template x-for="p in totalPages" :key="p">
                    <button @click="page = p" :class="page === p ? 'bg-[#1B3800] text-white border-[#1B3800]' : 'bg-white text-[#1B3800] border-slate-200'" class="w-8 h-8 rounded-full border font-bold cursor-pointer" x-text="p"></button>
                </template>
                <button @click="if (page < totalPages) page++" :disabled="page === totalPages" class="px-3.5 py-1.5 rounded-full border border-slate-200 text-[#1B3800] font-semibold disabled:opacity-40 cursor-pointer">Berikutnya</button>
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
                        <button @click="confirmDelete()" type="button" class="py-2.5 rounded-full bg-red-600 hover:bg-red-700 font-sans text-xs font-bold text-white cursor-pointer">Ya, Hapus</button>
                    </div>
                </div>
            </div>
        </template>
    </div>
@endsection