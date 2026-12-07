@extends('layouts.app')

@section('title', 'Tentang Kami — Pangrango Space')

@php
    // Data 4 kartu nilai utama (mudah diubah atau dikirim dari Controller nanti)
    $values = $values ?? [
        [
            'icon' => 'lucide:message-circle-heart',
            'title' => 'Pelayanan Tulus',
            'desc' => 'Menghadirkan keramahan dan kenyamanan dalam setiap kunjungan.',
        ],
        [
            'icon' => 'lucide:leaf',
            'title' => 'Selaras dengan Alam',
            'desc' => 'Suasana alami yang memberikan ketenangan dan kesegaran.',
        ],
        [
            'icon' => 'lucide:cup-soda',
            'title' => 'Kopi penuh Cinta',
            'desc' => 'Sajian pilihan untuk menemani setiap obrolan dan inspirasi.',
        ],
        [
            'icon' => 'lucide:users',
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
                    <iconify-icon icon="lucide:info" width="20" height="20" class="text-[#1B3800]"></iconify-icon>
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
                    <iconify-icon icon="lucide:sparkles" width="16" height="16" class="text-[#1B3800]"></iconify-icon>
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
                                <iconify-icon icon="{{ $val['icon'] }}" width="20" height="20"></iconify-icon>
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
                    &ldquo;Kami lebih dari menyediakan ruang. Kami menciptakan tempat di mana ide tumbuh, koneksi terjalin, dan setiap momen memiliki arti.&rdquo;
                </blockquote>
            </div>

        </div>
    </section>
@endsection