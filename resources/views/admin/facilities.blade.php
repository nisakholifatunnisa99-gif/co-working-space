@extends(app(\App\Services\RolePermissionService::class)->layoutForUser(auth()->user(), 'layouts.admin'))

@php
    $facilities = $facilities ?? [];
    $permService = app(\App\Services\RolePermissionService::class);
    $userRole = (string) (auth()->user()?->peran ?? \App\Models\Pengguna::PERAN_ADMIN);
    $canCreateFacility = $permService->hasPermission($userRole, 'manajemen_ruangan', 'C');
    $canUpdateFacility = $permService->hasPermission($userRole, 'manajemen_ruangan', 'U');
    $canDeleteFacility = $permService->hasPermission($userRole, 'manajemen_ruangan', 'D');
    $facilitiesConfig = [
        'facilities' => $facilities,
        'storeUrl' => route('admin.facilities.store'),
    ];

    $iconChoices = [
        'lucide:sparkles',
        'lucide:wifi',
        'lucide:tv',
        'lucide:presentation',
        'lucide:wind',
        'lucide:plug-zap',
        'lucide:coffee',
        'lucide:armchair',
    ];
@endphp

@section('title', 'Manajemen Fasilitas — Admin Pangrango Space')

@section('content')
    <script type="application/json" id="admin-facilities-config">@json($facilitiesConfig)</script>

    <div x-data="adminFacilities()" @keydown.escape.window="deleteItem = null" class="space-y-6">

        {{-- Flash Messages & Validation Errors --}}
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

        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-200/80">
            <div>
                <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">Manajemen Fasilitas</h1>
                <p class="mt-0.5 font-body text-xs sm:text-sm text-slate-600">Kelola daftar fasilitas ruangan coworking yang dapat dipilih saat menambah ruangan baru</p>
            </div>
            <span
                class="self-start sm:self-auto px-4 py-1.5 rounded-full bg-[#D7F59E] text-[#1B3800] font-sans text-xs font-bold shrink-0"
                x-text="`${facilities.length} Fasilitas Terdaftar`"
            ></span>
        </div>

        {{-- Split Layout: Kiri Daftar Fasilitas, Kanan Form Tambah/Edit --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

            {{-- Kolom Kiri: Search + Tabel Ringkas --}}
            <div class="{{ ($canCreateFacility || $canUpdateFacility) ? 'lg:col-span-8' : 'lg:col-span-12' }} space-y-3.5">
                <div class="flex items-center gap-2.5">
                    <div class="relative flex-1">
                        <span class="absolute inset-y-0 left-3.5 flex items-center text-slate-400 pointer-events-none">
                            <iconify-icon icon="lucide:search" width="15" height="15" class="block"></iconify-icon>
                        </span>
                        <input
                            x-model="search"
                            type="search"
                            placeholder="Cari nama atau deskripsi fasilitas..."
                            class="w-full pl-9 pr-4 py-2.5 rounded-full bg-white border border-slate-200 text-xs text-[#1B3800] placeholder:text-slate-400 focus:outline-none focus:border-[#94DD22]"
                        >
                    </div>
                    @include('partials.view-mode-toggle', ['model' => 'viewMode', 'label' => 'Tampilan daftar fasilitas'])
                </div>

                <div x-show="viewMode === 'table'" class="rounded-2xl border border-slate-200 bg-white overflow-x-auto">
                    <table x-show="filtered.length > 0" class="w-full text-left border-collapse min-w-[560px]">
                        <thead>
                            <tr class="bg-[#F4F6EE] text-[#1B3800] font-sans text-xs font-bold">
                                <th class="py-3 px-4 w-16 text-center">Logo</th>
                                <th class="py-3 px-4 w-1/3">Fasilitas</th>
                                <th class="py-3 px-4">Deskripsi</th>
                                <th class="py-3 px-4 text-right w-32">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200/80 font-body text-xs">
                            <template x-for="fac in filtered" :key="fac.id">
                                <tr
                                    :class="editingId === fac.id ? 'bg-[#EEFAD9]/70' : 'hover:bg-slate-50/70'"
                                    class="transition-colors"
                                >
                                    <td class="py-3 px-4">
                                        <div class="w-10 h-10 mx-auto rounded-xl bg-[#F4F6EE] border border-[#C3E69A]/70 text-[#1B3800] flex items-center justify-center overflow-hidden shrink-0">
                                            <template x-if="fac.is_image_logo && fac.logo_url">
                                                <img :src="fac.logo_url" :alt="fac.name" class="w-full h-full object-cover">
                                            </template>
                                            <template x-if="!fac.is_image_logo">
                                                <span x-html="iconSvg(fac.icon)"></span>
                                            </template>
                                        </div>
                                    </td>
                                    <td class="py-3 px-4">
                                        <div class="min-w-0">
                                            <p class="font-sans font-bold text-[#1B3800] leading-snug" x-text="fac.name"></p>
                                            <span
                                                class="inline-block mt-0.5 px-2 py-0.5 rounded-full bg-[#F4F6EE] text-[#1B3800] font-sans text-[10px] font-bold"
                                                x-text="`${fac.rooms_count || 0} Ruangan`"
                                            ></span>
                                        </div>
                                    </td>
                                    <td class="py-3 px-4 text-slate-600 leading-relaxed" x-text="fac.desc"></td>
                                    <td class="py-3 px-4 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            @if ($canUpdateFacility)
                                                <button
                                                    @click="startEdit(fac)"
                                                    type="button"
                                                    class="px-3 py-1 rounded-full border border-slate-200 hover:bg-[#F4F6EE] hover:border-[#1B3800]/40 active:bg-[#D7F59E] active:border-[#1B3800] active:scale-95 font-sans text-[11px] font-bold text-[#1B3800] cursor-pointer transition-all duration-150"
                                                >
                                                    Edit
                                                </button>
                                            @endif
                                            @if ($canDeleteFacility)
                                                <button
                                                    @click="deleteItem = fac"
                                                    type="button"
                                                    class="px-3 py-1 rounded-full border border-red-200 hover:bg-red-50 hover:border-red-300 active:bg-red-100 active:border-red-400 active:scale-95 font-sans text-[11px] font-bold text-red-600 cursor-pointer transition-all duration-150"
                                                >
                                                    Hapus
                                                </button>
                                            @endif
                                            @if (! $canUpdateFacility && ! $canDeleteFacility)
                                                <span class="text-[11px] text-slate-400">Hanya Lihat</span>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>

                    <div x-cloak x-show="filtered.length === 0" class="p-8 text-center font-body text-xs text-slate-500">
                        <span x-text="facilities.length === 0 ? 'Belum ada data fasilitas di database.' : 'Tidak ada fasilitas yang cocok dengan pencarian.'"></span>
                    </div>
                </div>

                {{-- Mode Kartu Grid Fasilitas --}}
                <div x-cloak x-show="viewMode === 'grid'" class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <template x-for="fac in filtered" :key="`card-${fac.id}`">
                        <article
                            :class="editingId === fac.id ? 'border-[#94DD22] bg-[#EEFAD9]/60' : 'border-slate-200 bg-white hover:border-[#C3E69A]'"
                            class="rounded-2xl border p-4 flex flex-col justify-between gap-3 transition-colors shadow-2xs"
                        >
                            <div class="flex items-start gap-3">
                                <div class="w-11 h-11 rounded-xl bg-[#F4F6EE] border border-[#C3E69A]/70 text-[#1B3800] flex items-center justify-center overflow-hidden shrink-0">
                                    <template x-if="fac.is_image_logo && fac.logo_url">
                                        <img :src="fac.logo_url" :alt="fac.name" class="w-full h-full object-cover">
                                    </template>
                                    <template x-if="!fac.is_image_logo">
                                        <span x-html="iconSvg(fac.icon)"></span>
                                    </template>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <p class="font-sans text-sm font-extrabold text-[#1B3800] leading-snug" x-text="fac.name"></p>
                                    <span
                                        class="inline-block mt-1 px-2 py-0.5 rounded-full bg-[#F4F6EE] text-[#1B3800] font-sans text-[10px] font-bold"
                                        x-text="`${fac.rooms_count || 0} Ruangan`"
                                    ></span>
                                    <p class="mt-2 font-body text-xs text-slate-600 leading-relaxed" x-text="fac.desc"></p>
                                </div>
                            </div>

                            <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                                @if ($canUpdateFacility)
                                    <button
                                        @click="startEdit(fac)"
                                        type="button"
                                        class="flex-1 py-2 px-3 rounded-full border border-slate-200 hover:bg-[#F4F6EE] hover:border-[#1B3800]/40 active:bg-[#D7F59E] active:border-[#1B3800] active:scale-95 font-sans text-xs font-bold text-[#1B3800] cursor-pointer transition-all duration-150"
                                    >
                                        Edit
                                    </button>
                                @endif
                                @if ($canDeleteFacility)
                                    <button
                                        @click="deleteItem = fac"
                                        type="button"
                                        class="px-4 py-2 rounded-full border border-red-200 hover:bg-red-50 hover:border-red-300 active:bg-red-100 active:border-red-400 active:scale-95 font-sans text-xs font-bold text-red-600 cursor-pointer transition-all duration-150"
                                    >
                                        Hapus
                                    </button>
                                @endif
                                @if (! $canUpdateFacility && ! $canDeleteFacility)
                                    <span class="text-[11px] text-slate-400">Hanya Lihat</span>
                                @endif
                            </div>
                        </article>
                    </template>
                    <div x-cloak x-show="filtered.length === 0" class="sm:col-span-2 rounded-2xl border border-dashed border-slate-200 bg-white p-8 text-center font-body text-xs text-slate-500">
                        <span x-text="facilities.length === 0 ? 'Belum ada data fasilitas di database.' : 'Tidak ada fasilitas yang cocok dengan pencarian.'"></span>
                    </div>
                </div>
            </div>

            {{-- Kolom Kanan (4/12): Panel Form Tambah / Edit Langsung --}}
            @if ($canCreateFacility || $canUpdateFacility)
            <div x-show="{{ $canCreateFacility ? 'true' : 'Boolean(editingId)' }}" class="lg:col-span-4 lg:sticky lg:top-20">
                <div class="rounded-2xl border border-slate-200 bg-white p-5 space-y-4 shadow-xs">
                    <div class="pb-3 border-b border-slate-200/80 flex items-center justify-between gap-2">
                        <div>
                            <h2
                                class="font-sans text-base font-extrabold text-[#1B3800]"
                                x-text="editingId ? 'Edit Fasilitas' : 'Tambah Fasilitas'"
                            ></h2>
                            <p
                                class="mt-0.5 font-body text-[11px] text-slate-500"
                                x-text="editingId ? 'Perbarui detail fasilitas yang dipilih.' : 'Tambahkan fasilitas baru ke daftar ruangan.'"
                            ></p>
                        </div>
                        <span
                            x-cloak
                            x-show="editingId"
                            class="px-2.5 py-0.5 rounded-full bg-[#D7F59E] text-[#1B3800] font-sans text-[10px] font-bold shrink-0"
                        >
                            Mode Edit
                        </span>
                    </div>

                    <form
                        action="{{ route('admin.facilities.store') }}"
                        :action="editingId && form.updateUrl ? form.updateUrl : storeUrl"
                        method="POST"
                        enctype="multipart/form-data"
                        class="space-y-4"
                    >
                        @csrf
                        <template x-if="editingId">
                            <input type="hidden" name="_method" value="PUT">
                        </template>
                        <input type="hidden" name="logo" :value="form.logoValue">

                        {{-- Pilih Logo / Ikon --}}
                        <div class="space-y-2.5">
                            <span class="block font-sans text-xs font-bold text-[#1B3800]">Logo Fasilitas</span>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach ($iconChoices as $ic)
                                    <button
                                        type="button"
                                        @click="selectIcon(@js($ic))"
                                        :class="!form.logoPreview && form.icon === @js($ic)
                                            ? 'bg-[#1B3800] text-[#94DD22] border-[#1B3800]'
                                            : 'bg-[#F4F6EE] text-[#1B3800] border-slate-200 hover:border-[#94DD22]'"
                                        class="w-9 h-9 rounded-xl border inline-flex items-center justify-center cursor-pointer transition-colors"
                                        title="{{ $ic }}"
                                        x-html="iconSvg(@js($ic))"
                                    ></button>
                                @endforeach
                            </div>

                            <div class="pt-1 space-y-2">
                                <label for="inline_logo_file" class="block font-body text-[11px] font-semibold text-slate-600">
                                    Atau upload gambar logo <span class="font-normal text-slate-400">(JPG/PNG/WEBP/SVG, maks 2 MB)</span>
                                </label>
                                <div class="flex items-center gap-2.5">
                                    <div x-show="form.logoPreview" class="w-10 h-10 rounded-xl border border-[#C3E69A] bg-[#F4F6EE] overflow-hidden shrink-0">
                                        <img :src="form.logoPreview" alt="Preview logo" class="w-full h-full object-cover">
                                    </div>
                                    <input
                                        id="inline_logo_file"
                                        x-ref="logoFileInput"
                                        name="logo_file"
                                        type="file"
                                        accept=".jpg,.jpeg,.png,.webp,.svg,image/*"
                                        @change="onLogoFileChange($event)"
                                        class="block w-full text-[11px] text-slate-600 file:mr-2.5 file:py-1.5 file:px-3 file:rounded-full file:border-0 file:text-[11px] file:font-bold file:bg-[#F4F6EE] file:text-[#1B3800] hover:file:bg-[#D7F59E] cursor-pointer"
                                    >
                                </div>
                            </div>
                        </div>

                        {{-- Nama Fasilitas --}}
                        <div>
                            <label for="inline_nama_fasilitas" class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">Nama Fasilitas</label>
                            <input
                                id="inline_nama_fasilitas"
                                name="nama_fasilitas"
                                x-model="form.name"
                                type="text"
                                required
                                maxlength="100"
                                placeholder="Contoh: Proyektor Full HD"
                                class="w-full px-4 py-2.5 rounded-full border border-slate-300 text-xs text-[#1B3800] focus:outline-none focus:border-[#94DD22]"
                            >
                        </div>

                        {{-- Deskripsi Fasilitas --}}
                        <div>
                            <label for="inline_deskripsi" class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">
                                Deskripsi Fasilitas <span class="font-normal text-slate-400">(opsional)</span>
                            </label>
                            <textarea
                                id="inline_deskripsi"
                                name="deskripsi"
                                x-model="form.desc"
                                rows="3"
                                maxlength="1000"
                                placeholder="Masukkan deskripsi singkat fasilitas..."
                                class="w-full px-4 py-2.5 rounded-2xl border border-slate-300 text-xs text-[#1B3800] focus:outline-none focus:border-[#94DD22] resize-none"
                            ></textarea>
                        </div>

                        {{-- Notifikasi Sukses --}}
                        <div
                            x-cloak
                            x-show="savedMsg"
                            x-transition
                            class="p-3 rounded-xl bg-lime-50 border border-[#C3E69A] text-xs font-semibold text-[#1B3800] flex items-center gap-2"
                        >
                            <iconify-icon icon="lucide:check-circle-2" width="15" height="15" class="text-[#1B3800] shrink-0 block"></iconify-icon>
                            <span x-text="savedMsg"></span>
                        </div>

                        {{-- Tombol Simpan & Batal --}}
                        <div class="flex items-center gap-2 pt-1">
                            <button
                                x-cloak
                                x-show="editingId"
                                @click="resetForm()"
                                type="button"
                                class="flex-1 py-2.5 rounded-full border border-slate-300 hover:bg-slate-50 font-sans text-xs font-bold text-[#1B3800] cursor-pointer transition-colors"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                class="flex-1 py-2.5 rounded-full bg-[#1B3800] hover:bg-[#274f02] text-white font-sans text-xs font-bold cursor-pointer transition-colors"
                                x-text="editingId ? 'Simpan Perubahan' : '+ Simpan Fasilitas'"
                            ></button>
                        </div>
                    </form>
                </div>
            </div>
            @endif
        </div>

        {{-- Modal Konfirmasi Hapus --}}
        <template x-teleport="body">
            <div x-cloak x-show="deleteItem" x-transition.opacity @click.self="deleteItem = null" class="fixed inset-0 z-50 flex items-center justify-center bg-black/55 backdrop-blur-xs p-4">
                <div x-show="deleteItem" x-transition class="w-full max-w-sm rounded-3xl bg-white p-6 text-center shadow-2xl space-y-4">
                    <h3 class="font-sans text-lg font-extrabold text-[#1B3800]">Hapus Fasilitas?</h3>
                    <p class="font-body text-xs text-slate-600">Yakin ingin menghapus fasilitas <strong x-text="deleteItem?.name"></strong>?</p>
                    <p x-show="deleteItem && deleteItem.rooms_count > 0" class="rounded-xl bg-amber-50 border border-amber-200 px-3 py-2 font-body text-[11px] text-amber-800">
                        Fasilitas ini masih dipakai di <strong x-text="deleteItem?.rooms_count"></strong> ruangan aktif. Lepas dari ruangan terkait terlebih dahulu agar bisa dihapus.
                    </p>
                    <div class="grid grid-cols-2 gap-2.5">
                        <button @click="deleteItem = null" type="button" class="py-2.5 rounded-full border border-slate-300 font-sans text-xs font-bold text-[#1B3800] cursor-pointer">Batal</button>
                        <form :action="deleteItem?.delete_url" method="POST" class="w-full">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="w-full py-2.5 rounded-full bg-red-600 hover:bg-red-700 font-sans text-xs font-bold text-white cursor-pointer">Ya, Hapus</button>
                        </form>
                    </div>
                </div>
            </div>
        </template>
    </div>

    <script>
        function adminFacilities() {
            return {
                search: '',
                viewMode: 'table',
                storeUrl: '',
                facilities: [],
                editingId: null,
                deleteItem: null,
                savedMsg: '',
                form: {
                    icon: 'lucide:sparkles',
                    logoValue: 'lucide:sparkles',
                    logoPreview: '',
                    name: @js(old('nama_fasilitas', '')),
                    desc: @js(old('deskripsi', '')),
                    updateUrl: '',
                },
                init() {
                    const el = document.getElementById('admin-facilities-config');
                    if (el) {
                        const cfg = JSON.parse(el.textContent || '{}');
                        this.facilities = Array.isArray(cfg.facilities) ? cfg.facilities : [];
                        this.storeUrl = cfg.storeUrl || '';
                    }
                },
                get filtered() {
                    const q = this.search.trim().toLowerCase();
                    if (!q) return this.facilities;
                    return this.facilities.filter((f) =>
                        `${f.name} ${f.desc}`.toLowerCase().includes(q)
                    );
                },
                selectIcon(ic) {
                    this.form.icon = ic;
                    this.form.logoValue = ic;
                    this.form.logoPreview = '';
                    if (this.$refs.logoFileInput) this.$refs.logoFileInput.value = '';
                },
                onLogoFileChange(event) {
                    const file = event.target?.files?.[0];
                    if (!file) return;
                    this.form.logoPreview = URL.createObjectURL(file);
                },
                startEdit(fac) {
                    this.editingId = fac.id;
                    this.form = {
                        icon: fac.icon || 'lucide:sparkles',
                        logoValue: fac.logo || fac.icon || 'lucide:sparkles',
                        logoPreview: fac.is_image_logo && fac.logo_url ? fac.logo_url : '',
                        name: fac.name,
                        desc: fac.raw_desc || '',
                        updateUrl: fac.update_url || '',
                    };
                    if (this.$refs.logoFileInput) this.$refs.logoFileInput.value = '';
                    this.savedMsg = '';
                },
                resetForm() {
                    this.editingId = null;
                    this.form = { icon: 'lucide:sparkles', logoValue: 'lucide:sparkles', logoPreview: '', name: '', desc: '', updateUrl: '' };
                    if (this.$refs.logoFileInput) this.$refs.logoFileInput.value = '';
                },
                iconSvg(iconName) {
                    const paths = {
                        'lucide:wifi': '<path d="M12 20h.01"/><path d="M2 8.82a15 15 0 0 1 20 0"/><path d="M5 12.859a10 10 0 0 1 14 0"/><path d="M8.5 16.429a5 5 0 0 1 7 0"/>',
                        'lucide:tv': '<rect width="20" height="15" x="2" y="7" rx="2" ry="2"/><polyline points="17 2 12 7 7 2"/>',
                        'lucide:presentation': '<path d="M2 3h20"/><path d="M21 3v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V3"/><path d="m7 21 5-5 5 5"/>',
                        'lucide:wind': '<path d="M12.8 19.6A2 2 0 1 0 14 16H2"/><path d="M17.5 8a2.5 2.5 0 1 1 2 4H2"/><path d="M9.8 4.4A2 2 0 1 1 11 8H2"/>',
                        'lucide:plug-zap': '<path d="M6.3 20.3a2.4 2.4 0 0 0 3.4 0L12 18l-6-6-2.3 2.3a2.4 2.4 0 0 0 0 3.4Z"/><path d="m2 22 3-3"/><path d="M7.5 13.5 10 11"/><path d="M10.5 16.5 13 14"/><path d="m18 3-4 4h6l-4 4"/>',
                        'lucide:coffee': '<path d="M10 2v2"/><path d="M14 2v2"/><path d="M16 8a1 1 0 0 1 1 1v8a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4V9a1 1 0 0 1 1-1h14a4 4 0 1 1 0 8h-1"/><path d="M6 2v2"/>',
                        'lucide:armchair': '<path d="M19 9V6a2 2 0 0 0-2-2H7a2 2 0 0 0-2 2v3"/><path d="M3 16a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-5a2 2 0 0 0-4 0v1.5a.5.5 0 0 1-.5.5h-9a.5.5 0 0 1-.5-.5V11a2 2 0 0 0-4 0z"/><path d="M5 18v2"/><path d="M19 18v2"/>',
                        'lucide:sparkles': '<path d="M9.937 15.5A2 2 0 0 0 8.5 14.063l-6.135-1.582a.5.5 0 0 1 0-.962L8.5 9.936A2 2 0 0 0 9.937 8.5l1.582-6.135a.5.5 0 0 1 .963 0L14.063 8.5A2 2 0 0 0 15.5 9.937l6.135 1.581a.5.5 0 0 1 0 .964L15.5 14.063a2 2 0 0 0-1.437 1.437l-1.582 6.135a.5.5 0 0 1-.963 0z"/><path d="M20 3v4"/><path d="M22 5h-4"/><path d="M4 17v2"/><path d="M5 18H3"/>',
                    };
                    const body = paths[iconName] || paths['lucide:sparkles'];
                    return `<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="block" aria-hidden="true">${body}</svg>`;
                },
            };
        }
    </script>
@endsection
