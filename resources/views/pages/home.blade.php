@extends('layouts.app')

@section('title', 'Pangrango Space — Coffee & Work')

@php
    // =========================================================================
    // DATA FALLBACK DUMMY (Nantinya otomatis tertimpa oleh variabel Controller)
    // =========================================================================
    $stats = $stats ?? [
        'members' => 500,
        'spaces'  => 12,
        'rating'  => 4.9,
    ];

    $menus = $menus ?? [
        (object) [
            'id' => 1,
            'name' => 'Fresh Focus Combo',
            'description' => 'Roti Bakar (Club / Telur, Daging, Keju, Sayur) + Lime Squash',
            'price' => 42000,
            'badge' => 'Best Seller',
            'category' => 'Combo Paket',
            'image' => asset('images/sandwich.jpg'),
        ],
        (object) [
            'id' => 2,
            'name' => 'Lunch Break Fuel',
            'description' => 'Nasi Goreng Spesial (Ayam Suwir, Sosis, Bakso, Telur Ceplok, Kerupuk) + Iced Lemon Tea / Es Teh',
            'price' => 48000,
            'badge' => 'Best Seller',
            'category' => 'Makanan Berat',
            'image' => asset('images/nasgor.jpg'),
        ],
        (object) [
            'id' => 3,
            'name' => 'Butterscotch Sea Salt Latte',
            'description' => 'Espresso, Susu Creamy, Sirup Butterscotch, Sea Salt Foam',
            'price' => 34000,
            'badge' => 'Best Seller',
            'category' => 'Signature Coffee',
            'image' => asset('images/butterscotch.jpg'),
        ],
    ];

    $spaces = $spaces ?? [
        (object) [
            'id' => 1,
            'name' => 'Chill Corner',
            'description' => 'Area duduk santai (sofa atau bean bag) untuk kerja ringan, membaca, atau mengobrol santai sambil ngopi.',
            'price' => 35000,
            'unit' => 'jam',
            'capacity' => '1–4 Orang',
            'image' => asset('images/chill.jpg'),
        ],
        (object) [
            'id' => 2,
            'name' => 'Shared Spot',
            'description' => 'Meja individu di ruang terbuka (hot desking) untuk pengunjung yang bekerja sendiri dengan sistem sewa per kursi.',
            'price' => 25000,
            'unit' => 'jam',
            'capacity' => '1 Kursi (Hot Desk)',
            'image' => asset('images/share.jpg'),
        ],
        (object) [
            'id' => 3,
            'name' => 'Private Space',
            'description' => 'Ruangan tertutup dan kedap suara untuk rapat tim, kelas kecil, atau acara privat tanpa terganggu suasana kafe.',
            'price' => 150000,
            'unit' => 'jam',
            'capacity' => '6–10 Orang',
            'image' => asset('images/private.jpg'),
        ],
    ];

    $testimonials = $testimonials ?? [
        (object) [
            'name' => 'Kholifatunnisa',
            'role' => 'Freelance Graphic Designer',
            'rating' => 5,
            'quote' => 'Sebagai freelancer, saya sering mencari tempat yang nyaman untuk menyelesaikan pekerjaan. Pangrango jadi salah satu tempat yang menarik karena suasananya tenang, fasilitasnya mendukung, dan saya bisa menikmati kopi sambil tetap produktif. Rasanya bekerja jadi lebih menyenangkan!',
        ],
        (object) [
            'name' => 'Rinzani',
            'role' => 'University Student',
            'rating' => 5,
            'quote' => 'Awalnya saya mencari tempat untuk mengerjakan tugas bersama teman, ternyata suasana Pangrango jauh lebih nyaman dari yang saya bayangkan. Tempatnya estetik, pilihan minumannya menarik, dan cocok untuk belajar maupun sekadar berbincang. Jadi ingin datang lagi!',
        ],
        (object) [
            'name' => 'Azam',
            'role' => 'Startup Founder',
            'rating' => 5,
            'quote' => 'Pangrango memberikan suasana berbeda untuk bekerja dan berdiskusi bersama tim. Ruangannya nyaman untuk bertukar ide, melakukan meeting, hingga menyelesaikan pekerjaan. Ditambah suasana cafe yang hangat, membuat setiap pertemuan terasa lebih santai dan produktif.',
        ],
        (object) [
            'name' => 'Syahrul',
            'role' => 'Content Creator',
            'rating' => 5,
            'quote' => 'Saya suka mencari tempat baru yang nyaman untuk mendapatkan inspirasi konten. Pangrango punya suasana yang hangat dan estetik, cocok untuk bekerja sambil mencari ide kreatif. Pilihan cafe-nya juga membuat waktu bersantai terasa lebih menyenangkan. Tempat yang pas untuk produktif sekaligus menikmati waktu sendiri!',
        ],
    ];
@endphp

@section('content')

    {{-- ================= SECTION 1: HERO ================= --}}
    <section id="home" class="relative min-h-[600px] lg:min-h-[660px] flex items-center overflow-hidden">
        <div class="absolute inset-0 z-0">
            <img
                src="{{ asset('images/hero-cafe.jpg') }}"
                onerror="this.src='https://images.unsplash.com/photo-1501339847302-ac426a4a7cbb?auto=format&fit=crop&w=1600&q=80'"
                alt="Pangrango Space Cafe"
                class="w-full h-full object-cover blur-[2px] scale-105"
            >
            <div class="absolute inset-0 bg-gradient-to-r from-black/75 via-black/55 to-black/35"></div>
        </div>

        <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-20 w-full">
            <div class="max-w-2xl animate-fade-up">
                <h1 class="text-4xl sm:text-5xl lg:text-6xl font-extrabold text-white leading-[1.12] tracking-tight">
                    Where Good Ideas<br>Find Their Place
                </h1>

                <p class="mt-5 text-base sm:text-lg text-slate-100/90 leading-relaxed max-w-xl">
                    Sebuah ruang untuk tumbuh, berkarya, dan menikmati hal-hal sederhana.
                    Temukan suasana nyaman untuk bekerja dan secangkir kopi untuk menemani harimu.
                </p>

                <div class="mt-8 flex flex-wrap items-center gap-4">
                    <a
                        href="{{ url('/booking') }}"
                        class="px-9 py-3 rounded-full bg-[#94E214] hover:bg-[#83CA10] text-[#1A3C0E] font-bold text-sm sm:text-base shadow-lg shadow-lime-500/20 transition-all hover:scale-105 active:scale-95"
                    >
                        Booking
                    </a>

                    <a
                        href="#menu"
                        class="inline-flex items-center gap-2.5 px-7 py-3 rounded-full border border-[#94E214] bg-black/30 backdrop-blur-sm hover:bg-[#94E214]/15 text-white font-bold text-sm sm:text-base transition-all hover:scale-105 active:scale-95"
                    >
                        <svg class="w-4 h-4 text-[#94E214]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/>
                        </svg>
                        Lihat Menu
                    </a>
                </div>

                {{-- Statistik --}}
<div class="mt-10 flex items-center divide-x divide-white/30 text-white">
    <div class="pr-6 sm:pr-8">
        <p class="text-2xl sm:text-3xl font-extrabold counter-value" data-target="{{ $stats['members'] }}" data-suffix="+">{{ $stats['members'] }}+</p>
        <p class="text-xs sm:text-sm text-slate-200 mt-0.5">Member</p>
    </div>
    <div class="px-6 sm:px-8">
        <p class="text-2xl sm:text-3xl font-extrabold counter-value" data-target="{{ $stats['spaces'] }}" data-suffix="+">{{ $stats['spaces'] }}+</p>
        <p class="text-xs sm:text-sm text-slate-200 mt-0.5">Spaces</p>
    </div>
    <div class="pl-6 sm:pl-8">
        <p class="text-2xl sm:text-3xl font-extrabold flex items-center gap-1.5">
            <svg class="w-6 h-6 fill-amber-400 text-amber-400" viewBox="0 0 24 24">
                <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
            </svg>
            <span class="counter-value" data-target="{{ $stats['rating'] }}" data-decimal="true">{{ $stats['rating'] }}</span>
        </p>
        <p class="text-xs sm:text-sm text-slate-200 mt-0.5">Rating</p>
    </div>
</div>
            </div>
        </div>
    </section>

    {{-- ================= SECTION 2: RUNNING TEXT MARQUEE & FASILITAS ================= --}}
    <section id="fasilitas" class="bg-white">
        <div class="bg-[#1A3C0E] text-white py-3.5 overflow-hidden border-y border-white/10">
            @php
                $marqueeItems = ['CAFE & COWORKING', 'KOPI SPESIALTI', 'FLEXIBLE WORKSPACE', 'AREA KOLABORASI', 'RUANG RAPAT', 'WORK & CONNECT'];
            @endphp
            <div class="animate-marquee flex items-center gap-10 whitespace-nowrap">
                @foreach (array_merge($marqueeItems, $marqueeItems) as $text)
                    <div class="flex items-center gap-10">
                        <span class="text-xs sm:text-sm font-semibold tracking-widest uppercase">{{ $text }}</span>
                        <span class="w-1.5 h-1.5 rounded-full bg-[#94E214]"></span>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-12 pb-8">
            <h2 class="reveal text-2xl sm:text-3xl font-extrabold text-[#1A3C0E]">Fasilitas</h2>

            <div class="mt-8 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-6">
                {{-- 1. Koneksi Internet --}}
                <div class="reveal flex flex-col items-center text-center p-4 rounded-2xl hover:bg-lime-50/70 hover:-translate-y-1.5 transition-all duration-300 group" data-delay="0">
                    <div class="w-16 h-16 flex items-center justify-center rounded-2xl text-slate-900 group-hover:text-[#1A3C0E] group-hover:bg-[#94E214]/25 transition-colors">
                        <svg class="w-10 h-10" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13a10 10 0 0 1 14 0M8.5 16.5a5 5 0 0 1 7 0M12 20h.01M2 9.5a15 15 0 0 1 20 0"/>
                        </svg>
                    </div>
                    <p class="mt-3 text-sm font-medium text-slate-800 leading-snug">Koneksi Internet</p>
                </div>

                {{-- 2. Akses 8-9 --}}
                <div class="reveal flex flex-col items-center text-center p-4 rounded-2xl hover:bg-lime-50/70 hover:-translate-y-1.5 transition-all duration-300 group" data-delay="80">
                    <div class="w-16 h-16 flex items-center justify-center rounded-2xl text-slate-900 group-hover:text-[#1A3C0E] group-hover:bg-[#94E214]/25 transition-colors">
                        <svg class="w-10 h-10" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <circle cx="12" cy="12" r="9"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l3 2"/>
                        </svg>
                    </div>
                    <p class="mt-3 text-sm font-medium text-slate-800 leading-snug">Akses 8-9</p>
                </div>

                {{-- 3. Lokasi mudah dan terjangkau --}}
                <div class="reveal flex flex-col items-center text-center p-4 rounded-2xl hover:bg-lime-50/70 hover:-translate-y-1.5 transition-all duration-300 group" data-delay="160">
                    <div class="w-16 h-16 flex items-center justify-center rounded-2xl text-slate-900 group-hover:text-[#1A3C0E] group-hover:bg-[#94E214]/25 transition-colors">
                        <svg class="w-10 h-10" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 15s5-4.35 5-8a5 5 0 0 0-10 0c0 3.65 5 8 5 8Z"/><circle cx="12" cy="7" r="1.5"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 17l8 4 8-4"/>
                        </svg>
                    </div>
                    <p class="mt-3 text-sm font-medium text-slate-800 leading-snug">Lokasi mudah dan terjangkau</p>
                </div>

                {{-- 4. Area santai --}}
                <div class="reveal flex flex-col items-center text-center p-4 rounded-2xl hover:bg-lime-50/70 hover:-translate-y-1.5 transition-all duration-300 group" data-delay="240">
                    <div class="w-16 h-16 flex items-center justify-center rounded-2xl text-slate-900 group-hover:text-[#1A3C0E] group-hover:bg-[#94E214]/25 transition-colors">
                        <svg class="w-10 h-10" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9V6a2 2 0 0 0-2-2H7a2 2 0 0 0-2 2v3m14 0a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2m14 0H5m2 9v2m10-2v2"/>
                        </svg>
                    </div>
                    <p class="mt-3 text-sm font-medium text-slate-800 leading-snug">Area santai</p>
                </div>

                {{-- 5. Gratis minuman --}}
                <div class="reveal flex flex-col items-center text-center p-4 rounded-2xl hover:bg-lime-50/70 hover:-translate-y-1.5 transition-all duration-300 group" data-delay="320">
                    <div class="w-16 h-16 flex items-center justify-center rounded-2xl text-slate-900 group-hover:text-[#1A3C0E] group-hover:bg-[#94E214]/25 transition-colors">
                        <svg class="w-10 h-10" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 8h1a4 4 0 1 1 0 8h-1M3 8h14v9a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4Z"/>
                        </svg>
                    </div>
                    <p class="mt-3 text-sm font-medium text-slate-800 leading-snug">Gratis minuman</p>
                </div>

                {{-- 6. Jaringan dan Manfaat Keanggotaan --}}
                <div class="reveal flex flex-col items-center text-center p-4 rounded-2xl hover:bg-lime-50/70 hover:-translate-y-1.5 transition-all duration-300 group" data-delay="400">
                    <div class="w-16 h-16 flex items-center justify-center rounded-2xl text-slate-900 group-hover:text-[#1A3C0E] group-hover:bg-[#94E214]/25 transition-colors">
                        <svg class="w-10 h-10" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <circle cx="12" cy="5" r="2.5"/><circle cx="5" cy="12" r="2.5"/><circle cx="19" cy="12" r="2.5"/><circle cx="12" cy="19" r="2.5"/>
                            <path d="M10.2 6.8 6.8 10.2m7-3.4 3.4 3.4m-10.4 3.6 3.4 3.4m7-3.4-3.4 3.4"/>
                        </svg>
                    </div>
                    <p class="mt-3 text-sm font-medium text-slate-800 leading-snug">Jaringan dan Manfaat Keanggotaan</p>
                </div>
            </div>
        </div>
    </section>

    {{-- ================= SECTION 3: MENU PILIHAN ================= --}}
    <section id="menu" class="py-12 pb-20 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="reveal">
                <div class="inline-flex items-center gap-2 text-xs font-bold tracking-wider uppercase text-[#1A3C0E]">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 8h1a4 4 0 1 1 0 8h-1M3 8h14v9a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4ZM6 2v2m4-2v2m4-2v2"/>
                    </svg>
                    <span>MENU PILIHAN</span>
                </div>

                <h2 class="mt-2 text-2xl sm:text-4xl font-extrabold text-[#1A3C0E]">
                    Temukan Kopi Favorit untuk Menemani Harimu.
                </h2>

                <p class="mt-2.5 text-sm sm:text-base text-slate-600 max-w-3xl">
                    Nikmati racikan kopi pilihan dengan cita rasa istimewa, teman sempurna untuk bekerja, berbagi cerita maupun santai.
                </p>

                <a
                    href="{{ route('menu') }}"
                    class="mt-5 inline-flex items-center gap-2 px-5 py-2.5 rounded-full border border-[#94E214] text-sm font-bold text-[#1A3C0E] hover:bg-[#94E214]/15 transition-all hover:scale-105"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/>
                    </svg>
                    Semua Menu
                </a>
            </div>

            <div class="mt-8 grid grid-cols-1 md:grid-cols-3 gap-7">
                @foreach ($menus as $idx => $item)
                    <article
                        class="reveal bg-white rounded-3xl border border-slate-300 hover:border-[#94E214] overflow-hidden shadow-sm hover:shadow-xl hover:-translate-y-1.5 transition-all duration-300 flex flex-col justify-between group"
                        data-delay="{{ $idx * 100 }}"
                    >
                        <div>
                            <div class="relative h-56 overflow-hidden">
                                <img
                                    src="{{ $item->image }}"
                                    alt="{{ $item->name }}"
                                    class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                                >
                                @if (!empty($item->badge))
                                    <span class="absolute bottom-3 left-3 inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/95 backdrop-blur-sm text-xs font-bold text-[#1A3C0E] shadow">
                                        <svg class="w-3.5 h-3.5 text-[#94E214] fill-[#94E214]" viewBox="0 0 24 24">
                                            <path d="M7 10v12H3V10h4Zm2 12h8.28a2 2 0 0 0 1.98-1.71l1.14-8A2 2 0 0 0 18.42 10H14l.66-4.18A1.82 1.82 0 0 0 12.87 3.7L9 10v12Z"/>
                                        </svg>
                                        {{ $item->badge }}
                                    </span>
                                @endif
                            </div>

                            <div class="p-5 pb-3">
                                <h3 class="text-lg font-bold text-slate-900">{{ $item->name }}</h3>
                                <p class="mt-1.5 text-xs sm:text-sm text-slate-600 leading-relaxed">{{ $item->description }}</p>
                            </div>
                        </div>

                        <div class="px-5 pb-5 pt-2 flex justify-end">
                            <button
                                type="button"
                                class="btn-lihat-harga inline-flex items-center gap-1.5 text-sm font-bold text-[#1A3C0E] hover:text-[#5b8e09] transition-colors cursor-pointer group/btn"
                                data-name="{{ $item->name }}"
                                data-desc="{{ $item->description }}"
                                data-price="{{ $item->price }}"
                                data-category="{{ $item->category ?? 'Menu Pilihan' }}"
                                data-image="{{ $item->image }}"
                            >
                                Lihat Harga
                                <svg class="w-4 h-4 group-hover/btn:translate-x-1 transition-transform" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-7-7 7 7-7 7"/>
                                </svg>
                            </button>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ================= SECTION 4: RUANG COWORKING ================= --}}
    <section id="coworking" class="bg-[#1A3C0E] py-16 sm:py-20 text-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-6">
                <div class="reveal">
                    <div class="inline-flex items-center gap-2 text-xs font-bold tracking-wider uppercase text-[#94E214]">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <rect width="7" height="7" x="3" y="3" rx="1"/><rect width="7" height="7" x="14" y="3" rx="1"/>
                            <rect width="7" height="7" x="14" y="14" rx="1"/><rect width="7" height="7" x="3" y="14" rx="1"/>
                        </svg>
                        <span>RUANG COWORKING</span>
                    </div>
                    <h2 class="mt-2 text-2xl sm:text-4xl font-extrabold text-white">
                        Pilih Ruang yang Tepat untuk Setiap Ide.
                    </h2>
                </div>

                <a
                    href="{{ url('/coworking') }}"
                    class="inline-flex items-center gap-2 self-start md:self-auto px-6 py-2.5 rounded-full bg-white text-[#1A3C0E] font-bold text-sm shadow hover:bg-lime-50 transition-all hover:scale-105"
                >
                    Lihat Semua Ruang
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-7-7 7 7-7 7"/>
                    </svg>
                </a>
            </div>

            <div class="mt-10 grid grid-cols-1 md:grid-cols-3 gap-7">
                @foreach ($spaces as $idx => $space)
                    <article
                        class="reveal bg-white text-slate-900 rounded-3xl overflow-hidden shadow-lg hover:-translate-y-1.5 transition-all duration-300 flex flex-col justify-between group"
                        data-delay="{{ $idx * 100 }}"
                    >
                        <div>
                            <div class="h-52 overflow-hidden">
                                <img
                                    src="{{ $space->image }}"
                                    alt="{{ $space->name }}"
                                    class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                                >
                            </div>
                            <div class="p-5 pb-3">
                                <h3 class="text-lg font-bold text-slate-900">{{ $space->name }}</h3>
                                <p class="mt-2 text-xs sm:text-sm text-slate-600 leading-relaxed">{{ $space->description }}</p>
                            </div>
                        </div>

                        <div class="px-5 pb-5 pt-2 flex justify-end">
    <a
        href="{{ route('coworking.show', $space->id) }}"
        class="inline-flex items-center gap-1.5 text-sm font-bold text-[#1A3C0E] hover:text-[#5b8e09] transition-colors group/btn"
    >
        Lihat Harga
        <svg class="w-4 h-4 group-hover/btn:translate-x-1 transition-transform" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-7-7 7 7-7 7"/>
        </svg>
    </a>
</div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ================= SECTION 5: CARA BOOKING ================= --}}
    <section id="cara-booking" class="py-16 sm:py-20 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="reveal text-center">
                <div class="inline-flex items-center gap-2 text-xs font-bold tracking-wider uppercase text-slate-600">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <rect width="8" height="4" x="8" y="2" rx="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="m9 14 2 2 4-4"/>
                    </svg>
                    <span>CARA BOOKING</span>
                </div>
                <h2 class="mt-2 text-2xl sm:text-4xl font-extrabold text-[#1A3C0E]">
                    Temukan Ruangmu, Mulai Ceritamu.
                </h2>
            </div>

            @php
                $steps = [
                    ['num' => 1, 'title' => 'Pilih Ruang & Jadwal', 'desc' => 'Temukan ruangan yang sesuai, lalu tentukan tanggal dan waktu kunjunganmu.'],
                    ['num' => 2, 'title' => 'Tambahkan Paket F&B', 'desc' => 'Lengkapi pengalamanmu dengan pilihan makanan dan minuman favorit.'],
                    ['num' => 3, 'title' => 'Checkout & Pembayaran', 'desc' => 'Periksa detail pesanan dan selesaikan pembayaran, gunakan reward point jika ada.'],
                    ['num' => 4, 'title' => 'Datang & Check-in', 'desc' => 'Tunjukkan kode booking saat tiba dan nikmati waktumu di Pangrango.'],
                ];
            @endphp

            <div class="mt-12 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                @foreach ($steps as $idx => $step)
                    <div
                        class="reveal p-5 rounded-2xl border border-[#C3E69A] bg-white hover:shadow-md hover:-translate-y-1 transition-all duration-300"
                        data-delay="{{ $idx * 100 }}"
                    >
                        <div class="flex items-center gap-3">
                            <span class="w-7 h-7 shrink-0 rounded-full bg-[#94E214] text-white font-bold text-sm flex items-center justify-center">
                                {{ $step['num'] }}
                            </span>
                            <h3 class="font-bold text-slate-900 text-base">{{ $step['title'] }}</h3>
                        </div>
                        <p class="mt-3 text-xs sm:text-sm text-slate-600 leading-relaxed">
                            {{ $step['desc'] }}
                        </p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ================= SECTION 6: KATA MEMBER KAMI ================= --}}
    <section class="py-10 pb-16 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <h2 class="reveal text-2xl sm:text-3xl font-extrabold text-[#1A3C0E]">
                Kata Member Kami
            </h2>

            <div class="mt-8 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                @foreach ($testimonials as $idx => $item)
                    <div
                        class="reveal p-5 rounded-2xl border border-[#C3E69A] bg-white hover:shadow-md hover:-translate-y-1 transition-all duration-300 flex flex-col justify-between"
                        data-delay="{{ $idx * 100 }}"
                    >
                        <div>
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-9 h-9 rounded-full bg-slate-100 flex items-center justify-center text-slate-600 shrink-0">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>
                                        </svg>
                                    </div>
                                    <div>
                                        <p class="text-xs font-bold text-slate-900">{{ $item->name }}</p>
                                        <span class="inline-block mt-0.5 px-2 py-0.5 rounded-full bg-[#1A3C0E] text-white text-[10px] font-medium">
                                            {{ $item->role }}
                                        </span>
                                    </div>
                                </div>

                                <div class="flex items-center gap-0.5 text-amber-400 shrink-0">
                                    @for ($i = 0; $i < ($item->rating ?? 5); $i++)
                                        <svg class="w-3.5 h-3.5 fill-amber-400" viewBox="0 0 24 24">
                                            <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
                                        </svg>
                                    @endfor
                                </div>
                            </div>

                            <p class="mt-4 text-xs text-slate-700 leading-relaxed">
                                “{{ $item->quote }}”
                            </p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ================= SECTION 7: CTA BANNER ================= --}}
    <section class="py-10 pb-20 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="reveal rounded-3xl bg-[#1A3C0E] px-8 py-10 sm:px-12 sm:py-12 flex flex-col lg:flex-row lg:items-center justify-between gap-8 shadow-xl">
                <div class="max-w-2xl">
                    <h2 class="text-2xl sm:text-4xl font-extrabold text-white leading-tight">
                        Temukan Ruang, Ciptakan Banyak Kemungkinan.
                    </h2>
                    <p class="mt-3 text-sm sm:text-base text-slate-200/90 leading-relaxed">
                        Dari menyelesaikan pekerjaan hingga berbagi ide bersama, hadirkan pengalaman yang lebih nyaman dan menyenangkan di Pangrango Space.
                    </p>
                </div>

                <a
                    href="{{ url('/booking') }}"
                    class="inline-flex items-center justify-center gap-2 self-start lg:self-end px-8 py-3.5 rounded-full bg-[#94E214] hover:bg-[#83CA10] text-[#1A3C0E] font-bold text-base shadow-lg transition-all hover:scale-105 active:scale-95 shrink-0"
                >
                    Booking Sekarang
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-7-7 7 7-7 7"/>
                    </svg>
                </a>
            </div>
        </div>
    </section>

@endsection