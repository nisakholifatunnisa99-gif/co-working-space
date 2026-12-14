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

    $conceptTabs = [
        [
            'key'     => 'ruang',
            'label'   => 'Ruang Fokus',
            'icon'    => 'lucide:laptop',
            'image'   => asset('images/share.jpg'),
            'badge'   => 'Shared & Private Space',
            'caption' => 'Meja ergonomis, stopkontak di setiap kursi, dan Wi-Fi 600 Mbps.',
        ],
        [
            'key'     => 'kopi',
            'label'   => 'Kopi Spesialti',
            'icon'    => 'lucide:coffee',
            'image'   => asset('images/latte.jpg'),
            'badge'   => 'Freshly Brewed Daily',
            'caption' => 'Biji kopi pilihan diseduh langsung oleh barista untuk menemani fokusmu.',
        ],
        [
            'key'     => 'komunitas',
            'label'   => 'Kolaborasi & Event',
            'icon'    => 'lucide:users-round',
            'image'   => asset('images/private.jpg'),
            'badge'   => 'Meeting & Workshop',
            'caption' => 'Ruang rapat kedap suara dengan Smart TV 55" untuk diskusi tim & workshop.',
        ],
    ];
@endphp

@push('styles')
<style>
    .font-body {
        font-family: "Inter", ui-sans-serif, system-ui, sans-serif;
    }

    @keyframes aboutBadgeFloat {
        0%, 100% { transform: translate3d(0, 0, 0); }
        50%      { transform: translate3d(0, -5px, 0); }
    }

    .about-float-badge {
        animation: aboutBadgeFloat 4.2s ease-in-out infinite;
    }

    .about-highlight-underline {
        background-image: linear-gradient(120deg, rgba(148, 221, 34, 0.38) 0%, rgba(215, 245, 158, 0.55) 100%);
        background-repeat: no-repeat;
        background-size: 100% 34%;
        background-position: 0 92%;
    }
</style>
@endpush

@section('content')
    <section
        x-data="{
            activeTab: 'ruang',
            tabs: @js($conceptTabs),
            get currentTab() {
                return this.tabs.find((t) => t.key === this.activeTab) || this.tabs[0];
            }
        }"
        class="bg-white pt-10 pb-20 sm:pt-12 sm:pb-24 overflow-x-clip"
    >
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            {{-- ================= SECTION 1: TENTANG KAMI ================= --}}
            <div>
                <div class="pg-hero-item inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-[#F4F6EE] border border-[#C3E69A] text-xs font-bold tracking-wider uppercase text-[#1B3800]" style="animation-delay: 0ms;">
                    <iconify-icon icon="lucide:info" width="16" height="16" class="text-[#1B3800]"></iconify-icon>
                    <span>TENTANG KAMI</span>
                </div>

                <h1 class="pg-hero-item mt-4 font-sans text-3xl sm:text-4xl lg:text-[44px] font-extrabold text-[#1B3800] leading-[1.15] tracking-tight max-w-4xl" style="animation-delay: 80ms;">
                    Tempat lahir dari <span class="about-highlight-underline">ide, kopi, dan udara pegunungan</span>
                </h1>

                <p class="pg-hero-item mt-4 font-body text-sm sm:text-[15px] text-[#333333] leading-[1.7] max-w-3xl" style="animation-delay: 160ms;">
                    Pangrango Space lahir dari keyakinan sederhana bahwa tempat kerja yang baik membuat kerja jadi nyaman. Kami menggabungkan kopi spesialti dengan ruang coworking yang dirancang untuk fokus dan kolaborasi di kaki Gunung Pangrango.
                </p>
            </div>

            {{-- ================= SECTION 2: KONSEP (2 KOLOM INTERAKTIF) ================= --}}
            <div class="mt-14 sm:mt-16 reveal" data-delay="60">
                <div class="inline-flex items-center gap-2 text-xs font-bold tracking-wider uppercase text-[#1B3800]">
                    <iconify-icon icon="lucide:sparkles" width="16" height="16" class="text-[#1B3800]"></iconify-icon>
                    <span>KONSEP</span>
                </div>

                <div class="mt-4 grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-center">
                    {{-- Kiri: Deskripsi, Tab Interaktif & CTA --}}
                    <div class="lg:col-span-6">
                        <h2 class="font-sans text-2xl sm:text-3xl lg:text-[34px] font-extrabold text-[#1B3800] leading-[1.2] tracking-tight">
                            Bukan sekedar coworking<br>
                            bukan sekedar cafe
                        </h2>

                        <p class="mt-4 font-body text-sm sm:text-[15px] text-[#333333] leading-[1.7]">
                            Kami percaya orang bekerja paling baik ketika merasa nyaman, terhubung, dan dihormati. Itulah mengapa setiap detail—dari suhu AC hingga musik, dari asal biji kopi hingga tinggi meja—dipilih dengan cermat. Tim kecil dapat menyewa ruang rapat, pekerja lepas dapat memilih meja dekat jendela, dan komunitas dapat mengadakan workshop di event space kami. Semua di satu atap, dengan secangkir kopi yang disediakan dengan baik dan benar.
                        </p>

                        {{-- Switcher Pilar Konsep (Interaktif Mengubah Preview Foto) --}}
                        <div class="mt-6 flex flex-wrap items-center gap-2" role="tablist" aria-label="Pilar Konsep Pangrango Space">
                            <template x-for="tab in tabs" :key="tab.key">
                                <button
                                    type="button"
                                    role="tab"
                                    @click="activeTab = tab.key"
                                    :aria-selected="activeTab === tab.key"
                                    :class="activeTab === tab.key
                                        ? 'bg-[#1B3800] text-white border-[#1B3800] shadow-sm'
                                        : 'bg-[#F4F6EE] text-[#1B3800] border-[#C3E69A]/70 hover:bg-[#D7F59E]/60'"
                                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full border font-sans text-xs font-bold transition-all duration-200 cursor-pointer"
                                >
                                    <iconify-icon :icon="tab.icon" width="14" height="14" :class="activeTab === tab.key ? 'text-[#94DD22]' : 'text-[#1B3800]'"></iconify-icon>
                                    <span x-text="tab.label"></span>
                                </button>
                            </template>
                        </div>
                    </div>

                    {{-- Kanan: Foto Ruang Kolaborasi Interaktif --}}
                    <div class="lg:col-span-6">
                        <div class="relative rounded-3xl overflow-hidden shadow-lg border border-[#C3E69A]/80 bg-[#1B3800] aspect-[16/10] group">
                            <template x-for="tab in tabs" :key="tab.key">
                                <img
                                    x-show="activeTab === tab.key"
                                    x-transition:enter="transition ease-out duration-500"
                                    x-transition:enter-start="opacity-0 scale-105"
                                    x-transition:enter-end="opacity-100 scale-100"
                                    x-transition:leave="transition ease-in duration-300"
                                    x-transition:leave-start="opacity-100 scale-100"
                                    x-transition:leave-end="opacity-0 scale-100"
                                    :src="tab.image"
                                    :alt="tab.label"
                                    class="absolute inset-0 w-full h-full object-cover pg-ken-burns"
                                >
                            </template>

                            {{-- Gradasi bawah agar teks overlay selalu terbaca --}}
                            <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-[#1B3800]/80 via-[#1B3800]/15 to-transparent"></div>

                            {{-- Badge Status Melayang di Kanan Atas --}}
                            <div class="about-float-badge absolute top-4 right-4 z-10 inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white/95 border border-[#C3E69A] shadow-md">
                                <span class="w-2 h-2 rounded-full bg-[#83CA10] pg-status-pulse"></span>
                                <span class="font-sans text-[11px] font-extrabold text-[#1B3800]" x-text="currentTab.badge"></span>
                            </div>

                            {{-- Keterangan Dinamis di Kiri Bawah --}}
                            <div class="absolute bottom-4 left-4 right-4 z-10">
                                <p class="font-sans text-sm sm:text-base font-extrabold text-white" x-text="currentTab.label"></p>
                                <p class="mt-0.5 font-body text-xs text-white/90 leading-relaxed" x-text="currentTab.caption"></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ================= SECTION 3: 4 KARTU NILAI KAMI ================= --}}
            <div class="mt-16">
                <div class="reveal flex flex-col sm:flex-row sm:items-end justify-between gap-2 mb-6">
                    <div>
                        <div class="inline-flex items-center gap-2 text-xs font-bold tracking-wider uppercase text-[#1B3800]">
                            <iconify-icon icon="lucide:heart-handshake" width="16" height="16"></iconify-icon>
                            <span>NILAI KAMI</span>
                        </div>
                        <h2 class="mt-1.5 font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">
                            Prinsip di Balik Setiap Sudut Ruangan
                        </h2>
                    </div>
                    
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    @foreach ($values as $idx => $val)
                        <article
                            class="reveal pg-spotlight pg-tilt relative rounded-2xl border border-[#C3E69A] bg-white p-6 overflow-hidden group transition-all duration-300"
                            data-delay="{{ $idx * 100 }}"
                        >
                            {{-- Garis aksen atas yang meluncur saat hover --}}
                            <span class="pointer-events-none absolute top-0 left-0 h-1 w-full bg-gradient-to-r from-[#94DD22] via-[#83CA10] to-[#1B3800] origin-left scale-x-0 group-hover:scale-x-100 transition-transform duration-500"></span>

                            <div class="flex items-start justify-between gap-3">
                                <div class="flex items-center gap-3.5">
                                    <span class="pg-icon-pop w-11 h-11 rounded-2xl bg-[#94DD22]/20 text-[#1B3800] group-hover:bg-[#1B3800] group-hover:text-[#94DD22] flex items-center justify-center shrink-0 transition-colors">
                                        <iconify-icon icon="{{ $val['icon'] }}" width="22" height="22" class="block"></iconify-icon>
                                    </span>

                                    <h3 class="font-sans text-lg font-extrabold text-[#1B3800] group-hover:translate-x-1 transition-transform duration-300">
                                        {{ $val['title'] }}
                                    </h3>
                                </div>

                                <span class="font-mono text-xs font-extrabold text-[#1B3800]/25 group-hover:text-[#83CA10] transition-colors">
                                    {{ str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT) }}
                                </span>
                            </div>

                            <p class="mt-3 font-body text-xs sm:text-sm text-[#333333] leading-[1.6]">
                                {{ $val['desc'] }}
                            </p>
                        </article>
                    @endforeach
                </div>
            </div>

            {{-- ================= SECTION 4: QUOTE BANNER ================= --}}
            <div class="reveal mt-12 rounded-3xl bg-[#1B3800] px-7 py-10 sm:px-12 sm:py-12 shadow-xl">
                <div class="max-w-4xl">
                    <span class="inline-flex items-center justify-center w-10 h-10 rounded-2xl bg-[#94DD22]/15 border border-[#94DD22]/30 text-[#94DD22] mb-4">
                        <iconify-icon icon="lucide:quote" width="20" height="20"></iconify-icon>
                    </span>
                    <blockquote class="font-sans text-xl sm:text-2xl lg:text-[28px] font-bold text-white leading-[1.35]">
                        &ldquo;Kami lebih dari menyediakan ruang. Kami menciptakan tempat di mana ide tumbuh, koneksi terjalin, dan setiap momen memiliki arti.&rdquo;
                    </blockquote>
                </div>
            </div>

        </div>
    </section>
@endsection
