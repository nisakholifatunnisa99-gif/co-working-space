@extends('layouts.app')

@section('title', 'Coworking Space — Pangrango Space')

@php
    // =========================================================================
    // DATA FALLBACK DUMMY (Nantinya otomatis tertimpa oleh Controller Backend)
    // Controller cukup mengirim $spaces (Collection/Array object ruangan)
    // =========================================================================
    $spaces = $spaces ?? [
        (object) [
            'id' => 1,
            'name' => 'Chill Corner',
            'description' => 'Area duduk santai (sofa atau bean bag) untuk kerja ringan, membaca, atau mengobrol santai sambil ngopi.',
            'price' => 40000,
            'unit' => 'jam',
            'capacity' => '1–4 Orang',
            'image' => asset('images/chill.jpg'),
        ],
        (object) [
            'id' => 2,
            'name' => 'Shared Spot',
            'description' => 'Meja individu di ruang terbuka (hot desking) untuk pengunjung yang bekerja sendiri dengan sistem sewa per kursi.',
            'price' => 50000,
            'unit' => 'jam',
            'capacity' => '1 Kursi (Hot Desk)',
            'image' => asset('images/share.jpg'),
        ],
        (object) [
            'id' => 3,
            'name' => 'Private Space',
            'description' => 'Ruangan tertutup dan kedap suara untuk rapat tim, kelas kecil, atau acara privat tanpa terganggu suasana kafe.',
            'price' => 200000,
            'unit' => 'jam',
            'capacity' => '6–10 Orang',
            'image' => asset('images/private.jpg'),
        ],
    ];
@endphp

@push('styles')
<style>
    .font-body {
        font-family: "Inter", ui-sans-serif, system-ui, sans-serif;
    }

    @keyframes spaceCardIn {
        from {
            opacity: 0;
            transform: translateY(22px) scale(0.98);
        }
        to {
            opacity: 1;
            transform: translateY(0) scale(1);
        }
    }

    .space-card-animate {
        animation: spaceCardIn 0.55s cubic-bezier(0.22, 1, 0.36, 1) both;
    }
</style>
@endpush

@section('content')
    <section class="bg-white pt-10 pb-20 sm:pt-12 sm:pb-24">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            {{-- ================= HEADER SECTION ================= --}}
            <div class="animate-fade-up">
                <div class="inline-flex items-center gap-2 text-xs sm:text-sm font-bold tracking-wider uppercase text-[#1B3800]">
                    <svg class="w-5 h-5 text-[#1B3800]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <rect width="7" height="7" x="3" y="3" rx="1"/>
                        <rect width="7" height="7" x="14" y="3" rx="1"/>
                        <rect width="7" height="7" x="14" y="14" rx="1"/>
                        <rect width="7" height="7" x="3" y="14" rx="1"/>
                    </svg>
                    <span>COWORKING SPACE</span>
                </div>

                <h1 class="mt-3 font-sans text-3xl sm:text-4xl lg:text-[42px] font-extrabold text-[#1B3800] leading-[1.15] tracking-tight max-w-3xl">
                    Satu Tempat untuk Bekerja, Berkarya, dan Berkolaborasi.
                </h1>

                <p class="mt-3 font-body text-sm sm:text-[15px] text-[#333333] leading-[1.5] max-w-3xl">
                    Temukan ruang yang sesuai dengan kebutuhanmu, mulai dari menyelesaikan pekerjaan secara mandiri hingga bertukar ide bersama tim. Nikmati suasana nyaman dan fasilitas yang mendukung setiap aktivitas produktifmu.
                </p>
            </div>

            {{-- ================= GRID 3 KARTU RUANG COWORKING ================= --}}
            <div class="mt-10 grid grid-cols-1 md:grid-cols-3 gap-7">
                @foreach ($spaces as $idx => $space)
                    <a
                        href="{{ route('coworking.show', $space->id) }}"
                        class="space-card-animate bg-white rounded-3xl border border-slate-300 hover:border-[#94DD22] overflow-hidden shadow-xs hover:shadow-xl hover:-translate-y-1.5 transition-all duration-300 flex flex-col justify-between group"
                        style="animation-delay: {{ $idx * 100 }}ms;"
                    >
                        <div>
                            {{-- Foto Ruangan --}}
                            <div class="relative h-56 overflow-hidden bg-slate-100">
                                <img
                                    src="{{ $space->image }}"
                                    alt="{{ $space->name }}"
                                    loading="lazy"
                                    class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                                >

                                {{-- Kapasitas Ruangan saat Hover --}}
                                @if (!empty($space->capacity))
                                    <span class="absolute top-3 right-3 px-3 py-1 rounded-full bg-[#1B3800]/85 text-[#94DD22] text-[11px] font-semibold backdrop-blur-xs opacity-0 group-hover:opacity-100 translate-y-1 group-hover:translate-y-0 transition-all duration-300">
                                        {{ $space->capacity }}
                                    </span>
                                @endif
                            </div>

                            {{-- Nama & Deskripsi Ruang --}}
                            <div class="p-5 sm:p-6 pb-3">
                                <h2 class="font-sans text-lg sm:text-xl font-bold text-[#1B3800]">
                                    {{ $space->name }}
                                </h2>
                                <p class="mt-2 font-body text-xs sm:text-[13px] text-[#333333] leading-[1.5]">
                                    {{ $space->description }}
                                </p>
                            </div>
                        </div>

                        {{-- Harga per Jam --}}
                        <div class="px-5 sm:px-6 pb-5 sm:pb-6 pt-2 flex items-baseline justify-between gap-2">
                            <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-[#5b8e09] opacity-0 group-hover:opacity-100 -translate-x-1 group-hover:translate-x-0 transition-all duration-200">
                                Lihat detail
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-7-7 7 7-7 7"/>
                                </svg>
                            </span>

                            <p class="ml-auto font-sans text-xl sm:text-2xl font-extrabold text-[#1B3800] tracking-tight">
                                Rp {{ number_format((int) $space->price, 0, ',', '.') }}
                                <span class="font-body text-xs font-medium text-slate-600">
                                    /{{ $space->unit ?? 'jam' }}
                                </span>
                            </p>
                        </div>
                    </a>
                @endforeach
            </div>

            {{-- ================= CTA BANNER ================= --}}
            <div class="reveal mt-12 rounded-3xl bg-[#1B3800] px-7 py-9 sm:px-12 sm:py-11 flex flex-col lg:flex-row lg:items-center justify-between gap-7 shadow-xl">
                <div class="max-w-2xl">
                    <h2 class="font-sans text-2xl sm:text-4xl font-extrabold text-white leading-tight">
                        Temukan Ruang, Ciptakan Banyak Kemungkinan.
                    </h2>
                    <p class="mt-3 font-body text-sm sm:text-base text-slate-200/90 leading-[1.5]">
                        Dari menyelesaikan pekerjaan hingga berbagi ide bersama, hadirkan pengalaman yang lebih nyaman dan menyenangkan di Pangrango Space.
                    </p>
                </div>

                <a
                    href="{{ Route::has('booking') ? route('booking') : url('/booking') }}"
                    class="inline-flex items-center justify-center gap-2 self-start lg:self-end px-8 py-3.5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans font-bold text-sm sm:text-base shadow-lg transition-all duration-200 hover:scale-105 active:scale-95 shrink-0"
                >
                    <span>Booking Sekarang</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-7-7 7 7-7 7"/>
                    </svg>
                </a>
            </div>

        </div>
    </section>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        // Dukungan keyboard (Enter / Spasi) untuk membuka modal detail ruang
        document.querySelectorAll('.btn-lihat-harga[tabindex="0"]').forEach((card) => {
            card.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    card.click();
                }
            });
        });
    });
</script>
@endpush