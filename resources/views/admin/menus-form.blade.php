@extends('layouts.admin')

@php
    $isEdit = isset($item) && $item !== null;
    $isPackage = (bool) ($isPackage ?? false);
    $categories = collect($categories ?? []);

    $itemName = $isEdit ? ($isPackage ? $item->nama_paket : $item->nama_menu) : '';
    $itemKategoriId = old('id_kategori', $isEdit ? $item->id_kategori : ($isPackage ? ($categories->firstWhere('slug', 'paket')?->id_kategori ?? $categories->first()?->id_kategori) : $categories->first()?->id_kategori));
    $itemDesc = old('deskripsi', $isEdit ? $item->deskripsi : '');
    $itemPrice = old('harga', $isEdit ? $item->harga : '');
    $itemStatus = old('status', $isEdit ? ($item->status_tersedia ? 'Aktif' : 'Nonaktif') : 'Aktif');
    $itemPhoto = $isEdit ? $item->fotoUrl() : '';

    $formAction = $isEdit
        ? ($isPackage ? route('admin.packages.update', $item->id_paket_menu) : route('admin.menus.update', $item->id_menu))
        : route('admin.menus.store');

    $pageTitle = $isEdit
        ? ($isPackage ? 'Edit Paket Menu' : 'Edit Menu')
        : ($isPackage ? 'Tambah Paket Menu' : 'Tambah Menu');
@endphp

@section('title', $pageTitle . ' — Admin Pangrango Space')

@section('content')
    <div x-data="{ photoPreview: @js($itemPhoto), status: @js($itemStatus) }" class="max-w-3xl space-y-6">
        <div>
            <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800]">{{ $pageTitle }}</h1>
            <p class="mt-1 font-body text-xs sm:text-sm text-slate-600">
                {{ $isEdit ? 'Perbarui informasi menu cafe pada daftar Pangrango Space.' : 'Lengkapi informasi menu cafe baru untuk ditambahkan ke daftar menu Pangrango Space.' }}
            </p>
        </div>

        @if ($errors->any())
            <div class="p-3.5 rounded-2xl bg-red-50 border border-red-200 text-xs text-red-700 space-y-1">
                @foreach ($errors->all() as $err)
                    <p>&bull; {{ $err }}</p>
                @endforeach
            </div>
        @endif

        <form action="{{ $formAction }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif
            <input type="hidden" name="is_package" value="{{ $isPackage ? '1' : '0' }}">

            {{-- Informasi Menu --}}
            <div class="space-y-4">
                <h2 class="font-sans text-sm font-extrabold text-[#1B3800] pb-2 border-b border-slate-200">Informasi Menu</h2>

                <div>
                    <label for="nama" class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">Nama Menu</label>
                    <input
                        id="nama"
                        name="nama"
                        type="text"
                        required
                        value="{{ old('nama', $itemName) }}"
                        placeholder="Contoh: Butterscotch Sea Salt Latte"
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
                            <option value="{{ $cat->id_kategori }}" @selected((int) $itemKategoriId === (int) $cat->id_kategori)>
                                {{ $cat->nama_kategori }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="deskripsi" class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">Deskripsi Menu</label>
                    <textarea
                        id="deskripsi"
                        name="deskripsi"
                        rows="3"
                        placeholder="Masukkan deskripsi menu..."
                        class="w-full px-4 py-3 rounded-2xl border border-slate-300 text-xs focus:outline-none focus:border-[#94DD22] resize-none"
                    >{{ $itemDesc }}</textarea>
                </div>
            </div>

            {{-- Foto Menu --}}
            <div class="space-y-3">
                <h2 class="font-sans text-sm font-extrabold text-[#1B3800] pb-2 border-b border-slate-200">Foto Menu</h2>
                <label class="block rounded-2xl border-2 border-dashed border-slate-300 bg-[#F8FAF4] hover:border-[#94DD22] p-6 text-center cursor-pointer">
                    <input type="file" name="foto" accept=".jpg,.jpeg,.png,.webp" @change="if ($event.target.files[0]) photoPreview = URL.createObjectURL($event.target.files[0])" class="hidden">
                    <template x-if="!photoPreview">
                        <div class="space-y-1">
                            <iconify-icon icon="lucide:upload-cloud" width="28" height="28" class="mx-auto block text-[#1B3800]"></iconify-icon>
                            <p class="font-sans text-xs font-bold text-[#1B3800]">Unggah Foto Menu</p>
                            <p class="font-body text-[11px] text-slate-500">Format file JPG, PNG, atau WEBP</p>
                        </div>
                    </template>
                    <template x-if="photoPreview">
                        <img :src="photoPreview" alt="Preview Menu" class="h-44 mx-auto rounded-xl object-cover">
                    </template>
                </label>
            </div>

            {{-- Harga Menu --}}
            <div class="space-y-4">
                <h2 class="font-sans text-sm font-extrabold text-[#1B3800] pb-2 border-b border-slate-200">Harga Menu</h2>

                <div>
                    <label for="harga" class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">Harga Menu (Rp)</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-4 flex items-center text-xs font-bold text-[#1B3800]">Rp</span>
                        <input
                            id="harga"
                            name="harga"
                            type="number"
                            min="0"
                            required
                            value="{{ $itemPrice }}"
                            placeholder="0"
                            class="w-full pl-10 pr-4 py-2.5 rounded-full border border-slate-300 text-xs focus:outline-none focus:border-[#94DD22]"
                        >
                    </div>
                </div>

                <select name="status" x-model="status" class="w-full px-4 py-2.5 rounded-full bg-[#EAEAE3] text-xs font-semibold text-[#1B3800]">
                    <option value="Aktif">Aktif</option>
                    <option value="Nonaktif">Nonaktif</option>
                </select>

                <div class="rounded-2xl bg-[#F4F6EE] px-4 py-3 flex items-center gap-2.5 text-xs text-[#1B3800]">
                    <span class="w-5 h-5 rounded-full border border-[#1B3800] flex items-center justify-center text-[10px] font-bold shrink-0">i</span>
                    <p>Menu dengan status <strong>Aktif</strong> akan langsung tersedia untuk dipesan oleh pelanggan.</p>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-2">
                <a href="{{ route('admin.menus') }}" class="px-8 py-2.5 rounded-full border border-slate-300 font-sans text-xs font-bold text-[#1B3800] hover:bg-slate-50">Batal</a>
                <button type="submit" class="px-8 py-2.5 rounded-full bg-[#1B3800] hover:bg-[#274f02] text-white font-sans text-xs font-bold cursor-pointer">
                    {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Menu' }}
                </button>
            </div>
        </form>
    </div>
@endsection
