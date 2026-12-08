@extends('layouts.admin')

@php
    $menus = $menus ?? [
        ['id' => 1, 'name' => 'Kopi Susu Gula Aren',     'category' => 'Kopi',          'price' => 32000, 'status' => 'Tersedia', 'image' => asset('images/latte.jpg')],
        ['id' => 2, 'name' => 'Butter Croissant',        'category' => 'Pastry',        'price' => 28000, 'status' => 'Tersedia', 'image' => asset('images/oricroissant.jpg')],
        ['id' => 3, 'name' => 'Chicken Katsu Rice Bowl', 'category' => 'Makanan Berat', 'price' => 48000, 'status' => 'Tersedia', 'image' => asset('images/katsu.jpg')],
        ['id' => 4, 'name' => 'Lychee Mint Iced Tea',    'category' => 'Non-Kopi',      'price' => 28000, 'status' => 'Habis',    'image' => asset('images/lctea.jpg')],
    ];

    $packages = $packages ?? [
        ['id' => 101, 'name' => 'Fresh Focus Combo', 'category' => 'Paket', 'price' => 50000, 'status' => 'Tersedia', 'image' => asset('images/sandwich.jpg')],
        ['id' => 102, 'name' => 'Paket Brain Fuel',  'category' => 'Paket', 'price' => 55000, 'status' => 'Tersedia', 'image' => asset('images/katsu.jpg')],
    ];
@endphp

@section('title', 'Manajemen Menu dan Paket — Admin Pangrango Space')

@section('content')
    <div
        x-data="{
            tab: 'menus',
            search: '',
            category: 'all',
            status: 'all',
            page: 1,
            perPage: 3,
            catModal: false,
            newCategory: '',
            categories: ['Kopi', 'Non-Kopi', 'Pastry', 'Makanan Berat', 'Snack'],
            menus: @js($menus),
            packages: @js($packages),
            formatRupiah(n) { return 'Rp' + new Intl.NumberFormat('id-ID').format(Number(n) || 0); },
            get activeList() { return this.tab === 'menus' ? this.menus : this.packages; },
            get filtered() {
                const q = this.search.trim().toLowerCase();
                return this.activeList.filter((m) =>
                    (this.category === 'all' || m.category === this.category) &&
                    (this.status === 'all' || m.status === this.status) &&
                    (!q || m.name.toLowerCase().includes(q))
                );
            },
            get totalPages() { return Math.max(1, Math.ceil(this.filtered.length / this.perPage)); },
            get paginated() {
                const s = (this.page - 1) * this.perPage;
                return this.filtered.slice(s, s + this.perPage);
            },
            removeItem(id) {
                if (this.tab === 'menus') this.menus = this.menus.filter((m) => m.id !== id);
                else this.packages = this.packages.filter((p) => p.id !== id);
            },
            saveCategory() {
                const v = this.newCategory.trim();
                if (v && !this.categories.includes(v)) this.categories.push(v);
                this.newCategory = '';
                this.catModal = false;
            }
        }"
        @keydown.escape.window="catModal = false"
        class="space-y-6"
    >
        {{-- Header & Switcher Daftar Menu / Paket Menu --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">Manajemen Menu dan Paket</h1>
                <p class="mt-0.5 font-body text-xs sm:text-sm text-slate-600">Kelola kategori menu, daftar menu F&amp;B beserta gambar, dan paket menu coworking</p>
            </div>

            <div class="inline-flex items-center gap-2 shrink-0">
                <button @click="tab = 'menus'; page = 1" :class="tab === 'menus' ? 'bg-[#1B3800] text-white' : 'bg-[#F4F6EE] text-[#1B3800]'" class="px-4 py-2 rounded-full text-xs font-bold cursor-pointer">Daftar Menu</button>
                <button @click="tab = 'packages'; page = 1" :class="tab === 'packages' ? 'bg-[#1B3800] text-white' : 'bg-[#F4F6EE] text-[#1B3800]'" class="px-4 py-2 rounded-full text-xs font-bold cursor-pointer">Paket Menu</button>
            </div>
        </div>

        {{-- Toolbar Filter & Tombol Tambah --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-3 flex flex-wrap items-center justify-between gap-2.5">
            <div class="flex flex-wrap items-center gap-2 flex-1">
                <input x-model="search" @input="page = 1" type="search" placeholder="Cari nama menu..." class="px-4 py-2 rounded-full bg-[#F4F6EE] text-xs min-w-[180px] focus:outline-none focus:ring-2 focus:ring-[#94DD22]">

                <select x-model="category" @change="page = 1" class="px-3.5 py-2 rounded-full bg-[#F4F6EE] text-xs font-semibold text-[#1B3800] cursor-pointer">
                    <option value="all">Semua Kategori</option>
                    <template x-for="c in categories" :key="c"><option :value="c" x-text="c"></option></template>
                </select>

                <select x-model="status" @change="page = 1" class="px-3.5 py-2 rounded-full bg-[#F4F6EE] text-xs font-semibold text-[#1B3800] cursor-pointer">
                    <option value="all">Semua Status</option>
                    <option value="Tersedia">Tersedia</option>
                    <option value="Habis">Habis</option>
                </select>
            </div>

            <div class="flex items-center gap-2">
                <button @click="catModal = true" type="button" class="px-4 py-2 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans text-xs font-extrabold cursor-pointer">
                    + Tambah Kategori
                </button>
                <a href="{{ route('admin.menus.create') }}" class="px-4 py-2 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans text-xs font-extrabold">
                    + Tambah Menu
                </a>
            </div>
        </div>

        {{-- Tabel Menu --}}
        <div class="rounded-2xl border border-slate-200 bg-white overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[620px]">
                <thead>
                    <tr class="bg-[#F4F6EE] text-[#1B3800] font-sans text-xs font-bold">
                        <th class="py-3.5 px-5 w-16"></th>
                        <th class="py-3.5 px-4">Nama Menu</th>
                        <th class="py-3.5 px-4">Kategori</th>
                        <th class="py-3.5 px-4">Harga</th>
                        <th class="py-3.5 px-4">Status</th>
                        <th class="py-3.5 px-5">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 font-body text-xs">
                    <template x-for="item in paginated" :key="item.id">
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-3.5 px-5"><img :src="item.image" :alt="item.name" class="w-10 h-10 rounded-xl object-cover"></td>
                            <td class="py-3.5 px-4 font-sans font-bold text-[#1B3800]" x-text="item.name"></td>
                            <td class="py-3.5 px-4 text-slate-600" x-text="item.category"></td>
                            <td class="py-3.5 px-4 font-mono font-bold text-[#1B3800]" x-text="formatRupiah(item.price)"></td>
                            <td class="py-3.5 px-4">
                                <span :class="item.status === 'Tersedia' ? 'bg-[#D7F59E] text-[#1B3800]' : 'bg-slate-200 text-slate-600'" class="px-3 py-1 rounded-full text-[11px] font-bold" x-text="item.status"></span>
                            </td>
                            <td class="py-3.5 px-5 space-x-1.5">
                                <a href="{{ route('admin.menus.create') }}" class="inline-block px-3.5 py-1 rounded-full border border-slate-200 hover:bg-[#F4F6EE] text-xs font-bold text-[#1B3800]">Edit</a>
                                <button @click="removeItem(item.id)" type="button" class="px-3.5 py-1 rounded-full border border-red-200 hover:bg-red-50 text-xs font-bold text-red-600 cursor-pointer">Hapus</button>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <div class="flex items-center justify-between text-xs text-slate-500">
            <span x-text="`Menampilkan halaman ${page} dari ${totalPages}`"></span>
            <div class="flex items-center gap-1.5">
                <button @click="if (page > 1) page--" :disabled="page === 1" class="px-3.5 py-1.5 rounded-full border border-slate-200 text-[#1B3800] font-semibold disabled:opacity-40 cursor-pointer">Sebelumnya</button>
                <template x-for="p in totalPages" :key="p">
                    <button @click="page = p" :class="page === p ? 'bg-[#1B3800] text-white border-[#1B3800]' : 'bg-white text-[#1B3800] border-slate-200'" class="w-8 h-8 rounded-full border font-bold cursor-pointer" x-text="p"></button>
                </template>
                <button @click="if (page < totalPages) page++" :disabled="page === totalPages" class="px-3.5 py-1.5 rounded-full border border-slate-200 text-[#1B3800] font-semibold disabled:opacity-40 cursor-pointer">Berikutnya</button>
            </div>
        </div>

        {{-- Modal Tambah Kategori --}}
        <template x-teleport="body">
            <div x-cloak x-show="catModal" x-transition.opacity @click.self="catModal = false" class="fixed inset-0 z-50 flex items-center justify-center bg-black/55 backdrop-blur-xs p-4">
                <div x-show="catModal" x-transition class="w-full max-w-sm rounded-3xl bg-white p-6 shadow-2xl space-y-4">
                    <h3 class="font-sans text-lg font-extrabold text-[#1B3800]">Tambah Kategori Menu</h3>
                    <input x-model="newCategory" type="text" placeholder="Contoh: Minuman Dingin" class="w-full px-4 py-2.5 rounded-full border border-slate-300 text-xs focus:outline-none focus:border-[#94DD22]">
                    <div class="grid grid-cols-2 gap-2.5">
                        <button @click="catModal = false" type="button" class="py-2.5 rounded-full border border-slate-300 text-xs font-bold text-[#1B3800] cursor-pointer">Batal</button>
                        <button @click="saveCategory()" type="button" class="py-2.5 rounded-full bg-[#1B3800] text-xs font-bold text-white cursor-pointer">Simpan</button>
                    </div>
                </div>
            </div>
        </template>
    </div>
@endsection