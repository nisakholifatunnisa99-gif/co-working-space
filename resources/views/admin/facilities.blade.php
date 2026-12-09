@extends('layouts.admin')

@php
    $facilities = $facilities ?? [];
    $facilitiesConfig = [
        'facilities' => $facilities,
    ];
@endphp

@section('title', 'Manajemen Fasilitas — Admin Pangrango Space')

@section('content')
    <script type="application/json" id="admin-facilities-config">@json($facilitiesConfig)</script>

    <div
        x-data="{
            facilities: [],
            init() {
                const el = document.getElementById('admin-facilities-config');
                if (el) {
                    const cfg = JSON.parse(el.textContent || '{}');
                    this.facilities = Array.isArray(cfg.facilities) ? cfg.facilities : [];
                }
            }
        }"
        class="space-y-6"
    >
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200">
            <div>
                <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">Manajemen Fasilitas</h1>
                <p class="mt-0.5 font-body text-xs sm:text-sm text-slate-600">Kelola daftar fasilitas ruangan coworking yang dapat dipilih saat menambah ruangan baru</p>
            </div>
            <a href="{{ route('admin.facilities.create') }}" class="self-start sm:self-auto px-5 py-2.5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans text-xs font-extrabold shrink-0">
                + Tambah Fasilitas
            </a>
        </div>

        <div x-show="facilities.length > 0" class="grid grid-cols-1 md:grid-cols-3 gap-5">
            <template x-for="fac in facilities" :key="fac.id">
                <article class="rounded-3xl border border-slate-200 bg-white p-5 flex flex-col justify-between gap-4 min-h-[180px]">
                    <div>
                        <div class="flex items-start justify-between gap-2">
                            <h2 x-text="fac.name" class="font-sans text-sm sm:text-base font-extrabold text-[#1B3800]"></h2>
                            <span
                                class="px-2.5 py-0.5 rounded-full bg-[#F4F6EE] text-[#1B3800] font-sans text-[10px] font-bold shrink-0"
                                x-text="`${fac.rooms_count || 0} Ruangan`"
                            ></span>
                        </div>
                        <p x-text="fac.desc" class="mt-1.5 font-body text-xs text-slate-500 leading-relaxed"></p>
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                        <a href="{{ route('admin.facilities.create') }}" class="px-3.5 py-1.5 rounded-full bg-[#F4F6EE] hover:bg-[#94DD22]/30 text-[#1B3800] font-sans text-[11px] font-bold">
                            Edit
                        </a>
                        <button @click="facilities = facilities.filter((x) => x.id !== fac.id)" type="button" class="px-3.5 py-1.5 rounded-full border border-red-200 hover:bg-red-50 text-red-600 font-sans text-[11px] font-bold cursor-pointer">
                            Hapus
                        </button>
                    </div>
                </article>
            </template>
        </div>

        <div x-cloak x-show="facilities.length === 0" class="rounded-2xl border border-dashed border-slate-300 bg-[#F8FAF4] p-8 text-center font-body text-xs text-slate-500">
            Belum ada data fasilitas di database.
        </div>
    </div>
@endsection
