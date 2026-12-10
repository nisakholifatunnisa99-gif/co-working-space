@extends('layouts.admin')

@php
    $facilities = $facilities ?? [];
    $facilitiesConfig = [
        'facilities' => $facilities,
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

            {{-- Kolom Kiri (8/12): Search + Tabel Ringkas --}}
            <div class="lg:col-span-8 space-y-3.5">
                <div class="relative">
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

                <div class="rounded-2xl border border-slate-200 bg-white overflow-x-auto">
                    <table x-show="filtered.length > 0" class="w-full text-left border-collapse min-w-[560px]">
                        <thead>
                            <tr class="bg-[#F4F6EE] text-[#1B3800] font-sans text-xs font-bold">
                                <th class="py-3 px-4 w-2/5">Fasilitas</th>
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
                                        <div class="flex items-center gap-3">
                                            <span class="w-8 h-8 rounded-xl bg-[#F4F6EE] border border-[#C3E69A]/70 text-[#1B3800] flex items-center justify-center shrink-0">
                                                <iconify-icon :icon="fac.icon || 'lucide:sparkles'" width="16" height="16" class="block"></iconify-icon>
                                            </span>
                                            <div class="min-w-0">
                                                <p class="font-sans font-bold text-[#1B3800] leading-snug" x-text="fac.name"></p>
                                                <span
                                                    class="inline-block mt-0.5 px-2 py-0.5 rounded-full bg-[#F4F6EE] text-[#1B3800] font-sans text-[10px] font-bold"
                                                    x-text="`${fac.rooms_count || 0} Ruangan`"
                                                ></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-3 px-4 text-slate-600 leading-relaxed" x-text="fac.desc"></td>
                                    <td class="py-3 px-4 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <button
                                                @click="startEdit(fac)"
                                                type="button"
                                                class="px-3 py-1 rounded-full border border-slate-200 hover:bg-[#F4F6EE] font-sans text-[11px] font-bold text-[#1B3800] cursor-pointer transition-colors"
                                            >
                                                Edit
                                            </button>
                                            <button
                                                @click="deleteItem = fac"
                                                type="button"
                                                class="px-3 py-1 rounded-full border border-red-200 hover:bg-red-50 font-sans text-[11px] font-bold text-red-600 cursor-pointer transition-colors"
                                            >
                                                Hapus
                                            </button>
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
            </div>

            {{-- Kolom Kanan (4/12): Panel Form Tambah / Edit Langsung --}}
            <div class="lg:col-span-4 lg:sticky lg:top-20">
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

                    <form @submit.prevent="saveFacility()" class="space-y-4">
                        {{-- Pilih Ikon --}}
                        <div>
                            <span class="block font-sans text-xs font-bold text-[#1B3800] mb-2">Ikon Fasilitas</span>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach ($iconChoices as $ic)
                                    <button
                                        type="button"
                                        @click="form.icon = @js($ic)"
                                        :class="form.icon === @js($ic)
                                            ? 'bg-[#1B3800] text-[#94DD22] border-[#1B3800]'
                                            : 'bg-[#F4F6EE] text-[#1B3800] border-slate-200 hover:border-[#94DD22]'"
                                        class="w-9 h-9 rounded-xl border inline-flex items-center justify-center cursor-pointer transition-colors"
                                        title="{{ $ic }}"
                                    >
                                        <iconify-icon icon="{{ $ic }}" width="16" height="16" class="block"></iconify-icon>
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        {{-- Nama Fasilitas --}}
                        <div>
                            <label class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">Nama Fasilitas</label>
                            <input
                                x-model="form.name"
                                type="text"
                                required
                                placeholder="Contoh: Proyektor Full HD"
                                class="w-full px-4 py-2.5 rounded-full border border-slate-300 text-xs text-[#1B3800] focus:outline-none focus:border-[#94DD22]"
                            >
                        </div>

                        {{-- Deskripsi Fasilitas --}}
                        <div>
                            <label class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">Deskripsi Fasilitas</label>
                            <textarea
                                x-model="form.desc"
                                rows="3"
                                required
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
        </div>

        {{-- Modal Konfirmasi Hapus --}}
        <template x-teleport="body">
            <div x-cloak x-show="deleteItem" x-transition.opacity @click.self="deleteItem = null" class="fixed inset-0 z-50 flex items-center justify-center bg-black/55 backdrop-blur-xs p-4">
                <div x-show="deleteItem" x-transition class="w-full max-w-sm rounded-3xl bg-white p-6 text-center shadow-2xl space-y-4">
                    <h3 class="font-sans text-lg font-extrabold text-[#1B3800]">Hapus Fasilitas?</h3>
                    <p class="font-body text-xs text-slate-600">Yakin ingin menghapus fasilitas <strong x-text="deleteItem?.name"></strong>?</p>
                    <div class="grid grid-cols-2 gap-2.5">
                        <button @click="deleteItem = null" type="button" class="py-2.5 rounded-full border border-slate-300 font-sans text-xs font-bold text-[#1B3800] cursor-pointer">Batal</button>
                        <button @click="confirmDelete()" type="button" class="py-2.5 rounded-full bg-red-600 hover:bg-red-700 font-sans text-xs font-bold text-white cursor-pointer">Ya, Hapus</button>
                    </div>
                </div>
            </div>
        </template>
    </div>

    <script>
        function adminFacilities() {
            return {
                search: '',
                facilities: [],
                editingId: null,
                deleteItem: null,
                savedMsg: '',
                form: {
                    icon: 'lucide:sparkles',
                    name: '',
                    desc: '',
                },
                init() {
                    const el = document.getElementById('admin-facilities-config');
                    if (el) {
                        const cfg = JSON.parse(el.textContent || '{}');
                        this.facilities = Array.isArray(cfg.facilities) ? cfg.facilities : [];
                    }
                },
                get filtered() {
                    const q = this.search.trim().toLowerCase();
                    if (!q) return this.facilities;
                    return this.facilities.filter((f) =>
                        `${f.name} ${f.desc}`.toLowerCase().includes(q)
                    );
                },
                startEdit(fac) {
                    this.editingId = fac.id;
                    this.form = {
                        icon: fac.icon || 'lucide:sparkles',
                        name: fac.name,
                        desc: fac.desc,
                    };
                    this.savedMsg = '';
                },
                resetForm() {
                    this.editingId = null;
                    this.form = { icon: 'lucide:sparkles', name: '', desc: '' };
                },
                saveFacility() {
                    const name = this.form.name.trim();
                    const desc = this.form.desc.trim();
                    if (!name || !desc) return;

                    if (this.editingId) {
                        const target = this.facilities.find((f) => f.id === this.editingId);
                        if (target) {
                            target.icon = this.form.icon;
                            target.name = name;
                            target.desc = desc;
                        }
                        this.savedMsg = 'Perubahan fasilitas berhasil disimpan.';
                    } else {
                        const nextId = this.facilities.reduce((m, f) => Math.max(m, f.id), 0) + 1;
                        this.facilities.unshift({
                            id: nextId,
                            icon: this.form.icon,
                            name,
                            desc,
                            rooms_count: 0,
                        });
                        this.savedMsg = 'Fasilitas baru berhasil ditambahkan.';
                    }

                    this.resetForm();
                    setTimeout(() => { this.savedMsg = ''; }, 3000);
                },
                confirmDelete() {
                    if (!this.deleteItem) return;
                    if (this.editingId === this.deleteItem.id) this.resetForm();
                    this.facilities = this.facilities.filter((f) => f.id !== this.deleteItem.id);
                    this.deleteItem = null;
                },
            };
        }
    </script>
@endsection
