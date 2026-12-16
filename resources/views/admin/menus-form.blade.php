@extends('layouts.admin')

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
    $currentAvailable = old('status_tersedia', $currentItem ? ($currentItem->status_tersedia ? '1' : '0') : '0');
    $currentFeatured = (bool) old('tampil_beranda', $currentItem?->tampil_beranda ?? false);

    $menuCatalogJs = $allMenus->map(fn ($m) => [
        'id' => (int) $m->id_menu,
        'name' => $m->nama_menu,
        'price' => (int) ($m->harga_promo ?? $m->harga),
    ])->values()->all();
@endphp

@section('title', ($isEdit ? ($formType === 'paket' ? 'Edit Paket Menu' : 'Edit Menu') : ($formType === 'paket' ? 'Tambah Paket Menu' : 'Tambah Menu')) . ' — Admin Pangrango Space')

@section('content')
    <div
        x-data="{
            type: @js($formType),
            isEdit: @js($isEdit),
            photoPreview: @js($photoPreviewUrl),
            packageItems: @js($initialPackageItems),
            menuCatalog: @js($menuCatalogJs),
            selectedMenuId: @js($menuCatalogJs[0]['id'] ?? ''),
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
                this.packageItems.push({ id_menu: found.id, name: found.name, qty: 1 });
            }
        }"
        class="w-full space-y-6"
    >
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800]" x-text="isEdit ? (type === 'paket' ? 'Edit Paket Menu' : 'Edit Menu') : (type === 'paket' ? 'Tambah Paket Menu' : 'Tambah Menu')"></h1>
                <p class="mt-1 font-body text-xs sm:text-sm text-slate-600" x-text="type === 'paket' ? 'Lengkapi informasi paket bundling dan pilih item menu yang termasuk di dalamnya.' : 'Lengkapi informasi menu cafe untuk ditambahkan ke daftar menu Pangrango Space.'"></p>
            </div>

            @if (!$isEdit)
                <div class="grid grid-cols-2 sm:inline-flex items-center gap-1.5 p-1 rounded-full border border-slate-200 bg-white w-full sm:w-auto shrink-0">
                    <button
                        type="button"
                        @click="type = 'menu'"
                        :class="type === 'menu' ? 'bg-[#1B3800] text-white' : 'text-[#1B3800] hover:bg-[#F4F6EE]'"
                        class="px-4 py-2 sm:py-1.5 rounded-full text-xs font-bold text-center whitespace-nowrap cursor-pointer transition-colors"
                    >
                        Menu Satuan
                    </button>
                    <button
                        type="button"
                        @click="type = 'paket'"
                        :class="type === 'paket' ? 'bg-[#1B3800] text-white' : 'text-[#1B3800] hover:bg-[#F4F6EE]'"
                        class="px-4 py-2 sm:py-1.5 rounded-full text-xs font-bold text-center whitespace-nowrap cursor-pointer transition-colors"
                    >
                        Paket Menu
                    </button>
                </div>
            @elseif ($currentItem)
                <span class="self-start px-3 py-1 rounded-full text-[11px] font-bold {{ $currentItem->status_persetujuan === 'disetujui' ? 'bg-[#D7F59E] text-[#1B3800]' : ($currentItem->status_persetujuan === 'ditolak' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-800') }}">
                    Persetujuan: {{ ucfirst($currentItem->status_persetujuan) }}
                </span>
            @endif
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

            {{-- Informasi Menu / Paket --}}
            <div class="space-y-4">
                <h2 class="font-sans text-sm font-extrabold text-[#1B3800] pb-2 border-b border-slate-200" x-text="type === 'paket' ? 'Informasi Paket Menu' : 'Informasi Menu'"></h2>

                <div>
                    <label for="item_name" class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5" x-text="type === 'paket' ? 'Nama Paket' : 'Nama Menu'"></label>
                    <input
                        id="item_name"
                        name="{{ $formType === 'paket' ? 'nama_paket' : 'nama_menu' }}"
                        :name="type === 'paket' ? 'nama_paket' : 'nama_menu'"
                        type="text"
                        required
                        value="{{ $currentName }}"
                        :placeholder="type === 'paket' ? 'Contoh: Fresh Focus Combo' : 'Contoh: Butterscotch Sea Salt Latte'"
                        class="w-full px-4 py-2.5 rounded-full border border-slate-300 text-xs focus:outline-none focus:border-[#94DD22]"
                    >
                </div>

                <div>
                    <label for="id_kategori" class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">Kategori</label>
                    <select
                        id="id_kategori"
                        name="id_kategori"
                        required
                        class="w-full px-4 py-2.5 rounded-full bg-[#F4F6EE] border border-slate-200 text-xs font-semibold text-[#1B3800]"
                    >
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id_kategori }}" @selected((int) $currentCategoryId === (int) $cat->id_kategori)>
                                {{ $cat->nama_kategori }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="deskripsi" class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5" x-text="type === 'paket' ? 'Deskripsi Paket' : 'Deskripsi Menu'"></label>
                    <textarea
                        id="deskripsi"
                        name="deskripsi"
                        rows="3"
                        :placeholder="type === 'paket' ? 'Masukkan deskripsi paket bundling...' : 'Masukkan deskripsi menu...'"
                        class="w-full px-4 py-3 rounded-2xl border border-slate-300 text-xs focus:outline-none focus:border-[#94DD22] resize-none"
                    >{{ $currentDesc }}</textarea>
                </div>
            </div>

            {{-- Isi Item Paket (Khusus Paket Menu) --}}
            <div x-cloak x-show="type === 'paket'" class="space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-slate-200">
                    <h2 class="font-sans text-sm font-extrabold text-[#1B3800]">Isi Item Menu dalam Paket</h2>
                    @if ($allMenus->isNotEmpty())
                        <div class="flex items-center gap-2">
                            <select x-model="selectedMenuId" class="px-3 py-1.5 rounded-full border border-slate-200 bg-white text-xs text-[#1B3800]">
                                @foreach ($allMenus as $m)
                                    <option value="{{ $m->id_menu }}">{{ $m->nama_menu }}</option>
                                @endforeach
                            </select>
                            <button @click="addPackageItem()" type="button" class="px-3.5 py-1.5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans text-xs font-bold cursor-pointer">
                                + Tambah Item
                            </button>
                        </div>
                    @endif
                </div>

                <div class="space-y-2.5">
                    <template x-for="(item, idx) in packageItems" :key="item.id_menu">
                        <div class="rounded-2xl bg-[#EAEAE3] px-4 py-3 flex flex-wrap items-center justify-between gap-3">
                            <input type="hidden" :name="type === 'paket' ? `items[${idx}][id_menu]` : null" :value="item.id_menu">
                            <input type="hidden" :name="type === 'paket' ? `items[${idx}][jumlah]` : null" :value="item.qty">
                            <span class="px-4 py-2 rounded-xl bg-white text-xs font-semibold text-[#1B3800] flex-1 min-w-[200px]" x-text="item.name"></span>
                            <div class="flex items-center gap-2">
                                <span class="text-xs text-[#1B3800] font-medium">Jumlah:</span>
                                <button type="button" @click="item.qty = Math.max(1, item.qty - 1)" class="w-7 h-7 rounded-full bg-white text-[#1B3800] font-bold cursor-pointer">&minus;</button>
                                <span x-text="item.qty" class="w-8 text-center py-1 rounded-lg bg-white text-xs font-bold text-[#1B3800]"></span>
                                <button type="button" @click="item.qty++" class="w-7 h-7 rounded-full bg-[#94DD22] text-[#1B3800] font-bold cursor-pointer">+</button>
                                <button type="button" @click="packageItems.splice(idx, 1)" class="ml-1 text-slate-500 hover:text-red-600 cursor-pointer" aria-label="Hapus item">
                                    <iconify-icon icon="lucide:trash-2" width="16" height="16" class="block"></iconify-icon>
                                </button>
                            </div>
                        </div>
                    </template>
                    <p x-show="packageItems.length === 0" class="rounded-xl bg-amber-50 border border-amber-200 px-3.5 py-2.5 font-body text-[11px] text-amber-800">
                        Pilih minimal 1 menu lalu klik <strong>+ Tambah Item</strong> untuk menyusun isi paket.
                    </p>
                </div>
            </div>

            {{-- Foto Menu / Paket --}}
            <div class="space-y-3">
                <h2 class="font-sans text-sm font-extrabold text-[#1B3800] pb-2 border-b border-slate-200" x-text="type === 'paket' ? 'Foto Paket' : 'Foto Menu'"></h2>
                <label class="block rounded-2xl border-2 border-dashed border-slate-300 bg-[#F8FAF4] hover:border-[#94DD22] p-6 text-center cursor-pointer">
                    <input
                        :name="type === 'paket' ? 'foto_paket' : 'foto_menu'"
                        type="file"
                        accept=".jpg,.jpeg,.png,.webp"
                        @change="if ($event.target.files[0]) photoPreview = URL.createObjectURL($event.target.files[0])"
                        class="hidden"
                    >
                    <template x-if="!photoPreview">
                        <div class="space-y-1">
                            <iconify-icon icon="lucide:upload-cloud" width="28" height="28" class="mx-auto block text-[#1B3800]"></iconify-icon>
                            <p class="font-sans text-xs font-bold text-[#1B3800]" x-text="type === 'paket' ? 'Unggah Foto Paket' : 'Unggah Foto Menu'"></p>
                            <p class="font-body text-[11px] text-slate-500">Format file JPG, PNG, atau WEBP (maks. 4 MB)</p>
                        </div>
                    </template>
                    <template x-if="photoPreview">
                        <div class="space-y-2">
                            <img :src="photoPreview" alt="Preview" class="h-44 mx-auto rounded-xl object-cover">
                            <p class="font-body text-[11px] text-slate-500">Klik area ini untuk mengganti foto</p>
                        </div>
                    </template>
                </label>
            </div>

            {{-- Harga Menu / Paket --}}
            <div class="space-y-4">
                <h2 class="font-sans text-sm font-extrabold text-[#1B3800] pb-2 border-b border-slate-200" x-text="type === 'paket' ? 'Harga Paket' : 'Harga Menu'"></h2>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="harga" class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">Harga Normal (Rp)</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-4 flex items-center text-xs font-bold text-[#1B3800]">Rp</span>
                            <input
                                id="harga"
                                name="harga"
                                type="text"
                                inputmode="numeric"
                                autocomplete="off"
                                data-rupiah-input
                                required
                                value="{{ $currentPrice }}"
                                placeholder="35.000"
                                class="w-full pl-10 pr-4 py-2.5 rounded-full border border-slate-300 text-xs focus:outline-none focus:border-[#94DD22]"
                            >
                        </div>
                    </div>

                    <div>
                        <label for="harga_promo" class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">
                            Harga Promo (Rp) <span class="font-normal text-slate-500">(opsional)</span>
                        </label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-4 flex items-center text-xs font-bold text-[#1B3800]">Rp</span>
                            <input
                                id="harga_promo"
                                name="harga_promo"
                                type="text"
                                inputmode="numeric"
                                autocomplete="off"
                                data-rupiah-input
                                value="{{ $currentPromoPrice }}"
                                placeholder="Kosongkan jika tanpa promo"
                                class="w-full pl-10 pr-4 py-2.5 rounded-full border border-slate-300 text-xs focus:outline-none focus:border-[#94DD22]"
                            >
                        </div>
                    </div>
                </div>

                <label class="inline-flex items-center gap-2 font-body text-xs text-[#1B3800] cursor-pointer select-none">
                    <input type="checkbox" name="tampil_beranda" value="1" @checked($currentFeatured) class="rounded border-slate-300 text-[#1B3800] focus:ring-[#94DD22]">
                    <span>Tampilkan sebagai rekomendasi / highlight di halaman beranda</span>
                </label>

                @if ($isEdit && $currentItem && $currentItem->status_persetujuan === 'disetujui')
                    <div>
                        <label for="status_tersedia" class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">Status Ketersediaan</label>
                        <select id="status_tersedia" name="status_tersedia" class="w-full px-4 py-2.5 rounded-full bg-[#EAEAE3] text-xs font-semibold text-[#1B3800]">
                            <option value="1" @selected($currentAvailable === '1')>Tersedia (Aktif)</option>
                            <option value="0" @selected($currentAvailable === '0')>Habis (Nonaktif)</option>
                        </select>
                    </div>
                @else
                    <div class="rounded-2xl bg-[#F4F6EE] px-4 py-3 flex items-center gap-2.5 text-xs text-[#1B3800]">
                        <span class="w-5 h-5 rounded-full border border-[#1B3800] flex items-center justify-center text-[10px] font-bold shrink-0">i</span>
                        <p>
                            <span x-text="type === 'paket' ? 'Paket' : 'Menu'"></span> yang berhasil disimpan akan memiliki status <strong>Menunggu Persetujuan Owner</strong> sebelum ditampilkan ke pelanggan.
                        </p>
                    </div>
                @endif
            </div>

            <div class="flex items-center justify-end gap-3 pt-2">
                <a :href="type === 'paket' ? @js(route('admin.menus', ['tab' => 'packages'])) : @js(route('admin.menus', ['tab' => 'menus']))" class="px-8 py-2.5 rounded-full border border-slate-300 font-sans text-xs font-bold text-[#1B3800] hover:bg-slate-50">
                    Batal
                </a>
                <button type="submit" class="px-8 py-2.5 rounded-full bg-[#1B3800] hover:bg-[#274f02] text-white font-sans text-xs font-bold cursor-pointer" x-text="isEdit ? 'Simpan Perubahan' : (type === 'paket' ? 'Simpan Paket' : 'Simpan Menu')"></button>
            </div>
        </form>
    </div>
@endsection
