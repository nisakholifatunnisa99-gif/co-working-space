@extends('layouts.admin')

@php
    $isEdit = $isEdit ?? false;
    $ruangan = $ruangan ?? null;
    $facilityOptions = $facilityOptions ?? collect();
    $menuOptions = $menuOptions ?? collect();
    $selectedFacilities = $selectedFacilities ?? [];
    $initialBonuses = $initialBonuses ?? [];
    $formatDot = static fn ($val): string => ($val !== null && $val !== '')
        ? number_format((int) preg_replace('/\D+/', '', (string) $val), 0, ',', '.')
        : '';
    $hourlyPrice = $formatDot(old('harga_ruangan', $hourlyPrice ?? ''));
    $sesi4Price = $formatDot(old('harga_sesi_4_jam', $sesi4Price ?? ''));
    $seharian8Price = $formatDot(old('harga_seharian_8_jam', $seharian8Price ?? ''));
    $seatCount = old('jumlah_kursi', $seatCount ?? '');
    $photoPreviewUrl = $photoPreviewUrl ?? '';
    $initialRoomType = old('jenis_ruangan', $ruangan?->jenis_ruangan ?? 'private');
    $initialActive = old('status_aktif', $ruangan ? ($ruangan->status_aktif ? '1' : '0') : '0');
    $menuPickerList = $menuOptions->map(fn ($m) => ['id' => (int) $m->id_menu, 'name' => $m->nama_menu])->values()->all();
@endphp

@section('title', ($isEdit ? 'Edit Ruangan' : 'Tambah Ruangan') . ' — Admin Pangrango Space')

@section('content')
    <div
        x-data="{
            roomType: @js($initialRoomType),
            statusAktif: @js((string) $initialActive),
            facilities: @js($selectedFacilities),
            photoPreview: @js($photoPreviewUrl),
            bonuses: @js($initialBonuses),
            menuCatalog: @js($menuPickerList),
            selectedBonusMenuId: @js($menuPickerList[0]['id'] ?? ''),
            toggleFacility(id) {
                id = Number(id);
                this.facilities = this.facilities.includes(id)
                    ? this.facilities.filter((x) => x !== id)
                    : [...this.facilities, id];
            },
            handlePhoto(e) {
                const file = e.target.files[0];
                if (file) this.photoPreview = URL.createObjectURL(file);
            },
            addBonus() {
                const id = Number(this.selectedBonusMenuId);
                if (!id) return;
                const existing = this.bonuses.find((b) => Number(b.id_menu) === id);
                if (existing) {
                    existing.qty++;
                    return;
                }
                const menu = this.menuCatalog.find((m) => m.id === id);
                if (!menu) return;
                this.bonuses.push({ id_menu: menu.id, name: menu.name, qty: 1 });
            }
        }"
        class="max-w-3xl space-y-6"
    >
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800]">
                    {{ $isEdit ? 'Edit Ruangan' : 'Tambah Ruangan' }}
                </h1>
                <p class="mt-1 font-body text-xs sm:text-sm text-slate-600">
                    {{ $isEdit
                        ? 'Perbarui informasi ruangan, kapasitas, tarif, foto, fasilitas, dan bonus F&B.'
                        : 'Lengkapi informasi berikut untuk menambahkan ruangan baru ke Pangrango Space.' }}
                </p>
            </div>
            @if ($isEdit && $ruangan)
                <span class="self-start px-3 py-1 rounded-full text-[11px] font-bold {{ $ruangan->status_persetujuan === 'disetujui' ? 'bg-[#D7F59E] text-[#1B3800]' : ($ruangan->status_persetujuan === 'ditolak' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-800') }}">
                    Persetujuan: {{ ucfirst($ruangan->status_persetujuan) }}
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
            action="{{ $isEdit ? route('admin.spaces.update', $ruangan) : route('admin.spaces.store') }}"
            method="POST"
            enctype="multipart/form-data"
            class="space-y-6"
        >
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            {{-- Informasi Ruangan --}}
            <div class="space-y-4">
                <h2 class="font-sans text-sm font-extrabold text-[#1B3800] pb-2 border-b border-slate-200">Informasi Ruangan</h2>

                <div>
                    <label for="nama_ruangan" class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">Nama Ruangan</label>
                    <input
                        id="nama_ruangan"
                        name="nama_ruangan"
                        type="text"
                        required
                        value="{{ old('nama_ruangan', $ruangan?->nama_ruangan ?? '') }}"
                        placeholder="Contoh: Cozy Haven"
                        class="w-full px-4 py-2.5 rounded-full border border-slate-300 text-xs focus:outline-none focus:border-[#94DD22]"
                    >
                </div>

                <div>
                    <label for="deskripsi" class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">Deskripsi Ruangan</label>
                    <textarea
                        id="deskripsi"
                        name="deskripsi"
                        rows="3"
                        placeholder="Masukkan deskripsi ruangan..."
                        class="w-full px-4 py-3 rounded-2xl border border-slate-300 text-xs focus:outline-none focus:border-[#94DD22] resize-none"
                    >{{ old('deskripsi', $ruangan?->deskripsi ?? '') }}</textarea>
                </div>

                <div>
                    <span class="block font-sans text-xs font-bold text-[#1B3800] mb-2">Jenis Ruangan</span>
                    <input type="hidden" name="jenis_ruangan" :value="roomType">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @foreach (['private' => 'Private Room (Per Ruangan)', 'shared' => 'Shared Workspace (Per Kursi)'] as $val => $label)
                            <button
                                type="button"
                                @click="roomType = @js($val)"
                                :class="roomType === @js($val) ? 'bg-[#E9F9CE] border-[#1B3800]' : 'bg-[#F8F8F4] border-slate-200'"
                                class="flex items-center gap-3 px-4 py-3 rounded-2xl border text-left text-xs font-bold text-[#1B3800] cursor-pointer"
                            >
                                <span class="w-4 h-4 rounded-full border-2 border-[#1B3800] flex items-center justify-center shrink-0">
                                    <span x-show="roomType === @js($val)" class="w-2 h-2 rounded-full bg-[#1B3800]"></span>
                                </span>
                                <span>{{ $label }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Kapasitas & Harga (Dinamis sesuai Private / Shared) --}}
            <div class="space-y-4">
                <h2 class="font-sans text-sm font-extrabold text-[#1B3800] pb-2 border-b border-slate-200">Kapasitas &amp; Harga</h2>

                {{-- Private: Kapasitas Ruangan --}}
                <div x-show="roomType === 'private'">
                    <label for="kapasitas" class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">Kapasitas Ruangan (Orang)</label>
                    <input
                        id="kapasitas"
                        name="kapasitas"
                        type="number"
                        min="1"
                        max="200"
                        :required="roomType === 'private'"
                        :disabled="roomType !== 'private'"
                        value="{{ old('kapasitas', $ruangan?->kapasitas ?? '') }}"
                        placeholder="Contoh: 10"
                        class="w-full px-4 py-2.5 rounded-full border border-slate-300 text-xs focus:outline-none focus:border-[#94DD22]"
                    >
                </div>

                {{-- Shared: Jumlah Kursi --}}
                <div x-cloak x-show="roomType === 'shared'">
                    <label for="jumlah_kursi" class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">Jumlah Kursi</label>
                    <input
                        id="jumlah_kursi"
                        name="jumlah_kursi"
                        type="number"
                        min="1"
                        max="200"
                        :required="roomType === 'shared'"
                        :disabled="roomType !== 'shared'"
                        value="{{ $seatCount }}"
                        placeholder="Contoh: 12"
                        class="w-full px-4 py-2.5 rounded-full border border-slate-300 text-xs focus:outline-none focus:border-[#94DD22]"
                    >
                    <p class="mt-1 font-body text-[11px] text-slate-500">Sistem otomatis membuat kode kursi (A1, A2, dst.) sesuai jumlah kursi.</p>
                </div>

                <div>
                    <label
                        for="harga_ruangan"
                        class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5"
                        x-text="roomType === 'shared' ? 'Harga Sewa Per Jam per Kursi' : 'Harga Sewa Per Jam'"
                    >Harga Sewa Per Jam</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-4 flex items-center text-xs font-bold text-slate-500">Rp</span>
                        <input
                            id="harga_ruangan"
                            name="harga_ruangan"
                            type="text"
                            inputmode="numeric"
                            autocomplete="off"
                            data-rupiah-input
                            required
                            value="{{ $hourlyPrice }}"
                            placeholder="50.000"
                            class="w-full pl-10 pr-24 py-2.5 rounded-full border border-slate-300 text-xs focus:outline-none focus:border-[#94DD22]"
                        >
                        <span
                            class="absolute inset-y-0 right-4 flex items-center text-xs text-slate-400"
                            x-text="roomType === 'shared' ? '/ jam / kursi' : '/ jam'"
                        >/ jam</span>
                    </div>
                    <p
                        class="mt-1 font-body text-[11px] text-slate-500"
                        x-text="roomType === 'shared' ? 'Tarif per 1 kursi per jam untuk area Shared Workspace.' : 'Tarif per 1 ruangan penuh per jam untuk Private Room.'"
                    >Tarif per 1 ruangan penuh per jam untuk Private Room.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="harga_sesi_4_jam" class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">
                            Tarif Paket Sesi 4 Jam <span class="font-normal text-slate-500">(opsional)</span>
                        </label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-4 flex items-center text-xs font-bold text-slate-500">Rp</span>
                            <input
                                id="harga_sesi_4_jam"
                                name="harga_sesi_4_jam"
                                type="text"
                                inputmode="numeric"
                                autocomplete="off"
                                data-rupiah-input
                                value="{{ $sesi4Price }}"
                                placeholder="Kosongkan jika pakai tarif per jam"
                                class="w-full pl-10 pr-4 py-2.5 rounded-full border border-slate-300 text-xs focus:outline-none focus:border-[#94DD22]"
                            >
                        </div>
                    </div>
                    <div>
                        <label for="harga_seharian_8_jam" class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">
                            Tarif Paket Seharian 8 Jam <span class="font-normal text-slate-500">(opsional)</span>
                        </label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-4 flex items-center text-xs font-bold text-slate-500">Rp</span>
                            <input
                                id="harga_seharian_8_jam"
                                name="harga_seharian_8_jam"
                                type="text"
                                inputmode="numeric"
                                autocomplete="off"
                                data-rupiah-input
                                value="{{ $seharian8Price }}"
                                placeholder="Kosongkan jika pakai tarif per jam"
                                class="w-full pl-10 pr-4 py-2.5 rounded-full border border-slate-300 text-xs focus:outline-none focus:border-[#94DD22]"
                            >
                        </div>
                    </div>
                </div>
            </div>

            {{-- Foto Ruangan --}}
            <div class="space-y-3">
                <h2 class="font-sans text-sm font-extrabold text-[#1B3800] pb-2 border-b border-slate-200">Foto Ruangan</h2>
                <label class="block rounded-2xl border-2 border-dashed border-slate-300 bg-[#F8FAF4] hover:border-[#94DD22] p-6 text-center cursor-pointer transition-colors">
                    <input name="foto_ruangan" type="file" accept=".jpg,.jpeg,.png,.webp" @change="handlePhoto($event)" class="hidden">
                    <template x-if="!photoPreview">
                        <div class="space-y-1">
                            <iconify-icon icon="lucide:upload-cloud" width="28" height="28" class="mx-auto block text-[#1B3800]"></iconify-icon>
                            <p class="font-sans text-xs font-bold text-[#1B3800]">Unggah Foto Ruangan</p>
                            <p class="font-body text-[11px] text-slate-500">JPG, PNG atau WEBP (maks. 4 MB).</p>
                        </div>
                    </template>
                    <template x-if="photoPreview">
                        <div class="space-y-2">
                            <img :src="photoPreview" alt="Preview" class="h-44 mx-auto rounded-xl object-cover">
                            <p class="font-body text-[11px] text-slate-500">Klik area ini untuk mengganti foto ruangan</p>
                        </div>
                    </template>
                </label>
            </div>

            {{-- Fasilitas Ruangan --}}
            <div class="space-y-3">
                <h2 class="font-sans text-sm font-extrabold text-[#1B3800] pb-2 border-b border-slate-200">Fasilitas Ruangan</h2>
                <template x-for="fid in facilities" :key="fid">
                    <input type="hidden" name="fasilitas[]" :value="fid">
                </template>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    @foreach ($facilityOptions as $fac)
                        <button
                            type="button"
                            @click="toggleFacility({{ (int) $fac->id_fasilitas }})"
                            :class="facilities.includes({{ (int) $fac->id_fasilitas }}) ? 'bg-[#E9F9CE] border-[#1B3800]' : 'bg-[#F8F8F4] border-slate-200'"
                            class="flex items-center gap-3 px-4 py-3 rounded-2xl border text-left text-xs font-semibold text-[#1B3800] cursor-pointer"
                        >
                            <span
                                class="w-4 h-4 rounded-full border border-slate-400 flex items-center justify-center shrink-0"
                                :class="facilities.includes({{ (int) $fac->id_fasilitas }}) && 'bg-[#1B3800] border-[#1B3800]'"
                            >
                                <span x-show="facilities.includes({{ (int) $fac->id_fasilitas }})" class="w-2 h-2 rounded-full bg-white"></span>
                            </span>
                            <span>{{ $fac->nama_fasilitas }}</span>
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Bonus F&B Gratis per Pemesanan --}}
            <div class="space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="font-sans text-xs font-extrabold text-[#1B3800]">Bonus F&amp;B Gratis per Pemesanan</span>
                    @if ($menuOptions->isNotEmpty())
                        <div class="flex items-center gap-2">
                            <select x-model="selectedBonusMenuId" class="px-3 py-1.5 rounded-full border border-slate-200 bg-white text-xs text-[#1B3800]">
                                @foreach ($menuOptions as $m)
                                    <option value="{{ $m->id_menu }}">{{ $m->nama_menu }}</option>
                                @endforeach
                            </select>
                            <button @click="addBonus()" type="button" class="px-3.5 py-1.5 rounded-full bg-[#F4F6EE] hover:bg-[#94DD22]/30 text-[#1B3800] font-sans text-xs font-bold cursor-pointer">
                                + Tambah Bonus
                            </button>
                        </div>
                    @endif
                </div>

                <div class="space-y-2.5">
                    <template x-for="(b, idx) in bonuses" :key="b.id_menu">
                        <div class="rounded-2xl bg-[#EAEAE3] px-4 py-3 flex flex-wrap items-center justify-between gap-3">
                            <input type="hidden" :name="`bonuses[${idx}][id_menu]`" :value="b.id_menu">
                            <input type="hidden" :name="`bonuses[${idx}][jumlah_bonus]`" :value="b.qty">
                            <span class="px-4 py-2 rounded-xl bg-white text-xs font-semibold text-[#1B3800] flex-1 min-w-[200px]" x-text="b.name"></span>
                            <div class="flex items-center gap-2">
                                <span class="text-xs text-[#1B3800] font-medium">Jumlah:</span>
                                <button type="button" @click="b.qty = Math.max(1, b.qty - 1)" class="w-7 h-7 rounded-full bg-white text-[#1B3800] font-bold cursor-pointer">&minus;</button>
                                <span x-text="b.qty" class="w-8 text-center py-1 rounded-lg bg-white text-xs font-bold text-[#1B3800]"></span>
                                <button type="button" @click="b.qty++" class="w-7 h-7 rounded-full bg-[#94DD22] text-[#1B3800] font-bold cursor-pointer">+</button>
                                <button type="button" @click="bonuses.splice(idx, 1)" class="ml-1 text-slate-500 hover:text-red-600 cursor-pointer" aria-label="Hapus bonus">
                                    <iconify-icon icon="lucide:trash-2" width="16" height="16" class="block"></iconify-icon>
                                </button>
                            </div>
                        </div>
                    </template>
                    <p x-show="bonuses.length === 0" class="font-body text-[11px] text-slate-500">
                        Belum ada bonus F&amp;B dipilih (opsional).
                    </p>
                </div>
            </div>

            {{-- Status Ruangan (Diperjelas dengan Pilihan Kartu Aktif / Nonaktif) --}}
            @if ($isEdit && $ruangan && $ruangan->status_persetujuan === 'disetujui')
                <div class="space-y-3">
                    <div class="flex items-center justify-between gap-2 pb-2 border-b border-slate-200">
                        <div>
                            <h2 class="font-sans text-sm font-extrabold text-[#1B3800]">Status Ketersediaan Ruangan</h2>
                            <p class="font-body text-[11px] text-slate-500 mt-0.5">Tentukan apakah ruangan ini ditampilkan ke pelanggan atau dinonaktifkan sementara.</p>
                        </div>
                        <span
                            :class="statusAktif === '1' ? 'bg-[#D7F59E] text-[#1B3800]' : 'bg-slate-200 text-slate-700'"
                            class="px-3 py-1 rounded-full font-sans text-[11px] font-extrabold shrink-0"
                            x-text="statusAktif === '1' ? 'Saat ini: Aktif' : 'Saat ini: Nonaktif'"
                        ></span>
                    </div>

                    <input type="hidden" name="status_aktif" :value="statusAktif">

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <button
                            type="button"
                            @click="statusAktif = '1'"
                            :class="statusAktif === '1'
                                ? 'bg-[#E9F9CE] border-2 border-[#1B3800] shadow-xs'
                                : 'bg-white border border-slate-200 hover:border-[#94DD22]'"
                            class="p-3.5 rounded-2xl text-left flex items-center gap-3 transition-all cursor-pointer"
                        >
                            <span
                                :class="statusAktif === '1' ? 'bg-[#1B3800] text-[#94DD22]' : 'bg-[#F4F6EE] text-[#1B3800]'"
                                class="w-7 h-7 rounded-xl flex items-center justify-center shrink-0 transition-colors"
                            >
                                <iconify-icon icon="lucide:check-circle-2" width="15" height="15"></iconify-icon>
                            </span>
                            <div class="min-w-0">
                                <span class="block font-sans text-xs sm:text-sm font-extrabold text-[#1B3800]">Aktif</span>
                                
                            </div>
                        </button>

                        <button
                            type="button"
                            @click="statusAktif = '0'"
                            :class="statusAktif === '0'
                                ? 'bg-slate-100 border-2 border-slate-600 shadow-xs'
                                : 'bg-white border border-slate-200 hover:border-slate-400'"
                            class="p-3.5 rounded-2xl text-left flex items-center gap-3 transition-all cursor-pointer"
                        >
                            <span
                                :class="statusAktif === '0' ? 'bg-slate-700 text-white' : 'bg-slate-100 text-slate-600'"
                                class="w-7 h-7 rounded-xl flex items-center justify-center shrink-0 transition-colors"
                            >
                                <iconify-icon icon="lucide:eye-off" width="15" height="15"></iconify-icon>
                            </span>
                            <div class="min-w-0">
                                <span class="block font-sans text-xs sm:text-sm font-extrabold text-slate-800">Nonaktif</span>
                               
                            </div>
                        </button>
                    </div>
                </div>
            @else
                <div class="rounded-2xl bg-[#F4F6EE] px-4 py-3 flex items-center gap-2.5 text-xs text-[#1B3800]">
                    <span class="w-5 h-5 rounded-full border border-[#1B3800] flex items-center justify-center text-[10px] font-bold shrink-0">i</span>
                    <p>Ruangan baru otomatis berstatus <strong>Menunggu Persetujuan Owner</strong> (nonaktif sementara) sebelum tampil di katalog pelanggan.</p>
                </div>
            @endif

            {{-- Tombol Batal & Simpan --}}
            <div class="grid grid-cols-2 gap-4 pt-2">
                <a href="{{ route('admin.spaces') }}" class="py-3 rounded-full border border-slate-300 text-center font-sans text-xs font-bold text-[#1B3800] hover:bg-slate-50">
                    Batal
                </a>
                <button type="submit" class="py-3 rounded-full bg-[#1B3800] hover:bg-[#274f02] text-white font-sans text-xs font-bold cursor-pointer">
                    {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Ruangan' }}
                </button>
            </div>
        </form>
    </div>
@endsection
