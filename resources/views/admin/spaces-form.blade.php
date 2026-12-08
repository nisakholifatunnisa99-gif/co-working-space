@extends('layouts.admin')

@php
    $isEdit = isset($space) && $space !== null;
    $facilityOptions = collect($facilityOptions ?? []);
    $menuOptions = collect($menuOptions ?? []);

    $defaultRoomType = old(
        'jenis_ruangan',
        $isEdit ? ($space->isPrivate() ? 'Private Room' : 'Shared Workspace') : 'Shared Workspace'
    );

    $initialFacilities = collect(old('facilities', $selectedFacilities ?? []))
        ->map(fn ($id) => (int) $id)
        ->values()
        ->all();

    $initialBonuses = collect(old('bonuses', $bonusCatalog ?? []))
        ->map(fn ($b) => [
            'id_menu' => (int) ($b['id_menu'] ?? 0),
            'name'    => $b['name'] ?? ($menuOptions->firstWhere('id_menu', (int) ($b['id_menu'] ?? 0))?->nama_menu ?? 'Menu'),
            'qty'     => max(1, (int) ($b['qty'] ?? 1)),
        ])
        ->filter(fn ($b) => $b['id_menu'] > 0)
        ->values()
        ->all();

    $initialStatus = old('status', $isEdit ? ($space->status_aktif ? 'Aktif' : 'Nonaktif') : 'Aktif');
    $initialPhoto = $isEdit ? $space->fotoUrl() : '';

    $menuChoicesJs = $menuOptions->map(fn ($m) => [
        'id_menu' => (int) $m->id_menu,
        'name'    => $m->nama_menu,
    ])->values()->all();
@endphp

@section('title', ($isEdit ? 'Edit Ruangan' : 'Tambah Ruangan') . ' — Admin Pangrango Space')

@section('content')
    <div
        x-data="{
            roomType: @js($defaultRoomType),
            facilities: @js($initialFacilities),
            photoPreview: @js($initialPhoto),
            status: @js($initialStatus),
            menuChoices: @js($menuChoicesJs),
            bonuses: @js($initialBonuses),
            newBonusId: @js($menuChoicesJs[0]['id_menu'] ?? ''),
            toggleFacility(id) {
                this.facilities = this.facilities.includes(id)
                    ? this.facilities.filter((x) => x !== id)
                    : [...this.facilities, id];
            },
            handlePhoto(e) {
                const file = e.target.files[0];
                if (file) this.photoPreview = URL.createObjectURL(file);
            },
            addBonus() {
                const id = Number(this.newBonusId);
                if (!id) return;
                const existing = this.bonuses.find((b) => Number(b.id_menu) === id);
                if (existing) {
                    existing.qty++;
                    return;
                }
                const found = this.menuChoices.find((m) => Number(m.id_menu) === id);
                if (found) this.bonuses.push({ id_menu: found.id_menu, name: found.name, qty: 1 });
            }
        }"
        class="max-w-3xl space-y-6"
    >
        <div>
            <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800]">
                {{ $isEdit ? 'Edit Ruangan' : 'Tambah Ruangan' }}
            </h1>
            <p class="mt-1 font-body text-xs sm:text-sm text-slate-600">
                {{ $isEdit ? 'Perbarui informasi ruangan coworking di Pangrango Space.' : 'Lengkapi informasi berikut untuk menambahkan ruangan baru ke Pangrango Space.' }}
            </p>
        </div>

        @if ($errors->any())
            <div class="p-3.5 rounded-2xl bg-red-50 border border-red-200 text-xs text-red-700 space-y-1">
                @foreach ($errors->all() as $err)
                    <p>&bull; {{ $err }}</p>
                @endforeach
            </div>
        @endif

        <form
            action="{{ $isEdit ? route('admin.spaces.update', $space->id_ruangan) : route('admin.spaces.store') }}"
            method="POST"
            enctype="multipart/form-data"
            class="space-y-6"
        >
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <input type="hidden" name="jenis_ruangan" :value="roomType">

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
                        value="{{ old('nama_ruangan', $isEdit ? $space->nama_ruangan : '') }}"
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
                    >{{ old('deskripsi', $isEdit ? $space->deskripsi : '') }}</textarea>
                </div>

                <div>
                    <span class="block font-sans text-xs font-bold text-[#1B3800] mb-2">Jenis Ruangan</span>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        @foreach (['Lounge Area', 'Shared Workspace', 'Private Room'] as $rt)
                            <button
                                type="button"
                                @click="roomType = @js($rt)"
                                :class="roomType === @js($rt) ? 'bg-[#E9F9CE] border-[#1B3800]' : 'bg-[#F8F8F4] border-slate-200'"
                                class="flex items-center gap-3 px-4 py-3 rounded-2xl border text-left text-xs font-bold text-[#1B3800] cursor-pointer"
                            >
                                <span class="w-4 h-4 rounded-full border-2 border-[#1B3800] flex items-center justify-center shrink-0">
                                    <span x-show="roomType === @js($rt)" class="w-2 h-2 rounded-full bg-[#1B3800]"></span>
                                </span>
                                <span>{{ $rt }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Kapasitas & Harga --}}
            <div class="space-y-4">
                <h2 class="font-sans text-sm font-extrabold text-[#1B3800] pb-2 border-b border-slate-200">Kapasitas &amp; Harga</h2>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="kapasitas" class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">Kapasitas Ruangan</label>
                        <input
                            id="kapasitas"
                            name="kapasitas"
                            type="text"
                            value="{{ old('kapasitas', $isEdit ? $space->kapasitas : '') }}"
                            placeholder="Contoh: 10 orang"
                            class="w-full px-4 py-2.5 rounded-full border border-slate-300 text-xs focus:outline-none focus:border-[#94DD22]"
                        >
                    </div>
                    <div>
                        <label for="jumlah_kursi" class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">Jumlah Kursi</label>
                        <input
                            id="jumlah_kursi"
                            name="jumlah_kursi"
                            type="number"
                            min="1"
                            required
                            value="{{ old('jumlah_kursi', $isEdit ? $space->jumlahKursiEfektif() : 1) }}"
                            placeholder="Contoh: 10"
                            class="w-full px-4 py-2.5 rounded-full border border-slate-300 text-xs focus:outline-none focus:border-[#94DD22]"
                        >
                    </div>
                </div>

                <div>
                    <label for="harga_ruangan" class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">Harga Sewa</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-4 flex items-center text-xs font-bold text-slate-500">Rp</span>
                        <input
                            id="harga_ruangan"
                            name="harga_ruangan"
                            type="number"
                            min="0"
                            required
                            value="{{ old('harga_ruangan', $isEdit ? $space->hargaPerJam() : '') }}"
                            placeholder="0 / jam"
                            class="w-full pl-10 pr-14 py-2.5 rounded-full border border-slate-300 text-xs focus:outline-none focus:border-[#94DD22]"
                        >
                        <span class="absolute inset-y-0 right-4 flex items-center text-xs text-slate-400">/ jam</span>
                    </div>
                    <p class="mt-1 font-body text-[11px] text-slate-500">Harga sewa disesuaikan dengan jenis ruangan dan durasi penggunaan.</p>
                </div>
            </div>

            {{-- Foto Ruangan --}}
            <div class="space-y-3">
                <h2 class="font-sans text-sm font-extrabold text-[#1B3800] pb-2 border-b border-slate-200">Foto Ruangan</h2>
                <label class="block rounded-2xl border-2 border-dashed border-slate-300 bg-[#F8FAF4] hover:border-[#94DD22] p-6 text-center cursor-pointer transition-colors">
                    <input type="file" name="foto_ruangan" accept=".jpg,.jpeg,.png,.webp" @change="handlePhoto($event)" class="hidden">
                    <template x-if="!photoPreview">
                        <div class="space-y-1">
                            <iconify-icon icon="lucide:upload-cloud" width="28" height="28" class="mx-auto block text-[#1B3800]"></iconify-icon>
                            <p class="font-sans text-xs font-bold text-[#1B3800]">Unggah Foto Ruangan</p>
                            <p class="font-body text-[11px] text-slate-500">JPG, PNG atau WEBP.</p>
                        </div>
                    </template>
                    <template x-if="photoPreview">
                        <img :src="photoPreview" alt="Preview" class="h-44 mx-auto rounded-xl object-cover">
                    </template>
                </label>
            </div>

            {{-- Fasilitas Ruangan --}}
            <div class="space-y-3">
                <h2 class="font-sans text-sm font-extrabold text-[#1B3800] pb-2 border-b border-slate-200">Fasilitas Ruangan</h2>

                <template x-for="fid in facilities" :key="fid">
                    <input type="hidden" name="facilities[]" :value="fid">
                </template>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    @foreach ($facilityOptions as $fac)
                        <button
                            type="button"
                            @click="toggleFacility({{ (int) $fac->id_fasilitas }})"
                            :class="facilities.includes({{ (int) $fac->id_fasilitas }}) ? 'bg-[#E9F9CE] border-[#1B3800]' : 'bg-[#F8F8F4] border-slate-200'"
                            class="flex items-center gap-3 px-4 py-3 rounded-2xl border text-left text-xs font-semibold text-[#1B3800] cursor-pointer"
                            title="{{ $fac->deskripsi ?? '' }}"
                        >
                            <span class="w-4 h-4 rounded-full border border-slate-400 flex items-center justify-center shrink-0" :class="facilities.includes({{ (int) $fac->id_fasilitas }}) && 'bg-[#1B3800] border-[#1B3800]'">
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
                            <select x-model="newBonusId" class="px-3 py-1.5 rounded-full border border-slate-200 bg-white text-xs text-[#1B3800]">
                                @foreach ($menuOptions as $mOpt)
                                    <option value="{{ $mOpt->id_menu }}">{{ $mOpt->nama_menu }}</option>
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
                            <input type="hidden" :name="`bonuses[${idx}][qty]`" :value="b.qty">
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
                </div>
            </div>

            {{-- Status Ruangan --}}
            <div>
                <label for="status" class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">Status Ruangan</label>
                <select id="status" name="status" x-model="status" class="w-full px-4 py-2.5 rounded-full bg-[#EAEAE3] text-xs font-semibold text-[#1B3800]">
                    <option value="Aktif">Aktif</option>
                    <option value="Nonaktif">Nonaktif</option>
                </select>
            </div>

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
