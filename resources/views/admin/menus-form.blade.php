@extends(app(\App\Services\RolePermissionService::class)->layoutForUser(auth()->user(), 'layouts.admin'))

@php
    $formType = old('form_type', $formType ?? 'menu');
    $isEdit = $isEdit ?? false;
    $menu = $menu ?? null;
    $paket = $paket ?? null;
    $categories = $categories ?? collect();
    $allMenus = $allMenus ?? collect();
    $defaultPaketCategoryId = $defaultPaketCategoryId ?? null;
    $initialPackageItems = $initialPackageItems ?? [];
    $photoPreviewUrl = $photoPreviewUrl ?? '';

    $currentItem = $formType === 'paket' ? $paket : $menu;
    $currentName = $formType === 'paket'
        ? old('nama_paket', $paket?->nama_paket ?? '')
        : old('nama_menu', $menu?->nama_menu ?? '');
    $currentCategoryId = old(
        'id_kategori',
        $currentItem?->id_kategori ?? ($formType === 'paket' ? $defaultPaketCategoryId : $categories->first()?->id_kategori)
    );
    $currentDesc = old('deskripsi', $currentItem?->deskripsi ?? '');
    $formatDot = static fn ($val): string => ($val !== null && $val !== '')
        ? number_format((int) preg_replace('/\D+/', '', (string) $val), 0, ',', '.')
        : '';
    $currentPrice = $formatDot(old('harga', $currentItem?->harga ?? ''));
    $currentPromoPrice = $formatDot(old('harga_promo', $currentItem?->harga_promo ?? ''));
    $currentAvailable = old('status_tersedia', $currentItem ? ($currentItem->status_tersedia ? '1' : '0') : '1');
    $currentFeatured = (bool) old('tampil_beranda', $currentItem?->tampil_beranda ?? false);

    $menuCatalogJs = $allMenus->map(fn ($m) => [
        'id' => (int) $m->id_menu,
        'name' => $m->nama_menu,
        'category' => $m->kategori?->nama_kategori ?? 'Menu',
        'price' => (int) ($m->harga_promo ?? $m->harga),
    ])->values()->all();

    $categoryNamesMap = $categories->mapWithKeys(fn ($c) => [(string) $c->id_kategori => $c->nama_kategori])->all();
@endphp

@section('title', ($isEdit ? ($formType === 'paket' ? 'Edit Paket Menu' : 'Edit Menu') : ($formType === 'paket' ? 'Tambah Paket Baru' : 'Tambah Menu')) . ' — Admin Pangrango Space')

@section('content')
    <div
        x-data="{
            type: @js($formType),
            isEdit: @js($isEdit),
            photoPreview: @js($photoPreviewUrl),
            paketName: @js($formType === 'paket' ? $currentName : ''),
            paketCategoryId: @js($formType === 'paket' ? (string) $currentCategoryId : (string) ($defaultPaketCategoryId ?? $categories->first()?->id_kategori ?? '')),
            paketPrice: @js($formType === 'paket' ? $currentPrice : ''),
            paketAvailable: @js((string) $currentAvailable),
            paketDesc: @js($formType === 'paket' ? $currentDesc : ''),
            categoryNames: @js($categoryNamesMap),
            packageItems: @js($initialPackageItems),
            menuCatalog: @js($menuCatalogJs),
            selectedMenuId: @js($menuCatalogJs[0]['id'] ?? ''),
            get paketCategoryLabel() {
                const label = this.categoryNames[String(this.paketCategoryId)] || 'Paket';
                return label === 'Paket' ? 'Paket Cowork & F&B' : label;
            },
            get paketPriceFormatted() {
                const digits = String(this.paketPrice || '').replace(/\D+/g, '');
                const num = digits ? Number(digits) : 0;
                return 'Rp' + new Intl.NumberFormat('id-ID').format(num);
            },
            addPackageItem() {
                const id = Number(this.selectedMenuId);
                if (!id) return;
                const existing = this.packageItems.find((i) => Number(i.id_menu) === id);
                if (existing) {
                    existing.qty++;
                    return;
                }
                const found = this.menuCatalog.find((m) => m.id === id);
                if (!found) return;
                this.packageItems.push({
                    id_menu: found.id,
                    name: found.name,
                    category: found.category || 'Menu',
                    qty: 1,
                });
            }
        }"
        class="w-full"
    >
        <form
            action="{{ $isEdit
                ? ($formType === 'paket' && $paket ? route('admin.packages.update', $paket) : ($menu ? route('admin.menus.update', $menu) : ''))
                : ($formType === 'paket' ? route('admin.packages.store') : route('admin.menus.store')) }}"
            :action="isEdit
                ? (type === 'paket' ? @js($paket ? route('admin.packages.update', $paket) : '') : @js($menu ? route('admin.menus.update', $menu) : ''))
                : (type === 'paket' ? @js(route('admin.packages.store')) : @js(route('admin.menus.store')))"
            method="POST"
            enctype="multipart/form-data"
            class="space-y-6"
        >
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif
            <input type="hidden" name="form_type" :value="type">

            {{-- ================= HEADER ================= --}}
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-4 border-b border-slate-200/80">
                <div class="min-w-0">
                    <nav x-show="type === 'menu'" class="flex items-center gap-1.5 font-body text-xs text-slate-500">
                        <a href="{{ route('admin.menus', ['tab' => 'menus']) }}" wire:navigate class="hover:text-[#1B3800] transition-colors">
                            Manajemen Menu &amp; Paket
                        </a>
                        <span>/</span>
                        <span class="font-bold text-[#1B3800]">{{ $isEdit ? 'Edit Menu' : 'Tambah Menu' }}</span>
                    </nav>
                    <div class="mt-1 flex flex-wrap items-center gap-2.5">
                        <h1
                            class="font-sans text-2xl sm:text-[26px] font-extrabold text-[#1B3800] tracking-tight"
                            x-text="isEdit ? (type === 'paket' ? 'Edit Paket Menu' : 'Edit Menu') : (type === 'paket' ? 'Tambah Paket Baru' : 'Tambah Menu')"
                        >
                            {{ $isEdit ? ($formType === 'paket' ? 'Edit Paket Menu' : 'Edit Menu') : ($formType === 'paket' ? 'Tambah Paket Baru' : 'Tambah Menu') }}
                        </h1>
                        @if ($isEdit && $currentItem)
                            <span class="px-3 py-1 rounded-full text-[11px] font-bold {{ $currentItem->status_persetujuan === 'disetujui' ? 'bg-[#D7F59E] text-[#1B3800]' : ($currentItem->status_persetujuan === 'ditolak' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-800') }}">
                                Persetujuan: {{ ucfirst($currentItem->status_persetujuan) }}
                            </span>
                        @endif
                    </div>
                    <p
                        class="mt-0.5 font-body text-xs sm:text-sm text-slate-500"
                        x-text="type === 'paket' ? 'Susun paket bundling ruangan kerja dan menu F&B atau paket hemat cafe dengan harga spesial.' : 'Lengkapi informasi menu cafe baru untuk ditambahkan ke daftar menu Pangrango Space.'"
                    ></p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                    @if (!$isEdit)
                        <div class="inline-flex items-center gap-1 p-1 rounded-full border border-slate-200 bg-white">
                            <button
                                type="button"
                                @click="type = 'menu'"
                                :class="type === 'menu' ? 'bg-[#1B3800] text-white' : 'text-[#1B3800] hover:bg-[#F4F6EE]'"
                                class="px-3.5 py-1.5 rounded-full text-xs font-bold whitespace-nowrap cursor-pointer transition-colors"
                            >
                                Menu Satuan
                            </button>
                            <button
                                type="button"
                                @click="type = 'paket'"
                                :class="type === 'paket' ? 'bg-[#1B3800] text-white' : 'text-[#1B3800] hover:bg-[#F4F6EE]'"
                                class="px-3.5 py-1.5 rounded-full text-xs font-bold whitespace-nowrap cursor-pointer transition-colors"
                            >
                                Paket Menu
                            </button>
                        </div>
                    @endif

                    {{-- Aksi Atas khusus Menu Satuan --}}
                    <div x-show="type === 'menu'" class="flex items-center gap-2.5">
                        <a
                            href="{{ route('admin.menus', ['tab' => 'menus']) }}"
                            wire:navigate
                            class="px-5 py-2.5 rounded-full border border-slate-200 bg-white hover:bg-[#F4F6EE] font-sans text-xs font-bold text-[#1B3800] transition-colors"
                        >
                            Batal
                        </a>
                        <button
                            type="submit"
                            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-[#1B3800] hover:bg-[#274f02] text-white font-sans text-xs font-bold shadow-xs transition-colors cursor-pointer"
                        >
                            <iconify-icon icon="lucide:save" width="14" height="14" class="block"></iconify-icon>
                            <span>{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Menu' }}</span>
                        </button>
                    </div>
                </div>
            </div>

            @if ($errors->any())
                <div class="rounded-2xl border border-red-200 bg-red-50 p-4 text-xs font-body text-red-700 space-y-1">
                    <p class="font-sans font-bold text-red-800">Mohon periksa kembali isian berikut:</p>
                    <ul class="list-disc pl-5 space-y-0.5">
                        @foreach ($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- =====================================================================
                 TAMPILAN 1: MENU SATUAN (2 KOLOM DENGAN UPLOAD FOTO DI KANAN)
                 ===================================================================== --}}
            <div x-show="type === 'menu'" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

                {{-- KOLOM KIRI (7/12): INFORMASI MENU & HARGA MENU --}}
                <div class="lg:col-span-7 space-y-6">

                    {{-- Card 1: Informasi Menu --}}
                    <section class="rounded-3xl border border-slate-200/90 bg-white p-5 sm:p-6 space-y-5 shadow-2xs">
                        <div class="flex items-center justify-between gap-2 pb-3 border-b border-slate-100">
                            <h2 class="font-sans text-base font-extrabold text-[#1B3800]">Informasi Menu</h2>
                            <span class="font-body text-[11px] text-slate-400">Detail utama item F&amp;B</span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="nama_menu" class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">Nama Menu</label>
                                <input
                                    id="nama_menu"
                                    name="nama_menu"
                                    type="text"
                                    :required="type === 'menu'"
                                    :disabled="type !== 'menu'"
                                    value="{{ $formType === 'menu' ? $currentName : '' }}"
                                    placeholder="Contoh: Butterscotch Sea Salt Latte"
                                    class="w-full px-4 py-2.5 rounded-full border border-slate-200 bg-[#F8FAF4] text-xs text-[#1B3800] placeholder:text-slate-400 focus:outline-none focus:bg-white focus:border-[#94DD22]"
                                >
                            </div>

                            <div>
                                <label for="menu_id_kategori" class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">Kategori</label>
                                <select
                                    id="menu_id_kategori"
                                    name="id_kategori"
                                    :required="type === 'menu'"
                                    :disabled="type !== 'menu'"
                                    class="w-full px-4 py-2.5 rounded-full bg-[#F8FAF4] border border-slate-200 text-xs font-semibold text-[#1B3800] focus:outline-none focus:bg-white focus:border-[#94DD22] cursor-pointer"
                                >
                                    @foreach ($categories as $cat)
                                        <option value="{{ $cat->id_kategori }}" @selected((int) $currentCategoryId === (int) $cat->id_kategori)>
                                            {{ $cat->nama_kategori }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div>
                            <label for="menu_deskripsi" class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">Deskripsi Menu</label>
                            <textarea
                                id="menu_deskripsi"
                                name="deskripsi"
                                rows="4"
                                :disabled="type !== 'menu'"
                                placeholder="Masukkan deskripsi menu..."
                                class="w-full px-4 py-3 rounded-2xl border border-slate-200 bg-[#F8FAF4] text-xs text-[#1B3800] placeholder:text-slate-400 focus:outline-none focus:bg-white focus:border-[#94DD22] resize-none"
                            >{{ $formType === 'menu' ? $currentDesc : '' }}</textarea>
                        </div>
                    </section>

                    {{-- Card 2: Harga Menu --}}
                    <section class="rounded-3xl border border-slate-200/90 bg-white p-5 sm:p-6 space-y-4 shadow-2xs">
                        <div class="flex items-center justify-between gap-2 pb-3 border-b border-slate-100">
                            <h2 class="font-sans text-base font-extrabold text-[#1B3800]">Harga Menu</h2>
                            <span class="font-body text-[11px] text-slate-400">Tarif &amp; ketersediaan</span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="menu_harga" class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">Harga Menu (Rp)</label>
                                <div class="relative">
                                    <span class="absolute inset-y-0 left-4 flex items-center text-xs font-bold text-[#1B3800]">Rp</span>
                                    <input
                                        id="menu_harga"
                                        name="harga"
                                        type="text"
                                        inputmode="numeric"
                                        autocomplete="off"
                                        data-rupiah-input
                                        :required="type === 'menu'"
                                        :disabled="type !== 'menu'"
                                        value="{{ $formType === 'menu' ? $currentPrice : '' }}"
                                        placeholder="0"
                                        class="w-full pl-10 pr-4 py-2.5 rounded-full border border-slate-200 bg-[#F8FAF4] text-xs font-semibold text-[#1B3800] placeholder:text-slate-400 focus:outline-none focus:bg-white focus:border-[#94DD22]"
                                    >
                                </div>
                            </div>

                            <div>
                                <label for="menu_status_tersedia" class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">Status Ketersediaan</label>
                                <select
                                    id="menu_status_tersedia"
                                    name="status_tersedia"
                                    :disabled="type !== 'menu'"
                                    class="w-full px-4 py-2.5 rounded-full bg-[#F4F6EE] border border-slate-200 text-xs font-semibold text-[#1B3800] focus:outline-none focus:border-[#94DD22] cursor-pointer"
                                >
                                    <option value="1" @selected($currentAvailable === '1')>Aktif</option>
                                    <option value="0" @selected($currentAvailable === '0')>Nonaktif</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label for="menu_harga_promo" class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">
                                Harga Promo (Rp) <span class="font-normal text-slate-500">(opsional)</span>
                            </label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-4 flex items-center text-xs font-bold text-[#1B3800]">Rp</span>
                                <input
                                    id="menu_harga_promo"
                                    name="harga_promo"
                                    type="text"
                                    inputmode="numeric"
                                    autocomplete="off"
                                    data-rupiah-input
                                    :disabled="type !== 'menu'"
                                    value="{{ $formType === 'menu' ? $currentPromoPrice : '' }}"
                                    placeholder="Kosongkan jika tanpa promo"
                                    class="w-full pl-10 pr-4 py-2.5 rounded-full border border-slate-200 bg-[#F8FAF4] text-xs text-[#1B3800] placeholder:text-slate-400 focus:outline-none focus:bg-white focus:border-[#94DD22]"
                                >
                            </div>
                        </div>

                        <label class="inline-flex items-center gap-2 font-body text-xs text-[#1B3800] cursor-pointer select-none pt-1">
                            <input
                                type="checkbox"
                                name="tampil_beranda"
                                value="1"
                                :disabled="type !== 'menu'"
                                @checked($currentFeatured)
                                class="rounded border-slate-300 text-[#1B3800] focus:ring-[#94DD22]"
                            >
                            <span>Tampilkan sebagai rekomendasi / highlight di halaman beranda</span>
                        </label>
                    </section>
                </div>

                {{-- KOLOM KANAN (5/12): FOTO MENU & INFO PERSETUJUAN --}}
                <div class="lg:col-span-5 space-y-6">
                    <section class="rounded-3xl border border-slate-200/90 bg-white p-5 sm:p-6 space-y-4 shadow-2xs">
                        <div class="flex items-center justify-between gap-2 pb-3 border-b border-slate-100">
                            <h2 class="font-sans text-base font-extrabold text-[#1B3800]">Foto Menu</h2>
                            <span class="font-body text-[11px] text-slate-400">Rasio 1:1 atau 4:3</span>
                        </div>

                        <label class="block rounded-2xl border-2 border-dashed border-[#C3E69A] bg-[#F8FAF4] hover:border-[#94DD22] p-6 sm:p-8 text-center cursor-pointer transition-colors">
                            <input
                                name="foto_menu"
                                type="file"
                                accept=".jpg,.jpeg,.png,.webp"
                                :disabled="type !== 'menu'"
                                @change="if ($event.target.files[0]) photoPreview = URL.createObjectURL($event.target.files[0])"
                                class="hidden"
                            >
                            <template x-if="!photoPreview">
                                <div class="space-y-2">
                                    <span class="mx-auto w-11 h-11 rounded-2xl bg-[#D7F59E] text-[#1B3800] inline-flex items-center justify-center">
                                        <iconify-icon icon="lucide:upload-cloud" width="22" height="22" class="block"></iconify-icon>
                                    </span>
                                    <p class="font-sans text-xs font-bold text-[#1B3800]">Unggah Foto Menu</p>
                                    <p class="font-body text-[11px] text-slate-500">Format file JPG, PNG, atau WEBP</p>
                                </div>
                            </template>
                            <template x-if="photoPreview">
                                <div class="space-y-2">
                                    <img :src="photoPreview" alt="Preview" class="h-48 w-full rounded-xl object-cover">
                                    <p class="font-body text-[11px] text-slate-500">Klik area ini untuk mengganti foto</p>
                                </div>
                            </template>
                        </label>
                    </section>

                    @if (!($isEdit && $currentItem && $currentItem->status_persetujuan === 'disetujui'))
                        <div class="rounded-2xl border border-[#C3E69A]/70 bg-[#F4F6EE] px-4 py-4 flex items-start gap-2.5 text-xs text-[#1B3800]">
                            <iconify-icon icon="lucide:info" width="16" height="16" class="text-[#1B3800] shrink-0 mt-0.5"></iconify-icon>
                            <p class="leading-relaxed">
                                Menu yang berhasil disimpan akan memiliki status <strong>Menunggu Persetujuan Owner</strong> sebelum ditampilkan ke pelanggan.
                            </p>
                        </div>
                    @endif

                    <div class="lg:hidden rounded-3xl border border-slate-200/90 bg-white p-4 flex items-center justify-end gap-3 shadow-2xs">
                        <a
                            href="{{ route('admin.menus', ['tab' => 'menus']) }}"
                            wire:navigate
                            class="px-5 py-2.5 rounded-full border border-slate-200 bg-white hover:bg-[#F4F6EE] font-sans text-xs font-bold text-[#1B3800] transition-colors"
                        >
                            Batal
                        </a>
                        <button
                            type="submit"
                            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-[#1B3800] hover:bg-[#274f02] text-white font-sans text-xs font-bold shadow-xs transition-colors cursor-pointer"
                        >
                            <iconify-icon icon="lucide:save" width="14" height="14" class="block"></iconify-icon>
                            <span>{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Menu' }}</span>
                        </button>
                    </div>
                </div>
            </div>

            {{-- =====================================================================
                 TAMPILAN 2: TAMBAH / EDIT PAKET MENU (SESUAI MOCKUP PRATINJAU KARTU)
                 ===================================================================== --}}
            <div x-cloak x-show="type === 'paket'" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

                {{-- KOLOM KIRI (8/12): INFORMASI PAKET + PILIH MAKANAN & MINUMAN + GAMBAR PAKET --}}
                <div class="lg:col-span-8 space-y-6">

                    {{-- Card 1: Informasi Paket + Pilih Makanan & Minuman --}}
                    <section class="rounded-3xl border border-slate-200/90 bg-white p-5 sm:p-6 space-y-5 shadow-2xs">
                        <h2 class="font-sans text-base font-extrabold text-[#1B3800]">
                            Informasi Paket
                        </h2>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="nama_paket" class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">Nama Paket</label>
                                <input
                                    id="nama_paket"
                                    name="nama_paket"
                                    type="text"
                                    x-model="paketName"
                                    :required="type === 'paket'"
                                    :disabled="type !== 'paket'"
                                    placeholder="Paket Fokus Seharian"
                                    class="w-full px-4 py-2.5 rounded-full border border-slate-200 bg-[#F8FAF4] text-xs text-[#1B3800] placeholder:text-slate-400 focus:outline-none focus:bg-white focus:border-[#94DD22]"
                                >
                            </div>

                            <div>
                                <label for="paket_id_kategori" class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">Kategori</label>
                                <input type="hidden" name="id_kategori" :value="paketCategoryId" :disabled="type !== 'paket'">
                                <select
                                    id="paket_id_kategori"
                                    x-model="paketCategoryId"
                                    disabled
                                    style="appearance: none; -webkit-appearance: none; -moz-appearance: none; background-image: none;"
                                    class="w-full px-4 py-2.5 rounded-full bg-[#F4F6EE] border border-slate-200 text-xs font-semibold text-[#1B3800] opacity-90 appearance-none cursor-not-allowed pointer-events-none"
                                >
                                    @foreach ($categories as $cat)
                                        <option value="{{ $cat->id_kategori }}">{{ $cat->nama_kategori }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="paket_harga" class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">Harga (Rp)</label>
                                <input
                                    id="paket_harga"
                                    name="harga"
                                    type="text"
                                    inputmode="numeric"
                                    autocomplete="off"
                                    data-rupiah-input
                                    x-model="paketPrice"
                                    :required="type === 'paket'"
                                    :disabled="type !== 'paket'"
                                    placeholder="95000"
                                    class="w-full px-4 py-2.5 rounded-full border border-slate-200 bg-[#F8FAF4] text-xs font-semibold text-[#1B3800] placeholder:text-slate-400 focus:outline-none focus:bg-white focus:border-[#94DD22]"
                                >
                            </div>

                            <div>
                                <label for="paket_status_tersedia" class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">Status</label>
                                <select
                                    id="paket_status_tersedia"
                                    name="status_tersedia"
                                    x-model="paketAvailable"
                                    :disabled="type !== 'paket'"
                                    class="w-full px-4 py-2.5 rounded-full bg-[#F8FAF4] border border-slate-200 text-xs font-semibold text-[#1B3800] focus:outline-none focus:bg-white focus:border-[#94DD22] cursor-pointer"
                                >
                                    <option value="1">Tersedia</option>
                                    <option value="0">Habis</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label for="paket_deskripsi" class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">Deskripsi</label>
                            <textarea
                                id="paket_deskripsi"
                                name="deskripsi"
                                rows="3"
                                x-model="paketDesc"
                                :disabled="type !== 'paket'"
                                placeholder="Paket kerja produktif 4 jam di Shared Desk lengkap dengan pilihan kopi signature dan pastry hangat."
                                class="w-full px-4 py-3 rounded-2xl border border-slate-200 bg-[#F8FAF4] text-xs text-[#1B3800] placeholder:text-slate-400 focus:outline-none focus:bg-white focus:border-[#94DD22] resize-none"
                            ></textarea>
                        </div>

                        {{-- Pilih Makanan & Minuman (di dalam Card Informasi Paket sesuai mockup) --}}
                        <div class="pt-4 border-t border-slate-100 space-y-3">
                            <div>
                                <h3 class="font-sans text-sm font-extrabold text-[#1B3800]">Pilih Makanan &amp; Minuman</h3>
                                <p class="mt-0.5 font-body text-[11px] text-slate-500">Pilih menu dari daftar lalu atur jumlah porsinya untuk paket ini.</p>
                            </div>

                            @if ($allMenus->isNotEmpty())
                                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
                                    <select
                                        x-model="selectedMenuId"
                                        class="flex-1 px-4 py-2.5 rounded-full border border-slate-200 bg-[#F8FAF4] text-xs font-medium text-[#1B3800] focus:outline-none focus:border-[#94DD22] cursor-pointer"
                                    >
                                        @foreach ($allMenus as $m)
                                            <option value="{{ $m->id_menu }}">{{ $m->nama_menu }} ({{ $m->kategori?->nama_kategori ?? 'Menu' }})</option>
                                        @endforeach
                                    </select>
                                    <button
                                        @click="addPackageItem()"
                                        type="button"
                                        class="px-5 py-2.5 rounded-full bg-[#1B3800] hover:bg-[#274f02] text-white font-sans text-xs font-bold whitespace-nowrap transition-colors cursor-pointer shrink-0"
                                    >
                                        + Tambah Menu
                                    </button>
                                </div>
                            @endif

                            <div class="space-y-2.5">
                                <template x-for="(item, idx) in packageItems" :key="item.id_menu">
                                    <div class="rounded-2xl bg-[#F4F6EE] border border-slate-200/70 px-4 py-3 flex items-center justify-between gap-3">
                                        <input type="hidden" :name="type === 'paket' ? `items[${idx}][id_menu]` : null" :value="item.id_menu" :disabled="type !== 'paket'">
                                        <input type="hidden" :name="type === 'paket' ? `items[${idx}][jumlah]` : null" :value="item.qty" :disabled="type !== 'paket'">

                                        <div class="min-w-0 flex-1">
                                            <p class="font-sans text-xs font-bold text-[#1B3800] truncate" x-text="item.name"></p>
                                            <p class="font-body text-[11px] text-slate-500 mt-0.5" x-text="item.category || 'Menu'"></p>
                                        </div>

                                        <div class="flex items-center gap-2 shrink-0">
                                            <button
                                                type="button"
                                                @click="item.qty = Math.max(1, item.qty - 1)"
                                                class="w-7 h-7 rounded-full bg-white border border-slate-200/80 hover:bg-slate-50 text-[#1B3800] font-bold text-xs inline-flex items-center justify-center cursor-pointer"
                                            >&minus;</button>
                                            <span x-text="item.qty" class="w-9 h-7 rounded-lg bg-white border border-slate-200/80 text-xs font-bold text-[#1B3800] inline-flex items-center justify-center"></span>
                                            <button
                                                type="button"
                                                @click="item.qty++"
                                                class="w-7 h-7 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-bold text-xs inline-flex items-center justify-center cursor-pointer"
                                            >+</button>
                                            <button
                                                type="button"
                                                @click="packageItems.splice(idx, 1)"
                                                class="ml-1 p-1 text-slate-500 hover:text-red-600 transition-colors cursor-pointer"
                                                aria-label="Hapus item"
                                            >
                                                <iconify-icon icon="lucide:trash-2" width="15" height="15" class="block"></iconify-icon>
                                            </button>
                                        </div>
                                    </div>
                                </template>
                                <p x-show="packageItems.length === 0" class="rounded-xl bg-amber-50 border border-amber-200 px-3.5 py-2.5 font-body text-[11px] text-amber-800">
                                    Pilih minimal 1 menu lalu klik <strong>+ Tambah Menu</strong> untuk menyusun isi paket.
                                </p>
                            </div>
                        </div>
                    </section>

                    {{-- Card 2: Gambar Paket --}}
                    <section class="rounded-3xl border border-slate-200/90 bg-white p-5 sm:p-6 space-y-4 shadow-2xs">
                        <h2 class="font-sans text-base font-extrabold text-[#1B3800]">
                            Gambar Paket
                        </h2>

                        <label class="block rounded-2xl border-2 border-dashed border-slate-300 bg-[#F8FAF4] hover:border-[#94DD22] p-6 sm:p-8 text-center cursor-pointer transition-colors">
                            <input
                                name="foto_paket"
                                type="file"
                                accept=".jpg,.jpeg,.png,.webp"
                                :disabled="type !== 'paket'"
                                @change="if ($event.target.files[0]) photoPreview = URL.createObjectURL($event.target.files[0])"
                                class="hidden"
                            >
                            <template x-if="!photoPreview">
                                <div class="space-y-2.5">
                                    <iconify-icon icon="lucide:image-plus" width="24" height="24" class="mx-auto block text-[#1B3800]"></iconify-icon>
                                    <p class="font-sans text-xs font-bold text-[#1B3800]">Unggah gambar paket</p>
                                    <p class="font-body text-[11px] text-slate-500">Format JPG atau PNG, rasio 16:9, maksimal 4 MB.</p>
                                    <span class="inline-block mt-1 px-5 py-2 rounded-full bg-white border border-slate-200 font-sans text-xs font-bold text-[#1B3800] shadow-2xs">
                                        Pilih File Gambar
                                    </span>
                                </div>
                            </template>
                            <template x-if="photoPreview">
                                <div class="space-y-2">
                                    <img :src="photoPreview" alt="Preview Paket" class="h-44 mx-auto rounded-xl object-cover">
                                    <p class="font-body text-[11px] text-slate-500">Klik area ini untuk mengganti gambar paket</p>
                                </div>
                            </template>
                        </label>
                    </section>

                    {{-- Tombol Batal & Simpan Paket (Bawah Kiri sesuai Mockup) --}}
                    <div class="flex items-center justify-end gap-3 pt-1">
                        <a
                            href="{{ route('admin.menus', ['tab' => 'packages']) }}"
                            wire:navigate
                            class="px-6 py-2.5 rounded-full border border-slate-200 bg-white hover:bg-[#F4F6EE] font-sans text-xs font-bold text-[#1B3800] transition-colors"
                        >
                            Batal
                        </a>
                        <button
                            type="submit"
                            class="inline-flex items-center gap-2 px-6 py-2.5 rounded-full bg-[#1B3800] hover:bg-[#274f02] text-white font-sans text-xs font-bold shadow-xs transition-colors cursor-pointer"
                        >
                            <iconify-icon icon="lucide:save" width="14" height="14" class="block"></iconify-icon>
                            <span>{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Paket' }}</span>
                        </button>
                    </div>
                </div>

                {{-- KOLOM KANAN (4/12): PRATINJAU KARTU PAKET --}}
                <aside class="lg:col-span-4 space-y-2.5 lg:sticky lg:top-20">
                    <p class="font-sans text-xs font-bold text-slate-500">Pratinjau Kartu Paket</p>

                    <div class="rounded-3xl border border-[#C3E69A] bg-white overflow-hidden shadow-2xs">
                        <div class="aspect-[16/10] bg-[#F8FAF4] border-b border-slate-100 overflow-hidden flex items-center justify-center">
                            <template x-if="photoPreview">
                                <img :src="photoPreview" alt="Pratinjau Gambar Paket" class="w-full h-full object-cover">
                            </template>
                            <template x-if="!photoPreview">
                                <div class="text-slate-300 flex flex-col items-center gap-1">
                                    <iconify-icon icon="lucide:image" width="28" height="28" class="block"></iconify-icon>
                                </div>
                            </template>
                        </div>

                        <div class="p-5 space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <span
                                    class="px-2.5 py-0.5 rounded-full bg-[#D7F59E] text-[#1B3800] font-sans text-[10px] font-bold"
                                    x-text="paketCategoryLabel"
                                ></span>
                                <span
                                    :class="paketAvailable === '1' ? 'bg-[#D7F59E] text-[#1B3800]' : 'bg-slate-200 text-slate-600'"
                                    class="px-2.5 py-0.5 rounded-full font-sans text-[10px] font-bold"
                                    x-text="paketAvailable === '1' ? 'Tersedia' : 'Habis'"
                                ></span>
                            </div>

                            <div>
                                <h3
                                    class="font-sans text-base font-extrabold text-[#1B3800] leading-snug"
                                    x-text="paketName.trim() !== '' ? paketName : 'Paket Fokus Seharian'"
                                ></h3>
                                <p
                                    class="mt-1 font-body text-xs text-slate-500 leading-relaxed"
                                    x-text="paketDesc.trim() !== '' ? paketDesc : 'Deskripsi paket bundling akan tampil di sini.'"
                                ></p>
                            </div>

                            <p
                                x-show="packageItems.length > 0"
                                class="font-body text-[11px] text-slate-600 leading-relaxed"
                                x-text="'Menu: ' + packageItems.map((i) => `${i.qty}× ${i.name}`).join(', ')"
                            ></p>

                            <div class="pt-3 border-t border-slate-100">
                                <span
                                    class="font-sans text-base font-extrabold text-[#1B3800]"
                                    x-text="paketPriceFormatted"
                                ></span>
                            </div>
                        </div>
                    </div>
                </aside>

            </div>
        </form>
    </div>
@endsection
