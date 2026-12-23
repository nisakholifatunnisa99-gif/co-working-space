@extends(app(\App\Services\RolePermissionService::class)->layoutForUser(auth()->user(), 'layouts.admin'))

@php
    $oldItems = old('items', $existingItems);
    $packageFormConfig = [
        'photoPreview' => $currentImage,
        'allMenus'     => $allMenus,
        'items'        => is_array($oldItems) ? array_values($oldItems) : [],
    ];
@endphp

@section('title', 'Edit Paket Menu — Admin Pangrango Space')

@section('content')
    <script type="application/json" id="admin-package-edit-config">@json($packageFormConfig)</script>

    <div
        x-data="{
            photoPreview: '',
            allMenus: [],
            items: [],
            init() {
                const el = document.getElementById('admin-package-edit-config');
                if (el) {
                    const cfg = JSON.parse(el.textContent || '{}');
                    this.photoPreview = cfg.photoPreview || '';
                    this.allMenus = Array.isArray(cfg.allMenus) ? cfg.allMenus : [];
                    this.items = Array.isArray(cfg.items) ? cfg.items : [];
                }
            },
            addItem() {
                const firstId = this.allMenus[0]?.id || '';
                if (!firstId) return;
                this.items.push({ id_menu: firstId, jumlah: 1 });
            },
            removeItem(idx) {
                this.items.splice(idx, 1);
            }
        }"
        class="w-full space-y-6"
    >
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800]">Edit Paket Menu</h1>
                <p class="mt-1 font-body text-xs sm:text-sm text-slate-600">Perbarui detail paket bundling, harga, status ketersediaan, serta komposisi item menu di dalamnya.</p>
            </div>
            <a
                href="{{ route('admin.menus', ['tab' => 'packages']) }}"
                class="group self-start sm:self-auto inline-flex items-center gap-2 pl-2 pr-4 py-1.5 rounded-full border border-[#C3E69A] bg-white hover:bg-[#F7FAF1] hover:border-[#94DD22] font-sans text-xs font-bold text-[#1B3800] shadow-2xs transition-all duration-200 active:scale-95"
            >
                <span class="w-6 h-6 rounded-full bg-[#F4F6EE] group-hover:bg-[#94DD22] text-[#1B3800] flex items-center justify-center transition-colors shrink-0">
                    <iconify-icon icon="lucide:arrow-left" width="13" height="13" class="block transition-transform duration-200 group-hover:-translate-x-0.5"></iconify-icon>
                </span>
                <span>Kembali</span>
            </a>
        </div>

        @if ($errors->any())
            <div class="p-4 rounded-2xl bg-red-50 border border-red-200 text-xs text-red-700 space-y-1">
                <p class="font-bold">Periksa kembali data yang diisi:</p>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('admin.packages.update', $paket->id_paket_menu) }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @method('PUT')
            <input type="hidden" name="items_submitted" value="1">

            {{-- Informasi Paket --}}
            <div class="space-y-4">
                <h2 class="font-sans text-sm font-extrabold text-[#1B3800] pb-2 border-b border-slate-200">Informasi Paket</h2>

                <div>
                    <label for="nama_paket" class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">Nama Paket</label>
                    <input
                        id="nama_paket"
                        name="nama_paket"
                        type="text"
                        required
                        value="{{ old('nama_paket', $paket->nama_paket) }}"
                        placeholder="Contoh: Fresh Focus Combo"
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
                            <option value="{{ $cat->id_kategori }}" @selected((int) old('id_kategori', $paket->id_kategori) === (int) $cat->id_kategori)>
                                {{ $cat->nama_kategori }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="deskripsi" class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">Deskripsi Paket</label>
                    <textarea
                        id="deskripsi"
                        name="deskripsi"
                        rows="3"
                        placeholder="Masukkan deskripsi paket..."
                        class="w-full px-4 py-3 rounded-2xl border border-slate-300 text-xs focus:outline-none focus:border-[#94DD22] resize-none"
                    >{{ old('deskripsi', $paket->deskripsi) }}</textarea>
                </div>
            </div>

            {{-- Isi Menu dalam Paket --}}
            <div class="space-y-3">
                <div class="flex items-center justify-between pb-2 border-b border-slate-200">
                    <h2 class="font-sans text-sm font-extrabold text-[#1B3800]">Komposisi Menu Paket</h2>
                    <button
                        type="button"
                        @click="addItem()"
                        class="px-3.5 py-1.5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans text-[11px] font-extrabold cursor-pointer"
                    >
                        + Tambah Item
                    </button>
                </div>

                <div class="space-y-2.5">
                    <template x-for="(row, idx) in items" :key="idx">
                        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 p-3 rounded-2xl bg-[#F8FAF4] border border-slate-200">
                            <select
                                :name="`items[${idx}][id_menu]`"
                                x-model.number="row.id_menu"
                                class="flex-1 px-3.5 py-2 rounded-full bg-white border border-slate-300 text-xs font-semibold text-[#1B3800]"
                            >
                                <template x-for="m in allMenus" :key="m.id">
                                    <option :value="m.id" :selected="Number(row.id_menu) === Number(m.id)" x-text="`${m.name} (${m.category})`"></option>
                                </template>
                            </select>

                            <div class="flex items-center gap-2">
                                <label class="text-[11px] font-bold text-slate-600">Jumlah:</label>
                                <input
                                    :name="`items[${idx}][jumlah]`"
                                    x-model.number="row.jumlah"
                                    type="number"
                                    min="1"
                                    max="99"
                                    class="w-20 px-3 py-2 rounded-full bg-white border border-slate-300 text-xs text-center font-bold text-[#1B3800]"
                                >
                                <button
                                    type="button"
                                    @click="removeItem(idx)"
                                    class="px-3 py-2 rounded-full border border-red-200 hover:bg-red-50 text-red-600 text-xs font-bold cursor-pointer"
                                >
                                    Hapus
                                </button>
                            </div>
                        </div>
                    </template>

                    <p x-cloak x-show="items.length === 0" class="p-4 rounded-2xl border border-dashed border-slate-300 text-center text-xs text-slate-500">
                        Belum ada item menu di paket ini. Klik <strong>+ Tambah Item</strong> untuk menambahkan isi paket.
                    </p>
                </div>
            </div>

            {{-- Foto Paket --}}
            <div class="space-y-3">
                <h2 class="font-sans text-sm font-extrabold text-[#1B3800] pb-2 border-b border-slate-200">Foto Paket</h2>
                <label class="block rounded-2xl border-2 border-dashed border-slate-300 bg-[#F8FAF4] hover:border-[#94DD22] p-6 text-center cursor-pointer">
                    <input
                        name="foto_paket"
                        type="file"
                        accept=".jpg,.jpeg,.png,.webp"
                        @change="if ($event.target.files[0]) photoPreview = URL.createObjectURL($event.target.files[0])"
                        class="hidden"
                    >
                    <template x-if="!photoPreview">
                        <div class="space-y-1">
                            <iconify-icon icon="lucide:upload-cloud" width="28" height="28" class="mx-auto block text-[#1B3800]"></iconify-icon>
                            <p class="font-sans text-xs font-bold text-[#1B3800]">Unggah Foto Paket</p>
                            <p class="font-body text-[11px] text-slate-500">Format file JPG, PNG, atau WEBP (maks. 4MB)</p>
                        </div>
                    </template>
                    <template x-if="photoPreview">
                        <div class="space-y-2">
                            <img :src="photoPreview" alt="Preview Paket" class="h-44 mx-auto rounded-xl object-cover">
                            <p class="font-body text-[11px] text-slate-500">Klik area ini untuk mengganti foto (opsional)</p>
                        </div>
                    </template>
                </label>
            </div>

            {{-- Harga & Status Paket --}}
            <div class="space-y-4">
                <h2 class="font-sans text-sm font-extrabold text-[#1B3800] pb-2 border-b border-slate-200">Harga &amp; Status</h2>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="harga" class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">Harga Normal (Rp)</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-4 flex items-center text-xs font-bold text-[#1B3800]">Rp</span>
                            <input
                                id="harga"
                                name="harga"
                                type="number"
                                min="0"
                                required
                                value="{{ old('harga', (int) $paket->harga) }}"
                                class="w-full pl-10 pr-4 py-2.5 rounded-full border border-slate-300 text-xs focus:outline-none focus:border-[#94DD22]"
                            >
                        </div>
                    </div>

                    <div>
                        <label for="harga_promo" class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">Harga Promo (Opsional)</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-4 flex items-center text-xs font-bold text-[#1B3800]">Rp</span>
                            <input
                                id="harga_promo"
                                name="harga_promo"
                                type="number"
                                min="0"
                                value="{{ old('harga_promo', $paket->harga_promo) }}"
                                placeholder="Kosongkan jika tidak promo"
                                class="w-full pl-10 pr-4 py-2.5 rounded-full border border-slate-300 text-xs focus:outline-none focus:border-[#94DD22]"
                            >
                        </div>
                    </div>
                </div>

                <div>
                    <label for="status_tersedia" class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">Status Ketersediaan</label>
                    <select
                        id="status_tersedia"
                        name="status_tersedia"
                        class="w-full px-4 py-2.5 rounded-full bg-[#EAEAE3] text-xs font-semibold text-[#1B3800]"
                    >
                        <option value="1" @selected((string) old('status_tersedia', $paket->status_tersedia ? '1' : '0') === '1')>Tersedia</option>
                        <option value="0" @selected((string) old('status_tersedia', $paket->status_tersedia ? '1' : '0') === '0')>Habis / Nonaktif</option>
                    </select>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-2">
                <a href="{{ route('admin.menus', ['tab' => 'packages']) }}" class="px-8 py-2.5 rounded-full border border-slate-300 font-sans text-xs font-bold text-[#1B3800] hover:bg-slate-50">Batal</a>
                <button type="submit" class="px-8 py-2.5 rounded-full bg-[#1B3800] hover:bg-[#274f02] text-white font-sans text-xs font-bold cursor-pointer">Simpan Perubahan</button>
            </div>
        </form>
    </div>
@endsection
