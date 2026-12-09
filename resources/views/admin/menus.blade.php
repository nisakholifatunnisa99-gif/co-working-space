@extends('layouts.admin')

@php
    $menus = $menus ?? [];
    $packages = $packages ?? [];
    $categories = $categories ?? [];
    $activeTab = $activeTab ?? 'menus';

    $menuPageConfig = [
        'tab'        => $activeTab,
        'categories' => $categories,
        'menus'      => $menus,
        'packages'   => $packages,
    ];
@endphp

@section('title', 'Manajemen Menu dan Paket — Admin Pangrango Space')

@section('content')
    <script type="application/json" id="admin-menus-config">@json($menuPageConfig)</script>

    <div
        x-data="{
            tab: 'menus',
            search: '',
            category: 'all',
            status: 'all',
            page: 1,
            perPage: 6,
            catModal: false,
            newCategory: '',
            categories: [],
            menus: [],
            packages: [],
            init() {
                const el = document.getElementById('admin-menus-config');
                if (el) {
                    const cfg = JSON.parse(el.textContent || '{}');
                    this.tab = cfg.tab === 'packages' ? 'packages' : 'menus';
                    this.categories = Array.isArray(cfg.categories) ? cfg.categories : [];
                    this.menus = Array.isArray(cfg.menus) ? cfg.menus : [];
                    this.packages = Array.isArray(cfg.packages) ? cfg.packages : [];
                }
            },
            formatRupiah(n) { return 'Rp' + new Intl.NumberFormat('id-ID').format(Number(n) || 0); },
            get activeList() { return this.tab === 'menus' ? this.menus : this.packages; },
            get filtered() {
                const q = this.search.trim().toLowerCase();
                return this.activeList.filter((m) =>
                    (this.category === 'all' || m.category === this.category) &&
                    (this.status === 'all' || m.status === this.status) &&
                    (!q || m.name.toLowerCase().includes(q) || (m.subtitle || '').toLowerCase().includes(q))
                );
            },
            get totalPages() { return Math.max(1, Math.ceil(this.filtered.length / this.perPage)); },
            get paginated() {
                const s = (this.page - 1) * this.perPage;
                return this.filtered.slice(s, s + this.perPage);
            },
            switchTab(nextTab) {
                this.tab = nextTab;
                this.category = 'all';
                this.page = 1;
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
                <button @click="switchTab('menus')" :class="tab === 'menus' ? 'bg-[#1B3800] text-white' : 'bg-[#F4F6EE] text-[#1B3800]'" class="px-4 py-2 rounded-full text-xs font-bold cursor-pointer">
                    Daftar Menu (<span x-text="menus.length"></span>)
                </button>
                <button @click="switchTab('packages')" :class="tab === 'packages' ? 'bg-[#1B3800] text-white' : 'bg-[#F4F6EE] text-[#1B3800]'" class="px-4 py-2 rounded-full text-xs font-bold cursor-pointer">
                    Paket Menu (<span x-text="packages.length"></span>)
                </button>
            </div>
        </div>

        @if (session('success'))
            <div class="p-3.5 rounded-2xl bg-lime-50 border border-[#C3E69A] text-xs font-semibold text-[#1B3800] flex items-center gap-2">
                <iconify-icon icon="lucide:check-circle-2" width="16" height="16" class="text-[#5b8e09] shrink-0"></iconify-icon>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        {{-- Toolbar Filter & Tombol Tambah --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-3 flex flex-wrap items-center justify-between gap-2.5">
            <div class="flex flex-wrap items-center gap-2 flex-1">
                <input x-model="search" @input="page = 1" type="search" :placeholder="tab === 'menus' ? 'Cari nama menu...' : 'Cari nama paket...'" class="px-4 py-2 rounded-full bg-[#F4F6EE] text-xs min-w-[180px] focus:outline-none focus:ring-2 focus:ring-[#94DD22]">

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

        {{-- Tabel Menu / Paket --}}
        <div class="rounded-2xl border border-slate-200 bg-white overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[660px]">
                <thead>
                    <tr class="bg-[#F4F6EE] text-[#1B3800] font-sans text-xs font-bold">
                        <th class="py-3.5 px-5 w-16"></th>
                        <th class="py-3.5 px-4" x-text="tab === 'menus' ? 'Nama Menu' : 'Nama Paket'"></th>
                        <th class="py-3.5 px-4">Kategori</th>
                        <th class="py-3.5 px-4">Harga</th>
                        <th class="py-3.5 px-4">Status</th>
                        <th class="py-3.5 px-5">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 font-body text-xs">
                    <template x-for="item in paginated" :key="`${tab}-${item.id}`">
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-3.5 px-5"><img :src="item.image" :alt="item.name" class="w-10 h-10 rounded-xl object-cover"></td>
                            <td class="py-3.5 px-4">
                                <p class="font-sans font-bold text-[#1B3800]" x-text="item.name"></p>
                                <p x-show="item.subtitle" class="text-[11px] text-slate-500 mt-0.5 line-clamp-1" x-text="item.subtitle"></p>
                            </td>
                            <td class="py-3.5 px-4 text-slate-600" x-text="item.category"></td>
                            <td class="py-3.5 px-4 font-mono">
                                <template x-if="item.promo_price !== null">
                                    <div>
                                        <span class="font-bold text-[#1B3800]" x-text="formatRupiah(item.promo_price)"></span>
                                        <span class="block text-[10px] text-slate-400 line-through" x-text="formatRupiah(item.price)"></span>
                                    </div>
                                </template>
                                <template x-if="item.promo_price === null">
                                    <span class="font-bold text-[#1B3800]" x-text="formatRupiah(item.price)"></span>
                                </template>
                            </td>
                            <td class="py-3.5 px-4">
                                <span :class="item.status === 'Tersedia' ? 'bg-[#D7F59E] text-[#1B3800]' : 'bg-slate-200 text-slate-600'" class="px-3 py-1 rounded-full text-[11px] font-bold" x-text="item.status"></span>
                            </td>
                            <td class="py-3.5 px-5 whitespace-nowrap">
                                <a :href="item.edit_url" class="inline-block px-4 py-1.5 rounded-full border border-slate-200 hover:bg-[#F4F6EE] text-xs font-bold text-[#1B3800]">
                                    Edit
                                </a>
                            </td>
                        </tr>
                    </template>
                    <tr x-cloak x-show="filtered.length === 0">
                        <td colspan="6" class="py-10 px-5 text-center text-slate-500">
                            Tidak ada data yang cocok dengan filter pencarian.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <div class="flex items-center justify-between text-xs text-slate-500">
            <span x-text="`Menampilkan halaman ${page} dari ${totalPages} (${filtered.length} item)`"></span>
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
