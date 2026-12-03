@extends('layouts.app')

@section('title', 'Tentang Kami — Pangrango Space')

@php
    // Data 4 kartu nilai utama (mudah diubah atau dikirim dari Controller nanti)
    $values = $values ?? [
        [
            'icon' => 'heart',
            'title' => 'Pelayanan Tulus',
            'desc' => 'Menghadirkan keramahan dan kenyamanan dalam setiap kunjungan.',
        ],
        [
            'icon' => 'nature',
            'title' => 'Selaras dengan Alam',
            'desc' => 'Suasana alami yang memberikan ketenangan dan kesegaran.',
        ],
        [
            'icon' => 'coffee',
            'title' => 'Kopi penuh Cinta',
            'desc' => 'Sajian pilihan untuk menemani setiap obrolan dan inspirasi.',
        ],
        [
            'icon' => 'community',
            'title' => 'Ruang Komunitas',
            'desc' => 'Tempat bertemu, berbagi ide, dan membangun hubungan.',
        ],
    ];
@endphp

@push('styles')
<style>
    .font-body {
        font-family: "Inter", ui-sans-serif, system-ui, sans-serif;
    }
</style>
@endpush

@section('content')
    <section class="bg-white pt-10 pb-20 sm:pt-12 sm:pb-24">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            {{-- ================= SECTION 1: TENTANG KAMI ================= --}}
            <div class="animate-fade-up">
                <div class="inline-flex items-center gap-2 text-xs sm:text-sm font-bold tracking-wider uppercase text-[#1B3800]">
                    <svg class="w-5 h-5 text-[#1B3800]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 2 4 6.5v11L12 22l8-4.5v-11L12 2Z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 16v-4m0-4h.01"/>
                    </svg>
                    <span>TENTANG KAMI</span>
                </div>

                <h1 class="mt-3 font-sans text-3xl sm:text-4xl lg:text-[42px] font-extrabold text-[#1B3800] leading-[1.15] tracking-tight">
                    Tempat lahir dari ide, kopi, dan udara pegunungan
                </h1>

                <p class="mt-3 font-body text-sm sm:text-[15px] text-[#333333] leading-[1.6] max-w-3xl">
                    Pangrango Space lahir dari keyakinan sederhana bahwa tempat kerja yang baik membuat kerja jadi nyaman. Kami menggabungkan kopi spesialti dengan ruang coworking yang dirancang untuk fokus dan kolaborasi di kaki Gunung Pangrango.
                </p>
            </div>

            {{-- ================= SECTION 2: KONSEP (2 KOLOM) ================= --}}
            <div class="mt-10 sm:mt-12 animate-fade-up">
                <div class="inline-flex items-center gap-2 text-xs font-bold tracking-wider uppercase text-[#1B3800]">
                    <svg class="w-4 h-4 text-[#1B3800]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.5 14.5 3 21m11.5-11.5a4.5 4.5 0 1 1 6.36 6.36L14.5 22l-3-3 1.5-1.5-2-2 1.5-1.5-2-2 4-4.5Z"/>
                    </svg>
                    <span>KONSEP</span>
                </div>

                <div class="mt-4 grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-center">
                    {{-- Kiri: Deskripsi & CTA --}}
                    <div class="lg:col-span-6">
                        <h2 class="font-sans text-2xl sm:text-3xl lg:text-[34px] font-extrabold text-[#1B3800] leading-[1.2] tracking-tight">
                            Bukan sekedar coworking<br>
                            bukan sekedar cafe
                        </h2>

                        <p class="mt-4 font-body text-sm sm:text-[15px] text-[#333333] leading-[1.6]">
                            Kami percaya orang bekerja paling baik ketika merasa nyaman, terhubung, dan dihormati. Itulah mengapa setiap detail—dari suhu AC hingga musik, dari asal biji kopi hingga tinggi meja—dipilih dengan cermat. Tim kecil dapat menyewa ruang rapat, pekerja lepas dapat memilih meja dekat jendela, dan komunitas dapat mengadakan workshop di event space kami. Semua di satu atap, dengan secangkir kopi yang disediakan dengan baik dan benar.
                        </p>

                        <a
                            href="{{ Route::has('coworking') ? route('coworking') : url('/coworking') }}"
                            class="mt-6 inline-flex items-center gap-2 px-7 py-2.5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans font-bold text-xs sm:text-sm shadow-sm transition-all duration-200 hover:scale-105 active:scale-95"
                        >
                            Lihat Ruang Kami
                        </a>
                    </div>

                    {{-- Kanan: Foto Ruang Kolaborasi --}}
                    <div class="lg:col-span-6">
                        <div class="rounded-2xl overflow-hidden shadow-md border border-slate-200 bg-slate-100 aspect-[16/10] group">
                            <img
                                src="{{ asset('images/share.jpg') }}"
                                alt="Suasana Coworking Pangrango Space"
                                class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700"
                            >
                        </div>
                    </div>
                </div>
            </div>

            {{-- ================= SECTION 3: 4 KARTU NILAI KAMI ================= --}}
            <div class="mt-14 grid grid-cols-1 md:grid-cols-2 gap-5">
                @foreach ($values as $idx => $val)
                    <div
                        class="reveal rounded-2xl border border-[#C3E69A] bg-white p-6 hover:border-[#94DD22] hover:shadow-md hover:-translate-y-1 transition-all duration-300 group"
                        data-delay="{{ $idx * 90 }}"
                    >
                        <div class="flex items-center gap-3">
                            <span class="w-9 h-9 rounded-xl bg-[#94DD22]/15 text-[#1B3800] group-hover:bg-[#94DD22]/30 flex items-center justify-center shrink-0 transition-colors">
                                @switch($val['icon'])
                                    @case('heart')
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5Z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 14.5s-2.5-1.6-2.5-3.3a1.4 1.4 0 0 1 2.5-.9 1.4 1.4 0 0 1 2.5.9c0 1.7-2.5 3.3-2.5 3.3Z"/>
                                        </svg>
                                        @break
                                    @case('nature')
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/>
                                        </svg>
                                        @break
                                    @case('coffee')
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 7h14l-1.5 13h-11L5 7Z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 7h18M8 3h8"/>
                                        </svg>
                                        @break
                                    @default
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                                            <circle cx="9" cy="7" r="4"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>
                                        </svg>
                                @endswitch
                            </span>

                            <h3 class="font-sans text-lg font-extrabold text-[#1B3800]">
                                {{ $val['title'] }}
                            </h3>
                        </div>

                        <p class="mt-2.5 font-body text-xs sm:text-sm text-[#333333] leading-[1.5]">
                            {{ $val['desc'] }}
                        </p>
                    </div>
                @endforeach
            </div>

            {{-- ================= SECTION 4: QUOTE BANNER ================= --}}
            <div class="reveal mt-10 rounded-3xl bg-[#1B3800] px-7 py-10 sm:px-12 sm:py-12 shadow-xl">
                <blockquote class="font-sans text-xl sm:text-2xl lg:text-[28px] font-bold text-white leading-[1.35] max-w-4xl">
                    &ldquo;Kami menghadirkan lebih dari sekadar ruang. Kami menciptakan tempat di mana ide tumbuh, koneksi terjalin, dan setiap momen memiliki arti.&rdquo;
                </blockquote>
            </div>

        </div>
    </section>
@endsection