@extends(app(\App\Services\RolePermissionService::class)->layoutForUser(auth()->user(), 'layouts.admin'))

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
    $initialRoomType = old('jenis_ruangan', $ruangan?->jenis_ruangan ?? 'shared');
    $initialActive = old('status_aktif', $ruangan ? ($ruangan->status_aktif ? '1' : '0') : '1');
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
            bonuses: (@js($initialBonuses)).map((b, i) => ({
                uid: 'init-' + i + '-' + b.id_menu,
                id_menu: String(b.id_menu),
                name: b.name,
                qty: Number(b.qty || 1),
            })),
            menuCatalog: @js($menuPickerList),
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
                if (!this.menuCatalog.length) return;
                const usedIds = new Set(this.bonuses.map((b) => String(b.id_menu)));
                const nextMenu = this.menuCatalog.find((m) => !usedIds.has(String(m.id))) || this.menuCatalog[0];
                this.bonuses.push({
                    uid: 'row-' + Date.now() + '-' + Math.random().toString(36).slice(2, 7),
                    id_menu: String(nextMenu.id),
                    name: nextMenu.name,
                    qty: 1,
                });
            }
        }"
        class="w-full"
    >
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

            {{-- ================= HEADER BREADCRUMB & AKSI ATAS ================= --}}
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200/80">
                <div class="min-w-0">
                    <nav class="flex items-center gap-1.5 font-body text-xs text-slate-500">
                        <a href="{{ route('admin.spaces') }}" wire:navigate class="hover:text-[#1B3800] transition-colors">
                            Manajemen Ruangan
                        </a>
                        <span>/</span>
                        <span class="font-bold text-[#1B3800]">{{ $isEdit ? 'Edit Ruangan' : 'Tambah Ruangan' }}</span>
                    </nav>
                    <div class="mt-1 flex flex-wrap items-center gap-2.5">
                        <h1 class="font-sans text-2xl sm:text-[26px] font-extrabold text-[#1B3800] tracking-tight">
                            {{ $isEdit ? 'Edit Ruangan' : 'Tambah Ruangan' }}
                        </h1>
                        @if ($isEdit && $ruangan)
                            <span class="px-3 py-1 rounded-full text-[11px] font-bold {{ $ruangan->status_persetujuan === 'disetujui' ? 'bg-[#D7F59E] text-[#1B3800]' : ($ruangan->status_persetujuan === 'ditolak' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-800') }}">
                                Persetujuan: {{ ucfirst($ruangan->status_persetujuan) }}
                            </span>
                        @endif
                    </div>
                    <p class="mt-0.5 font-body text-xs sm:text-sm text-slate-500">
                        {{ $isEdit
                            ? 'Perbarui informasi ruangan, kapasitas, tarif, foto, fasilitas, dan bonus F&B.'
                            : 'Lengkapi informasi berikut untuk menambahkan ruangan baru ke Pangrango Space.' }}
                    </p>
                </div>

                <div class="flex items-center gap-2.5 shrink-0">
                    <a
                        href="{{ route('admin.spaces') }}"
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
                        <span>{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Ruangan' }}</span>
                    </button>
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

            {{-- ================= LAYOUT 2 KOLOM ================= --}}
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

                {{-- KOLOM KIRI (7/12): INFORMASI, KAPASITAS & HARGA, BONUS --}}
                <div class="lg:col-span-7 space-y-6">

                    {{-- Card 1: Informasi Ruangan --}}
                    <section class="rounded-3xl border border-slate-200/90 bg-white p-5 sm:p-6 space-y-5 shadow-2xs">
                        <h2 class="font-sans text-base font-extrabold text-[#1B3800] pb-3 border-b border-slate-100">
                            Informasi Ruangan
                        </h2>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="nama_ruangan" class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">Nama Ruangan</label>
                                <input
                                    id="nama_ruangan"
                                    name="nama_ruangan"
                                    type="text"
                                    required
                                    value="{{ old('nama_ruangan', $ruangan?->nama_ruangan ?? '') }}"
                                    placeholder="Contoh: Cozy Haven"
                                    class="w-full px-4 py-2.5 rounded-full border border-slate-200 bg-[#F8FAF4] text-xs text-[#1B3800] placeholder:text-slate-400 focus:outline-none focus:bg-white focus:border-[#94DD22]"
                                >
                            </div>

                            <div>
                                <label for="status_aktif_select" class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">Status Ruangan</label>
                                <select
                                    id="status_aktif_select"
                                    name="status_aktif"
                                    x-model="statusAktif"
                                    class="w-full px-4 py-2.5 rounded-full border border-slate-200 bg-[#F4F6EE] text-xs font-semibold text-[#1B3800] focus:outline-none focus:border-[#94DD22] cursor-pointer"
                                >
                                    <option value="1" @selected((string) $initialActive === '1')>Aktif</option>
                                    <option value="0" @selected((string) $initialActive === '0')>Nonaktif</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <span class="block font-sans text-xs font-bold text-[#1B3800] mb-2">Jenis Ruangan</span>
                            <input type="hidden" name="jenis_ruangan" :value="roomType">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <button
                                    type="button"
                                    @click="roomType = 'shared'"
                                    :class="roomType === 'shared' ? 'bg-[#E9F9CE] border-2 border-[#1B3800]' : 'bg-[#F8FAF4] border border-slate-200 hover:border-[#94DD22]'"
                                    class="flex items-start gap-3 px-4 py-3 rounded-2xl text-left transition-colors cursor-pointer"
                                >
                                    <span
                                        class="mt-0.5 w-4 h-4 rounded-full border-2 flex items-center justify-center shrink-0"
                                        :class="roomType === 'shared' ? 'border-[#1B3800]' : 'border-slate-400'"
                                    >
                                        <span x-show="roomType === 'shared'" class="w-2 h-2 rounded-full bg-[#1B3800]"></span>
                                    </span>
                                    <span class="min-w-0">
                                        <span class="block font-sans text-xs font-bold text-[#1B3800]">Shared Workspace</span>
                                        <span class="block font-body text-[11px] text-slate-500 mt-0.5">Area kerja bersama terbuka</span>
                                    </span>
                                </button>

                                <button
                                    type="button"
                                    @click="roomType = 'private'"
                                    :class="roomType === 'private' ? 'bg-[#E9F9CE] border-2 border-[#1B3800]' : 'bg-[#F8FAF4] border border-slate-200 hover:border-[#94DD22]'"
                                    class="flex items-start gap-3 px-4 py-3 rounded-2xl text-left transition-colors cursor-pointer"
                                >
                                    <span
                                        class="mt-0.5 w-4 h-4 rounded-full border-2 flex items-center justify-center shrink-0"
                                        :class="roomType === 'private' ? 'border-[#1B3800]' : 'border-slate-400'"
                                    >
                                        <span x-show="roomType === 'private'" class="w-2 h-2 rounded-full bg-[#1B3800]"></span>
                                    </span>
                                    <span class="min-w-0">
                                        <span class="block font-sans text-xs font-bold text-[#1B3800]">Private Room</span>
                                        <span class="block font-body text-[11px] text-slate-500 mt-0.5">Ruang meeting atau pod privat</span>
                                    </span>
                                </button>
                            </div>
                        </div>

                        <div>
                            <label for="deskripsi" class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">Deskripsi Ruangan</label>
                            <textarea
                                id="deskripsi"
                                name="deskripsi"
                                rows="4"
                                placeholder="Masukkan deskripsi ruangan..."
                                class="w-full px-4 py-3 rounded-2xl border border-slate-200 bg-[#F8FAF4] text-xs text-[#1B3800] placeholder:text-slate-400 focus:outline-none focus:bg-white focus:border-[#94DD22] resize-none"
                            >{{ old('deskripsi', $ruangan?->deskripsi ?? '') }}</textarea>
                        </div>
                    </section>

                    {{-- Card 2: Kapasitas & Harga --}}
                    <section class="rounded-3xl border border-slate-200/90 bg-white p-5 sm:p-6 space-y-5 shadow-2xs">
                        <h2 class="font-sans text-base font-extrabold text-[#1B3800] pb-3 border-b border-slate-100">
                            Kapasitas &amp; Harga
                        </h2>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            {{-- Kapasitas Ruangan (Aktif saat Private Room) --}}
                            <div :class="roomType !== 'private' ? 'opacity-65' : ''">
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
                                    placeholder="Contoh: 10 orang"
                                    class="w-full px-4 py-2.5 rounded-full border border-slate-200 bg-[#F8FAF4] text-xs text-[#1B3800] placeholder:text-slate-400 focus:outline-none focus:bg-white focus:border-[#94DD22] disabled:cursor-not-allowed"
                                >
                                <p x-show="roomType !== 'private'" class="mt-1 font-body text-[10px] text-slate-400">Mengikuti jumlah kursi pada mode Shared.</p>
                            </div>

                            {{-- Jumlah Kursi (Aktif saat Shared Workspace) --}}
                            <div :class="roomType !== 'shared' ? 'opacity-65' : ''">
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
                                    placeholder="Contoh: 10 kursi"
                                    class="w-full px-4 py-2.5 rounded-full border border-slate-200 bg-[#F8FAF4] text-xs text-[#1B3800] placeholder:text-slate-400 focus:outline-none focus:bg-white focus:border-[#94DD22] disabled:cursor-not-allowed"
                                >
                                <p x-show="roomType === 'shared'" class="mt-1 font-body text-[10px] text-slate-500">Kode kursi (A1, A2, dst.) dibuat otomatis.</p>
                            </div>
                        </div>

                        <div>
                            <label
                                for="harga_ruangan"
                                class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5"
                                x-text="roomType === 'shared' ? 'Harga Sewa (Per Kursi)' : 'Harga Sewa'"
                            >Harga Sewa</label>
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
                                    placeholder="0"
                                    class="w-full pl-10 pr-24 py-2.5 rounded-full border border-slate-200 bg-[#F8FAF4] text-xs font-semibold text-[#1B3800] placeholder:text-slate-400 focus:outline-none focus:bg-white focus:border-[#94DD22]"
                                >
                                <span
                                    class="absolute inset-y-0 right-4 flex items-center text-xs text-slate-400"
                                    x-text="roomType === 'shared' ? '/ jam / kursi' : '/ jam'"
                                >/ jam</span>
                            </div>
                            <p class="mt-1.5 font-body text-[11px] text-slate-500">
                                Harga sewa disesuaikan dengan jenis ruangan dan durasi penggunaan.
                            </p>
                        </div>

                        
                    </section>

                    {{-- Card 3: Bonus F&B Gratis per Pemesanan --}}
                    <section class="rounded-3xl border border-slate-200/90 bg-white p-5 sm:p-6 space-y-4 shadow-2xs">
                        <h2 class="font-sans text-base font-extrabold text-[#1B3800]">
                            Bonus F&amp;B Gratis per Pemesanan
                        </h2>

                        @if ($menuOptions->isNotEmpty())
                            <div class="flex flex-wrap items-center gap-3 pb-4 border-b border-slate-200/70">
                                <span class="font-sans text-xs font-bold text-[#1B3800]">Pilih dari Katalog</span>
                                <button
                                    @click="addBonus()"
                                    type="button"
                                    class="px-4 py-2 rounded-full bg-[#F4F6EE] border border-slate-200/80 hover:bg-[#D7F59E] text-[#1B3800] font-sans text-xs font-bold transition-colors cursor-pointer"
                                >
                                    + Tambah Bonus
                                </button>
                            </div>
                        @endif

                        <div class="space-y-3">
                            <template x-for="(b, idx) in bonuses" :key="b.uid">
                                <div class="rounded-2xl bg-[#F4F6EE] border border-slate-200/60 px-3.5 py-3 flex flex-wrap sm:flex-nowrap items-center justify-between gap-3">
                                    <input type="hidden" :name="`bonuses[${idx}][jumlah_bonus]`" :value="b.qty">

                                    <select
                                        :name="`bonuses[${idx}][id_menu]`"
                                        x-model="b.id_menu"
                                        class="w-full sm:flex-1 min-w-[200px] px-3.5 py-2.5 rounded-xl bg-white border border-slate-200/70 text-xs font-semibold text-[#1B3800] focus:outline-none focus:border-[#94DD22] cursor-pointer"
                                    >
                                        @foreach ($menuOptions as $m)
                                            <option value="{{ $m->id_menu }}">{{ $m->nama_menu }}</option>
                                        @endforeach
                                    </select>

                                    <div class="flex items-center gap-2 shrink-0 ml-auto">
                                        <span class="text-xs text-slate-600 font-medium">Jumlah:</span>
                                        <button
                                            type="button"
                                            @click="b.qty = Math.max(1, b.qty - 1)"
                                            class="w-8 h-8 rounded-full bg-white border border-slate-200/80 hover:bg-slate-50 text-[#1B3800] font-bold text-xs inline-flex items-center justify-center shadow-2xs cursor-pointer"
                                        >&minus;</button>
                                        <span x-text="b.qty" class="w-10 h-8 rounded-xl bg-white border border-slate-200/80 text-xs font-bold text-[#1B3800] inline-flex items-center justify-center"></span>
                                        <button
                                            type="button"
                                            @click="b.qty++"
                                            class="w-8 h-8 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-bold text-xs inline-flex items-center justify-center cursor-pointer"
                                        >+</button>
                                        <button
                                            type="button"
                                            @click="bonuses.splice(idx, 1)"
                                            class="ml-1 p-1 text-slate-500 hover:text-red-600 transition-colors cursor-pointer"
                                            aria-label="Hapus bonus"
                                        >
                                            <iconify-icon icon="lucide:trash-2" width="16" height="16" class="block"></iconify-icon>
                                        </button>
                                    </div>
                                </div>
                            </template>
                            <p x-show="bonuses.length === 0" class="font-body text-xs text-slate-500">
                                Belum ada bonus F&amp;B dipilih (opsional). Klik <strong>+ Tambah Bonus</strong> untuk menambahkan menu gratis.
                            </p>
                        </div>
                    </section>
                </div>

                {{-- KOLOM KANAN (5/12): FOTO RUANGAN, FASILITAS, INFO & AKSI --}}
                <div class="lg:col-span-5 space-y-6">

                    {{-- Card 4: Foto Ruangan --}}
                    <section class="rounded-3xl border border-slate-200/90 bg-white p-5 sm:p-6 space-y-4 shadow-2xs">
                        <h2 class="font-sans text-base font-extrabold text-[#1B3800] pb-3 border-b border-slate-100">
                            Foto Ruangan
                        </h2>
                        <label class="block rounded-2xl border-2 border-dashed border-[#C3E69A] bg-[#F8FAF4] hover:border-[#94DD22] p-6 sm:p-8 text-center cursor-pointer transition-colors">
                            <input name="foto_ruangan" type="file" accept=".jpg,.jpeg,.png,.webp" @change="handlePhoto($event)" class="hidden">
                            <template x-if="!photoPreview">
                                <div class="space-y-2">
                                    <span class="mx-auto w-11 h-11 rounded-2xl bg-[#D7F59E] text-[#1B3800] inline-flex items-center justify-center">
                                        <iconify-icon icon="lucide:upload-cloud" width="22" height="22" class="block"></iconify-icon>
                                    </span>
                                    <p class="font-sans text-xs font-bold text-[#1B3800]">Unggah Foto Ruangan</p>
                                    <p class="font-body text-[11px] text-slate-500">Format JPG, PNG, atau WEBP (maks. 4 MB).</p>
                                </div>
                            </template>
                            <template x-if="photoPreview">
                                <div class="space-y-2">
                                    <img :src="photoPreview" alt="Preview" class="h-48 w-full rounded-xl object-cover">
                                    <p class="font-body text-[11px] text-slate-500">Klik area ini untuk mengganti foto ruangan</p>
                                </div>
                            </template>
                        </label>
                    </section>

                    {{-- Card 5: Fasilitas Ruangan --}}
                    <section class="rounded-3xl border border-slate-200/90 bg-white p-5 sm:p-6 space-y-4 shadow-2xs">
                        <h2 class="font-sans text-base font-extrabold text-[#1B3800] pb-3 border-b border-slate-100">
                            Fasilitas Ruangan
                        </h2>
                        <template x-for="fid in facilities" :key="fid">
                            <input type="hidden" name="fasilitas[]" :value="fid">
                        </template>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            @foreach ($facilityOptions as $fac)
                                @php $fid = (int) $fac->id_fasilitas; @endphp
                                <button
                                    type="button"
                                    @click="toggleFacility({{ $fid }})"
                                    :class="facilities.includes({{ $fid }}) ? 'bg-[#F7FAF1] border-[#94DD22]' : 'bg-[#F8FAF4] border-slate-200 hover:border-[#C3E69A]'"
                                    class="flex items-center gap-2.5 px-3.5 py-3 rounded-2xl border text-left text-xs font-semibold text-[#1B3800] transition-colors cursor-pointer"
                                >
                                    <span
                                        class="w-4 h-4 rounded-sm border flex items-center justify-center shrink-0 transition-colors"
                                        :class="facilities.includes({{ $fid }}) ? 'bg-[#1B3800] border-[#1B3800] text-white' : 'bg-white border-slate-300'"
                                    >
                                        <iconify-icon x-show="facilities.includes({{ $fid }})" icon="lucide:check" width="12" height="12" class="block"></iconify-icon>
                                    </span>
                                    <span class="leading-snug">{{ $fac->nama_fasilitas }}</span>
                                </button>
                            @endforeach
                        </div>
                    </section>

                    @if (!($isEdit && $ruangan && $ruangan->status_persetujuan === 'disetujui'))
                        <div class="rounded-2xl border border-[#C3E69A]/70 bg-[#F4F6EE] px-4 py-3.5 flex items-start gap-2.5 text-xs text-[#1B3800]">
                            <iconify-icon icon="lucide:info" width="16" height="16" class="text-[#1B3800] shrink-0 mt-0.5"></iconify-icon>
                            <p class="leading-relaxed">
                                Ruangan baru otomatis berstatus <strong>Menunggu Persetujuan Owner</strong> sebelum ditampilkan ke katalog pelanggan.
                            </p>
                        </div>
                    @endif

                    {{-- Card 6: Tombol Aksi Bawah --}}
                    <section class="rounded-3xl border border-slate-200/90 bg-white p-4 sm:p-5 flex items-center justify-end gap-3 shadow-2xs">
                        <a
                            href="{{ route('admin.spaces') }}"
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
                            <span>{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Ruangan' }}</span>
                        </button>
                    </section>
                </div>

            </div>
        </form>
    </div>
@endsection
