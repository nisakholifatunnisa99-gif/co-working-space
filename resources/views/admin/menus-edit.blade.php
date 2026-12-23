@extends(app(\App\Services\RolePermissionService::class)->layoutForUser(auth()->user(), 'layouts.admin'))

@section('title', 'Edit Menu — Admin Pangrango Space')

@section('content')
    <div x-data="{ photoPreview: @js($currentImage) }" class="w-full space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800]">Edit Menu</h1>
                <p class="mt-1 font-body text-xs sm:text-sm text-slate-600">Perbarui detail informasi, foto, harga, dan ketersediaan menu di database.</p>
            </div>
            <a
                href="{{ route('admin.menus', ['tab' => 'menus']) }}"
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

        <form action="{{ route('admin.menus.update', $menu->id_menu) }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @method('PUT')

            {{-- Informasi Menu --}}
            <div class="space-y-4">
                <h2 class="font-sans text-sm font-extrabold text-[#1B3800] pb-2 border-b border-slate-200">Informasi Menu</h2>

                <div>
                    <label for="nama_menu" class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">Nama Menu</label>
                    <input
                        id="nama_menu"
                        name="nama_menu"
                        type="text"
                        required
                        value="{{ old('nama_menu', $menu->nama_menu) }}"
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
                            <option value="{{ $cat->id_kategori }}" @selected((int) old('id_kategori', $menu->id_kategori) === (int) $cat->id_kategori)>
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
                    >{{ old('deskripsi', $menu->deskripsi) }}</textarea>
                </div>
            </div>

            {{-- Foto Menu --}}
            <div class="space-y-3">
                <h2 class="font-sans text-sm font-extrabold text-[#1B3800] pb-2 border-b border-slate-200">Foto Menu</h2>
                <label class="block rounded-2xl border-2 border-dashed border-slate-300 bg-[#F8FAF4] hover:border-[#94DD22] p-6 text-center cursor-pointer">
                    <input
                        name="foto_menu"
                        type="file"
                        accept=".jpg,.jpeg,.png,.webp"
                        @change="if ($event.target.files[0]) photoPreview = URL.createObjectURL($event.target.files[0])"
                        class="hidden"
                    >
                    <template x-if="!photoPreview">
                        <div class="space-y-1">
                            <iconify-icon icon="lucide:upload-cloud" width="28" height="28" class="mx-auto block text-[#1B3800]"></iconify-icon>
                            <p class="font-sans text-xs font-bold text-[#1B3800]">Unggah Foto Menu</p>
                            <p class="font-body text-[11px] text-slate-500">Format file JPG, PNG, atau WEBP (maks. 4MB)</p>
                        </div>
                    </template>
                    <template x-if="photoPreview">
                        <div class="space-y-2">
                            <img :src="photoPreview" alt="Preview Menu" class="h-44 mx-auto rounded-xl object-cover">
                            <p class="font-body text-[11px] text-slate-500">Klik area ini untuk mengganti foto (opsional)</p>
                        </div>
                    </template>
                </label>
            </div>

            {{-- Harga & Status Menu --}}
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
                                value="{{ old('harga', (int) $menu->harga) }}"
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
                                value="{{ old('harga_promo', $menu->harga_promo) }}"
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
                        <option value="1" @selected((string) old('status_tersedia', $menu->status_tersedia ? '1' : '0') === '1')>Tersedia</option>
                        <option value="0" @selected((string) old('status_tersedia', $menu->status_tersedia ? '1' : '0') === '0')>Habis / Nonaktif</option>
                    </select>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-2">
                <a href="{{ route('admin.menus', ['tab' => 'menus']) }}" class="px-8 py-2.5 rounded-full border border-slate-300 font-sans text-xs font-bold text-[#1B3800] hover:bg-slate-50">Batal</a>
                <button type="submit" class="px-8 py-2.5 rounded-full bg-[#1B3800] hover:bg-[#274f02] text-white font-sans text-xs font-bold cursor-pointer">Simpan Perubahan</button>
            </div>
        </form>
    </div>
@endsection
