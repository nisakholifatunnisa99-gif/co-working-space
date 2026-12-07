@extends('layouts.customer')

@php
    $spaces = collect($spaces ?? []);

    $counts = [
        'all'     => $spaces->count(),
        'shared'  => $spaces->where('category', 'shared')->count(),
        'private' => $spaces->where('category', 'private')->count(),
    ];
@endphp

@section('title', 'Pesan Ruangan — Pangrango Space')

@section('content')
    <div x-data="{ filter: 'all', counts: @js($counts) }" class="space-y-6 animate-fade-up">

        {{-- ================= HEADER & FILTER KATEGORI ================= --}}
        <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-4">
            <div class="max-w-xl">
                <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">
                    Daftar Ruangan Coworking Space
                </h1>
                <p class="mt-1 font-body text-xs sm:text-sm text-slate-600 leading-relaxed">
                    Pilih salah satu ruangan di bawah ini lalu tekan tombol Pesan untuk membuka form pemesanan khusus ruangan tersebut.
                </p>
            </div>

            {{-- Tab Filter: Semua / Shared / Private --}}
            <div class="flex items-center gap-2 shrink-0">
                @foreach (['all' => 'Semua', 'shared' => 'Shared', 'private' => 'Private'] as $key => $label)
                    <button
                        type="button"
                        @click="filter = @js($key)"
                        :class="filter === @js($key)
                            ? 'bg-[#1B3800] text-white border-[#1B3800]'
                            : 'bg-white text-[#1B3800] border-slate-200 hover:border-[#94DD22]'"
                        class="px-4 py-1.5 rounded-full text-xs font-semibold border transition-all cursor-pointer"
                    >
                        {{ $label }}
                    </button>
                @endforeach
            </div>
        </div>

        {{-- ================= GRID KARTU RUANGAN ================= --}}
        @if ($spaces->isNotEmpty())
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                @foreach ($spaces as $space)
                    <article
                        x-show="filter === 'all' || filter === @js($space->category)"
                        x-transition.opacity.duration.200ms
                        class="rounded-3xl border border-slate-200 bg-white overflow-hidden shadow-xs hover:border-[#94DD22] hover:shadow-md transition-all duration-300 flex flex-col justify-between"
                    >
                        <div>
                            {{-- Gambar Ruangan --}}
                            <div class="aspect-[16/9] bg-slate-100 overflow-hidden">
                                <img
                                    src="{{ $space->image }}"
                                    alt="{{ $space->name }}"
                                    class="w-full h-full object-cover hover:scale-105 transition-transform duration-500"
                                >
                            </div>

                            {{-- Konten Detail Kartu --}}
                            <div class="p-5 sm:p-6">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <p class="font-body text-[11px] font-medium text-slate-500">
                                            {{ $space->type_label }} &middot; {{ $space->capacity_label }}
                                        </p>
                                        <h2 class="mt-0.5 font-sans text-lg sm:text-xl font-extrabold text-[#1B3800]">
                                            {{ $space->name }}
                                        </h2>
                                    </div>

                                    <div class="text-right shrink-0">
                                        <p class="font-sans text-lg sm:text-xl font-extrabold text-[#1B3800]">
                                            Rp{{ number_format((int) $space->price, 0, ',', '.') }}
                                        </p>
                                        <span class="block font-body text-[11px] text-slate-500">
                                            per jam
                                        </span>
                                    </div>
                                </div>

                                <p class="mt-3 font-body text-xs sm:text-[13px] text-slate-600 leading-relaxed">
                                    {{ $space->description }}
                                </p>

                                <div class="mt-3.5 space-y-1.5 font-body text-xs text-slate-700">
                                    <p>
                                        <span class="font-bold text-[#1B3800]">Fasilitas:</span>
                                        @if (!empty($space->facilities))
                                            @foreach ($space->facilities as $facility)
                                                <span @if (!empty($facility->description)) title="{{ $facility->description }}" @endif>{{ $facility->name }}</span>@if (!$loop->last) &middot; @endif
                                            @endforeach
                                        @else
                                            -
                                        @endif
                                    </p>
                                    <p class="leading-relaxed">
                                        <span class="font-bold text-[#1B3800]">Bonus Ruangan (Gratis Rp0):</span>
                                        {{ !empty($space->bonus) ? $space->bonus : '-' }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        {{-- Tombol Pesan ke Detail Ruangan --}}
                        <div class="px-5 sm:px-6 pb-5 sm:pb-6">
                            <a
                                href="{{ route('customer.spaces.detail', $space->id) }}"
                                class="w-full py-2.5 px-5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans font-bold text-xs sm:text-sm inline-flex items-center justify-center gap-2 transition-all active:scale-95"
                            >
                                <span>{{ $space->button_label }}</span>
                                <iconify-icon icon="lucide:arrow-right" width="16" height="16" class="shrink-0"></iconify-icon>
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif

        <div
            x-cloak
            x-show="counts[filter] === 0"
            class="rounded-3xl border border-slate-200 bg-white p-8 text-center font-body text-xs text-slate-500"
        >
            Belum ada ruangan yang tersedia pada kategori ini.
        </div>

    </div>
@endsection
