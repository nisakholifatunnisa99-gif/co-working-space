@extends(app(\App\Services\RolePermissionService::class)->layoutForUser(auth()->user(), 'layouts.admin'))

@php
    $menus = $menus ?? [];
    $packages = $packages ?? [];
    $categoryNames = $categoryNames ?? [];
    $activeTab = $activeTab ?? 'menus';
    $permService = app(\App\Services\RolePermissionService::class);
    $userRole = (string) (auth()->user()?->peran ?? \App\Models\Pengguna::PERAN_ADMIN);
    $canCreateCategory = $permService->hasPermission($userRole, 'manajemen_menu_paket', 'C');
    $canCreateMenu = $permService->hasPermission($userRole, 'manajemen_menu_paket', 'C');
    $canUpdateMenu = $permService->hasPermission($userRole, 'manajemen_menu_paket', 'U');
    $canDeleteMenu = $permService->hasPermission($userRole, 'manajemen_menu_paket', 'D');
@endphp

@section('title', 'Manajemen Menu dan Paket — Admin Pangrango Space')

@section('content')
    <div
        x-data="{
            tab: @js($activeTab),
            viewMode: 'table',
            search: '',
            category: 'all',
            status: 'all',
            page: 1,
            perPage: 6,
            catModal: false,
            deleteItem: null,
            categories: @js($categoryNames),
            menus: @js($menus),
            packages: @js($packages),
            formatRupiah(n) { return 'Rp' + new Intl.NumberFormat('id-ID').format(Number(n) || 0); },
            get activeList() { return this.tab === 'menus' ? this.menus : this.packages; },
            get filtered() {
                const q = this.search.trim().toLowerCase();
                return this.activeList.filter((m) =>
                    (this.category === 'all' || m.category === this.category) &&
                    (this.status === 'all' || m.status === this.status) &&
                    (!q || m.name.toLowerCase().includes(q) || (m.items_summary || '').toLowerCase().includes(q))
                );
            },
            get totalPages() { return Math.max(1, Math.ceil(this.filtered.length / this.perPage)); },
            get paginated() {
                const s = (this.page - 1) * this.perPage;
                return this.filtered.slice(s, s + this.perPage);
            },
            approvalLabel(item) {
                if (item.status_persetujuan === 'menunggu') return 'Menunggu Owner';
                if (item.status_persetujuan === 'ditolak') return 'Ditolak';
                return null;
            }
        }"
        @keydown.escape.window="catModal = false; deleteItem = null"
        class="space-y-6"
    >
        {{-- Flash Messages --}}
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

        @if ($errors->any())
            <div class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-xs font-body text-red-700">
                {{ $errors->first() }}
            </div>
        @endif

        {{-- Header & Switcher Daftar Menu / Paket Menu --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">Manajemen Menu dan Paket</h1>
                <p class="mt-0.5 font-body text-xs sm:text-sm text-slate-600">Kelola kategori menu, daftar menu F&amp;B beserta gambar, dan paket menu coworking</p>
            </div>

            <div class="grid grid-cols-2 sm:inline-flex items-center gap-2 w-full sm:w-auto shrink-0">
                <button @click="tab = 'menus'; category = 'all'; page = 1" :class="tab === 'menus' ? 'bg-[#1B3800] text-white' : 'bg-[#F4F6EE] text-[#1B3800]'" type="button" class="w-full sm:w-auto text-center px-4 py-2 rounded-full text-xs font-bold cursor-pointer">
                    Daftar Menu (<span x-text="menus.length"></span>)
                </button>
                <button @click="tab = 'packages'; category = 'all'; page = 1" :class="tab === 'packages' ? 'bg-[#1B3800] text-white' : 'bg-[#F4F6EE] text-[#1B3800]'" type="button" class="w-full sm:w-auto text-center px-4 py-2 rounded-full text-xs font-bold cursor-pointer">
                    Paket Menu (<span x-text="packages.length"></span>)
                </button>
            </div>
        </div>

        {{-- Toolbar Filter & Tombol Tambah --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-3 flex flex-col lg:flex-row lg:items-center justify-between gap-2.5">
            <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2 w-full lg:flex-1">
                <input x-model="search" @input="page = 1" type="search" :placeholder="tab === 'menus' ? 'Cari nama menu...' : 'Cari nama paket atau isi menu...'" class="col-span-2 sm:col-span-1 w-full sm:w-auto sm:flex-1 px-4 py-2 rounded-full bg-[#F4F6EE] text-xs sm:min-w-[180px] focus:outline-none focus:ring-2 focus:ring-[#94DD22]">

                <select x-model="category" @change="page = 1" class="w-full sm:w-auto px-3.5 py-2 rounded-full bg-[#F4F6EE] text-xs font-semibold text-[#1B3800] cursor-pointer">
                    <option value="all">Semua Kategori</option>
                    <template x-for="c in categories" :key="c"><option :value="c" x-text="c"></option></template>
                </select>

                <select x-model="status" @change="page = 1" class="w-full sm:w-auto px-3.5 py-2 rounded-full bg-[#F4F6EE] text-xs font-semibold text-[#1B3800] cursor-pointer">
                    <option value="all">Semua Status</option>
                    <option value="Tersedia">Tersedia</option>
                    <option value="Habis">Habis</option>
                    <option value="Menunggu Owner">Menunggu Owner</option>
                    <option value="Ditolak">Ditolak</option>
                </select>
            </div>

            <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2 w-full lg:w-auto">
                @if ($canCreateCategory)
                    <button @click="catModal = true" type="button" class="col-span-2 sm:col-span-1 w-full sm:w-auto text-center px-4 py-2 rounded-full border border-slate-200 bg-[#F4F6EE] hover:bg-[#D7F59E] active:scale-95 text-[#1B3800] font-sans text-xs font-extrabold transition-all cursor-pointer">
                        + Tambah Kategori
                    </button>
                @endif
                @if ($canCreateMenu)
                    <a href="{{ route('admin.menus.create', ['type' => 'menu']) }}" class="w-full sm:w-auto text-center px-4 py-2 rounded-full bg-[#94DD22] hover:bg-[#83CA10] active:scale-95 text-[#1B3800] font-sans text-xs font-extrabold transition-all">
                        + Tambah Menu
                    </a>
                    <a href="{{ route('admin.menus.create', ['type' => 'paket']) }}" class="w-full sm:w-auto text-center px-4 py-2 rounded-full bg-[#1B3800] hover:bg-[#274f02] active:scale-95 text-white font-sans text-xs font-extrabold transition-all">
                        + Tambah Paket
                    </a>
                @endif
                <div class="col-span-2 sm:col-span-1 flex justify-end">
                    @include('partials.view-mode-toggle', ['model' => 'viewMode', 'label' => 'Tampilan menu dan paket'])
                </div>
            </div>
        </div>

        {{-- Tabel Menu / Paket --}}
        <div x-show="viewMode === 'table'" class="rounded-2xl border border-slate-200 bg-white overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[650px]">
                <thead>
                    <tr class="bg-[#F4F6EE] text-[#1B3800] font-sans text-xs font-bold">
                        <th class="py-3.5 px-5 w-16"></th>
                        <th class="py-3.5 px-4" x-text="tab === 'menus' ? 'Nama Menu' : 'Nama Paket & Isi'"></th>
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
                                <p x-show="item.items_summary" class="text-[11px] text-slate-500 mt-0.5" x-text="item.items_summary"></p>
                            </td>
                            <td class="py-3.5 px-4 text-slate-600" x-text="item.category"></td>
                            <td class="py-3.5 px-4 font-mono font-bold text-[#1B3800]">
                                <span x-text="formatRupiah(item.price)"></span>
                                <span x-show="item.promo_price !== null && item.promo_price < item.original_price" class="block text-[10px] text-slate-400 line-through" x-text="formatRupiah(item.original_price)"></span>
                            </td>
                            <td class="py-3.5 px-4">
                                <span
                                    :class="{
                                        'bg-[#D7F59E] text-[#1B3800]': item.status === 'Tersedia',
                                        'bg-amber-100 text-amber-800': item.status === 'Menunggu Owner' || item.status === 'Menunggu Edit Owner' || item.status === 'Menunggu Hapus Owner',
                                        'bg-red-100 text-red-700': item.status === 'Ditolak',
                                        'bg-slate-200 text-slate-600': item.status === 'Habis'
                                    }"
                                    class="px-3 py-1 rounded-full text-[11px] font-bold"
                                    x-text="item.status"
                                ></span>
                            </td>
                            <td class="py-3.5 px-5 space-x-1.5 whitespace-nowrap">
                                @if ($canUpdateMenu)
                                    <a :href="item.edit_url" class="inline-block px-3.5 py-1 rounded-full border border-slate-200 hover:bg-[#F4F6EE] hover:border-[#1B3800]/40 active:bg-[#D7F59E] active:border-[#1B3800] active:scale-95 text-xs font-bold text-[#1B3800] transition-all duration-150">Edit</a>
                                @endif
                                @if ($canDeleteMenu)
                                    <button @click="deleteItem = item" type="button" class="px-3.5 py-1 rounded-full border border-red-200 hover:bg-red-50 hover:border-red-300 active:bg-red-100 active:border-red-400 active:scale-95 text-xs font-bold text-red-600 transition-all duration-150 cursor-pointer">Hapus</button>
                                @endif
                                @if (! $canUpdateMenu && ! $canDeleteMenu)
                                    <span class="text-[11px] text-slate-400">Hanya Lihat</span>
                                @endif
                            </td>
                        </tr>
                    </template>
                    <tr x-cloak x-show="filtered.length === 0">
                        <td colspan="6" class="py-10 px-5 text-center text-slate-500">
                            Belum ada data yang cocok dengan filter.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        {{-- Mode Kartu Grid Menu / Paket --}}
        <div x-cloak x-show="viewMode === 'grid'" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            <template x-for="item in paginated" :key="`card-${tab}-${item.id}`">
                <article class="rounded-2xl border border-slate-200 bg-white overflow-hidden flex flex-col justify-between shadow-2xs hover:border-[#C3E69A] transition-colors">
                    <div>
                        <div class="relative aspect-[16/9] bg-[#F4F6EE] overflow-hidden">
                            <img :src="item.image" :alt="item.name" class="w-full h-full object-cover">
                            <span
                                :class="{
                                    'bg-[#D7F59E] text-[#1B3800]': item.status === 'Tersedia',
                                    'bg-amber-100 text-amber-800': item.status === 'Menunggu Owner' || item.status === 'Menunggu Edit Owner' || item.status === 'Menunggu Hapus Owner',
                                    'bg-red-100 text-red-700': item.status === 'Ditolak',
                                    'bg-slate-200 text-slate-600': item.status === 'Habis'
                                }"
                                class="absolute top-3 right-3 px-3 py-1 rounded-full text-[11px] font-bold shadow-2xs"
                                x-text="item.status"
                            ></span>
                        </div>
                        <div class="p-4 space-y-1.5">
                            <span class="inline-block px-2.5 py-0.5 rounded-full bg-[#F4F6EE] text-[#1B3800] font-sans text-[10px] font-bold" x-text="item.category"></span>
                            <h3 class="font-sans text-base font-extrabold text-[#1B3800] leading-snug" x-text="item.name"></h3>
                            <p x-show="item.items_summary" class="text-[11px] text-slate-500 leading-relaxed" x-text="item.items_summary"></p>
                            <div class="pt-1 flex items-baseline gap-2">
                                <span class="font-mono text-base font-extrabold text-[#1B3800]" x-text="formatRupiah(item.price)"></span>
                                <span x-show="item.promo_price !== null && item.promo_price < item.original_price" class="font-mono text-[11px] text-slate-400 line-through" x-text="formatRupiah(item.original_price)"></span>
                            </div>
                        </div>
                    </div>
                    <div class="px-4 pb-4 pt-2 border-t border-slate-100 flex items-center gap-2">
                        @if ($canUpdateMenu)
                            <a :href="item.edit_url" class="flex-1 text-center py-2 px-3 rounded-full border border-slate-200 hover:bg-[#F4F6EE] hover:border-[#1B3800]/40 active:bg-[#D7F59E] active:border-[#1B3800] active:scale-95 text-xs font-bold text-[#1B3800] transition-all duration-150">Edit</a>
                        @endif
                        @if ($canDeleteMenu)
                            <button @click="deleteItem = item" type="button" class="px-4 py-2 rounded-full border border-red-200 hover:bg-red-50 hover:border-red-300 active:bg-red-100 active:border-red-400 active:scale-95 text-xs font-bold text-red-600 transition-all duration-150 cursor-pointer">Hapus</button>
                        @endif
                        @if (! $canUpdateMenu && ! $canDeleteMenu)
                            <span class="text-[11px] text-slate-400">Hanya Lihat</span>
                        @endif
                    </div>
                </article>
            </template>
            <div x-cloak x-show="filtered.length === 0" class="sm:col-span-2 lg:col-span-3 rounded-2xl border border-dashed border-slate-200 bg-white py-10 px-5 text-center text-xs text-slate-500">
                Belum ada data yang cocok dengan filter.
            </div>
        </div>

        {{-- Pagination --}}
        <div x-show="filtered.length > 0" class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-slate-500">
            <span x-text="`Menampilkan halaman ${page} dari ${totalPages} (${filtered.length} item)`"></span>
            <div class="flex flex-wrap items-center gap-1.5">
                <button @click="if (page > 1) page--" :disabled="page === 1" type="button" class="h-8 px-3.5 rounded-full border border-slate-200 text-[#1B3800] font-semibold disabled:opacity-40 cursor-pointer">Sebelumnya</button>
                <template x-for="p in totalPages" :key="p">
                    <button @click="page = p" :class="page === p ? 'bg-[#1B3800] text-white border-[#1B3800]' : 'bg-white text-[#1B3800] border-slate-200'" type="button" class="w-8 h-8 aspect-square shrink-0 rounded-full border font-bold inline-flex items-center justify-center cursor-pointer" x-text="p"></button>
                </template>
                <button @click="if (page < totalPages) page++" :disabled="page === totalPages" type="button" class="h-8 px-3.5 rounded-full border border-slate-200 text-[#1B3800] font-semibold disabled:opacity-40 cursor-pointer">Berikutnya</button>
            </div>
        </div>

        {{-- Modal Tambah Kategori --}}
        <template x-teleport="body">
            <div x-cloak x-show="catModal" x-transition.opacity @click.self="catModal = false" class="fixed inset-0 z-50 flex items-center justify-center bg-black/55 backdrop-blur-xs p-4">
                <form action="{{ route('admin.categories.store') }}" method="POST" x-show="catModal" x-transition class="w-full max-w-sm rounded-3xl bg-white p-6 shadow-2xl space-y-4">
                    @csrf
                    <h3 class="font-sans text-lg font-extrabold text-[#1B3800]">Tambah Kategori Menu</h3>
                    <input name="nama_kategori" type="text" required placeholder="Contoh: Minuman Dingin" class="w-full px-4 py-2.5 rounded-full border border-slate-300 text-xs focus:outline-none focus:border-[#94DD22]">
                    <div class="grid grid-cols-2 gap-2.5">
                        <button @click="catModal = false" type="button" class="py-2.5 rounded-full border border-slate-300 text-xs font-bold text-[#1B3800] cursor-pointer">Batal</button>
                        <button type="submit" class="py-2.5 rounded-full bg-[#1B3800] text-xs font-bold text-white cursor-pointer">Simpan</button>
                    </div>
                </form>
            </div>
        </template>

        {{-- Modal Konfirmasi Hapus --}}
        <template x-teleport="body">
            <div x-cloak x-show="deleteItem" x-transition.opacity @click.self="deleteItem = null" class="fixed inset-0 z-50 flex items-center justify-center bg-black/55 backdrop-blur-xs p-4">
                <div x-show="deleteItem" x-transition class="w-full max-w-sm rounded-3xl bg-white p-6 text-center shadow-2xl space-y-4">
                    <h3 class="font-sans text-lg font-extrabold text-[#1B3800]" x-text="tab === 'menus' ? 'Ajukan Hapus Menu?' : 'Ajukan Hapus Paket Menu?'"></h3>
                    <p class="font-body text-xs text-slate-600">Pengajuan penghapusan <strong x-text="deleteItem?.name"></strong> akan dikirim ke Owner untuk disetujui terlebih dahulu.</p>
                    <div class="grid grid-cols-2 gap-2.5">
                        <button @click="deleteItem = null" type="button" class="py-2.5 rounded-full border border-slate-300 font-sans text-xs font-bold text-[#1B3800] cursor-pointer">Batal</button>
                        <form :action="deleteItem?.delete_url" method="POST" class="w-full">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="w-full py-2.5 rounded-full bg-red-600 hover:bg-red-700 font-sans text-xs font-bold text-white cursor-pointer">Ya, Ajukan Hapus</button>
                        </form>
                    </div>
                </div>
            </div>
        </template>
    </div>
@endsection
