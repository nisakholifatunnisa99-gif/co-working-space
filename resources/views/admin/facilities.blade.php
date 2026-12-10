@extends('layouts.admin')

@php
    $facilities = $facilities ?? [];
@endphp

@section('title', 'Manajemen Fasilitas — Admin Pangrango Space')

@section('content')
    <div
        x-data="{
            search: '',
            deleteItem: null,
            facilities: @js($facilities),
            get filtered() {
                const q = this.search.trim().toLowerCase();
                return this.facilities.filter((f) =>
                    !q || f.name.toLowerCase().includes(q) || (f.desc || '').toLowerCase().includes(q)
                );
            }
        }"
        @keydown.escape.window="deleteItem = null"
        class="space-y-6"
    >
        {{-- Flash Messages --}}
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

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200">
            <div>
                <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">Manajemen Fasilitas</h1>
                <p class="mt-0.5 font-body text-xs sm:text-sm text-slate-600">Kelola daftar fasilitas ruangan coworking yang dapat dipilih saat menambah ruangan baru</p>
            </div>
            <a href="{{ route('admin.facilities.create') }}" class="self-start sm:self-auto px-5 py-2.5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans text-xs font-extrabold shrink-0">
                + Tambah Fasilitas
            </a>
        </div>

        {{-- Pencarian --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-3 flex items-center gap-3">
            <div class="relative flex-1">
                <span class="absolute inset-y-0 left-3.5 flex items-center text-slate-400 pointer-events-none">
                    <iconify-icon icon="lucide:search" width="16" height="16" class="block"></iconify-icon>
                </span>
                <input x-model="search" type="search" placeholder="Cari nama atau deskripsi fasilitas..." class="w-full pl-9 pr-4 py-2 rounded-full bg-[#F8FAF4] border border-slate-200 text-xs focus:outline-none focus:border-[#94DD22]">
            </div>
            <span class="hidden sm:inline font-body text-xs text-slate-500 pr-2" x-text="`${filtered.length} fasilitas`"></span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            <template x-for="fac in filtered" :key="fac.id">
                <div class="rounded-3xl border border-slate-200 bg-white p-5 flex flex-col justify-between gap-4 min-h-[180px] hover:border-[#94DD22] transition-colors">
                    <div>
                        <div class="flex items-start justify-between gap-2">
                            <h2 x-text="fac.name" class="font-sans text-sm sm:text-base font-extrabold text-[#1B3800]"></h2>
                            <span
                                :class="fac.rooms_count > 0 ? 'bg-[#D7F59E] text-[#1B3800]' : 'bg-slate-100 text-slate-500'"
                                class="px-2.5 py-0.5 rounded-full text-[10px] font-bold shrink-0"
                                x-text="fac.rooms_label"
                            ></span>
                        </div>
                        <p x-text="fac.desc" class="mt-2 font-body text-xs text-slate-500 leading-relaxed"></p>
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                        <a :href="fac.edit_url" class="px-3.5 py-1.5 rounded-full bg-[#F4F6EE] hover:bg-[#94DD22]/30 text-[#1B3800] font-sans text-[11px] font-bold">
                            Edit
                        </a>
                        <button @click="deleteItem = fac" type="button" class="px-3.5 py-1.5 rounded-full border border-red-200 hover:bg-red-50 text-red-600 font-sans text-[11px] font-bold cursor-pointer">
                            Hapus
                        </button>
                    </div>
                </div>
            </template>
        </div>

        <div x-cloak x-show="filtered.length === 0" class="rounded-2xl border border-slate-200 bg-[#F4F6EE] p-8 text-center font-body text-xs text-slate-600">
            Belum ada fasilitas yang cocok dengan pencarian Anda.
        </div>

        {{-- Modal Konfirmasi Hapus --}}
        <template x-teleport="body">
            <div x-cloak x-show="deleteItem" x-transition.opacity @click.self="deleteItem = null" class="fixed inset-0 z-50 flex items-center justify-center bg-black/55 backdrop-blur-xs p-4">
                <div x-show="deleteItem" x-transition class="w-full max-w-sm rounded-3xl bg-white p-6 text-center shadow-2xl space-y-4">
                    <h3 class="font-sans text-lg font-extrabold text-[#1B3800]">Hapus Fasilitas?</h3>
                    <p class="font-body text-xs text-slate-600">
                        Yakin ingin menghapus fasilitas <strong x-text="deleteItem?.name"></strong>?
                    </p>
                    <p x-show="deleteItem && deleteItem.rooms_count > 0" class="rounded-xl bg-amber-50 border border-amber-200 px-3 py-2 font-body text-[11px] text-amber-800">
                        Fasilitas ini masih dipakai di <strong x-text="deleteItem?.rooms_count"></strong> ruangan aktif. Lepas dari ruangan terlebih dahulu agar bisa dihapus.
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
@endsection
