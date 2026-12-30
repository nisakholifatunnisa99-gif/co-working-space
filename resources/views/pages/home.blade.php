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
            'slug' => 'fresh-focus-combo',
            'name' => 'Fresh Focus Combo',
            'description' => 'Paket hemat berisi Crispy Cheese Potato Ball renyah + Blue Citrus Sparkle dingin menyegarkan.',
            'price' => 42000,
            'badge' => 'Best Seller',
            'category' => 'Combo Paket',
            'image' => asset('images/sandwich.jpg'),
        ],
        (object) [
            'id' => 2,
            'slug' => 'lunch-break-fuel',
            'name' => 'Lunch Break Fuel',
            'description' => 'Paket makan siang lengkap berisi Crispy Chicken Katsu Bowl hangat + Lychee Mint Iced Tea dingin.',
            'price' => 48000,
            'badge' => 'Best Seller',
            'category' => 'Makanan Berat',
            'image' => asset('images/nasgor.jpg'),
        ],
        (object) [
            'id' => 3,
            'slug' => 'butterscotch-sea-salt-latte',
            'name' => 'Butterscotch Sea Salt Latte',
            'description' => 'Espresso, Susu Creamy, Sirup Butterscotch, Sea Salt Foam',
            'price' => 34000,
            'badge' => 'Best Seller',
            'category' => 'Signature Coffee',
            'image' => asset('images/butterscotch.jpg'),
        ],
    ];

    if (!isset($spaces)) {
        $dbSpaces = \App\Models\Ruangan::query()
            ->where('status_aktif', true)
            ->where('status_persetujuan', 'disetujui')
            ->with(['tarif' => fn ($q) => $q->whereNull('berlaku_sampai')])
            ->orderBy('id_ruangan')
            ->take(3)
            ->get();

        if ($dbSpaces->isNotEmpty()) {
            $spaces = $dbSpaces->map(function (\App\Models\Ruangan $r): object {
                $perJam = $r->tarif->firstWhere('nama_paket', 'per_jam') ?? $r->tarif->first();
                $img = filled($r->foto_ruangan)
                    ? (\Illuminate\Support\Str::startsWith($r->foto_ruangan, ['http://', 'https://', '/']) ? $r->foto_ruangan : asset($r->foto_ruangan))
                    : asset($r->jenis_ruangan === 'private' ? 'images/private.jpg' : 'images/share.jpg');

                return (object) [
                    'id' => $r->id_ruangan,
                    'slug' => $r->slug,
                    'name' => $r->nama_ruangan,
                    'description' => $r->deskripsi ?? '',
                    'price' => $perJam ? (int) $perJam->harga_tarif : 0,
                    'unit' => 'jam',
                    'capacity' => "1–{$r->kapasitas} Orang",
                    'image' => $img,
                ];
            })->all();
        } else {
            $spaces = [
                (object) [
                    'id' => 1,
                    'slug' => 'chill-corner',
                    'name' => 'Chill Corner',
                    'description' => 'Area duduk santai (sofa atau bean bag) untuk kerja ringan, membaca, atau mengobrol santai sambil ngopi.',
                    'price' => 35000,
                    'unit' => 'jam',
                    'capacity' => '1–4 Orang',
                    'image' => asset('images/chill.jpg'),
                ],
                (object) [
                    'id' => 2,
                    'slug' => 'shared-spot',
                    'name' => 'Shared Spot',
                    'description' => 'Meja individu di ruang terbuka (hot desking) untuk pengunjung yang bekerja sendiri dengan sistem sewa per kursi.',
                    'price' => 25000,
                    'unit' => 'jam',
                    'capacity' => '1 Kursi (Hot Desk)',
                    'image' => asset('images/share.jpg'),
                ],
                (object) [
                    'id' => 3,
                    'slug' => 'private-space',
                    'name' => 'Private Space',
                    'description' => 'Ruangan tertutup dan kedap suara untuk rapat tim, kelas kecil, atau acara privat tanpa terganggu suasana kafe.',
                    'price' => 150000,
                    'unit' => 'jam',
                    'capacity' => '6–10 Orang',
                    'image' => asset('images/private.jpg'),
                ],
            ];
        }
    }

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
    <section id="home" class="relative min-h-[clamp(31rem,76vh,43rem)] flex items-center overflow-hidden">
        <div class="absolute inset-0 z-0" data-parallax="0.22">
            <img
                src="{{ asset('images/hero-cafe.jpg') }}"
                onerror="this.src='https://images.unsplash.com/photo-1501339847302-ac426a4a7cbb?auto=format&fit=crop&w=1600&q=80'"
                alt="Pangrango Space Cafe"
                class="w-full h-full object-cover object-center pg-ken-burns"
            >
            <div class="absolute inset-0 bg-gradient-to-r from-black/75 via-black/65 to-black/45"></div>
        </div>

        <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-[7vh] pb-[9.5vh] sm:pt-[6.5vh] sm:pb-[11vh] w-full">
            <div class="max-w-2xl">
                <h1 class="pg-hero-item text-[clamp(1.9rem,4.8vh,3.45rem)] font-extrabold text-white leading-[1.1] tracking-tight" style="animation-delay: 0ms;">
                    Where Good Ideas<br>Find Their Place
                </h1>

                <p class="pg-hero-item mt-[2vh] text-[clamp(0.875rem,1.85vh,1.0625rem)] text-slate-100/90 leading-relaxed max-w-xl" style="animation-delay: 75ms;">
                    Sebuah ruang untuk tumbuh, berkarya, dan menikmati hal-hal sederhana.
                    Temukan suasana nyaman untuk bekerja dan secangkir kopi untuk menemani harimu.
                </p>

                <div class="pg-hero-item mt-[3.5vh] grid grid-cols-1 min-[360px]:grid-cols-2 sm:inline-flex items-center gap-3 sm:gap-4 w-full sm:w-auto max-w-[26rem] sm:max-w-none" style="animation-delay: 150ms;">
                    <a
                        href="{{ url('/booking') }}"
                        class="inline-flex items-center justify-center gap-2 sm:min-w-[11rem] px-5 sm:px-6 py-[1.35vh] min-h-[2.75rem] rounded-full border border-[#94E214] bg-[#94E214] hover:bg-[#83CA10] text-[#1A3C0E] font-bold text-xs sm:text-sm shadow-lg shadow-lime-500/20 transition-all hover:scale-105 active:scale-95"
                    >
                        <iconify-icon icon="lucide:calendar-check" width="16" height="16" class="shrink-0"></iconify-icon>
                        <span>Booking</span>
                    </a>

                    <a
                        href="#menu"
                        class="inline-flex items-center justify-center gap-2 sm:min-w-[11rem] px-5 sm:px-6 py-[1.35vh] min-h-[2.75rem] rounded-full border border-[#94E214] bg-black/30 backdrop-blur-sm hover:bg-[#94E214]/15 text-white font-bold text-xs sm:text-sm transition-all hover:scale-105 active:scale-95"
                    >
                        <iconify-icon icon="lucide:book-open" width="16" height="16" class="text-[#94E214] shrink-0"></iconify-icon>
                        <span>Lihat Menu</span>
                    </a>
                </div>

                {{-- Statistik --}}
                <div class="pg-hero-item mt-[4.5vh] flex items-center divide-x divide-white/30 text-white" style="animation-delay: 225ms;">
                    <div class="pr-4 sm:pr-8">
                        <p class="text-[clamp(1.25rem,2.9vh,1.875rem)] font-extrabold counter-value" data-target="{{ $stats['members'] }}" data-suffix="+">{{ $stats['members'] }}+</p>
                        <p class="text-xs sm:text-sm text-slate-200 mt-0.5">Member</p>
                    </div>
                    <div class="px-4 sm:px-8">
                        <p class="text-[clamp(1.25rem,2.9vh,1.875rem)] font-extrabold counter-value" data-target="{{ $stats['spaces'] }}" data-suffix="+">{{ $stats['spaces'] }}+</p>
                        <p class="text-xs sm:text-sm text-slate-200 mt-0.5">Spaces</p>
                    </div>
                    <div class="pl-4 sm:pl-8">
                        <p class="text-[clamp(1.25rem,2.9vh,1.875rem)] font-extrabold flex items-center gap-1.5">
                            <iconify-icon icon="material-symbols:star" width="22" height="22" class="text-amber-400"></iconify-icon>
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
        <div class="bg-[#1A3C0E] text-white py-[0.95vh] min-h-[2.1rem] flex items-center overflow-hidden border-y border-white/10">
            @php
                $marqueeItems = ['CAFE & COWORKING', 'SPECIALTY COFFEE', 'FLEXIBLE WORKSPACE', 'COLLABORATION AREA', 'MEETING ROOM', 'WORK & CONNECT'];
            @endphp
            <div class="animate-marquee flex items-center gap-7 whitespace-nowrap">
                @foreach (array_merge($marqueeItems, $marqueeItems) as $text)
                    <div class="flex items-center gap-7">
                        <span class="text-[clamp(0.65rem,1.25vh,0.75rem)] font-semibold tracking-[0.16em] uppercase">{{ $text }}</span>
                        <span class="w-1 h-1 rounded-full bg-[#94E214]"></span>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-[5.5vh] pb-[4vh]">
            <h2 class="reveal text-[clamp(1.375rem,3vh,1.875rem)] font-extrabold text-[#1A3C0E]">Fasilitas</h2>

            <div class="mt-[3.5vh] grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4 sm:gap-5">
                {{-- 1. Koneksi Internet --}}
                <div class="reveal flex flex-col items-center text-center p-3.5 sm:p-4 rounded-2xl hover:bg-lime-50/70 hover:-translate-y-1.5 transition-all duration-300 group" data-delay="0">
                    <div class="pg-icon-pop w-12 h-12 sm:w-14 sm:h-14 flex items-center justify-center rounded-2xl text-slate-900 group-hover:text-[#1A3C0E] group-hover:bg-[#94E214]/25 transition-colors">
                        <iconify-icon icon="lucide:wifi" width="32" height="32"></iconify-icon>
                    </div>
                    <p class="mt-2.5 text-xs sm:text-sm font-medium text-slate-800 leading-snug">Koneksi Internet</p>
                </div>

                {{-- 2. Akses 8-9 --}}
                <div class="reveal flex flex-col items-center text-center p-3.5 sm:p-4 rounded-2xl hover:bg-lime-50/70 hover:-translate-y-1.5 transition-all duration-300 group" data-delay="80">
                    <div class="pg-icon-pop w-12 h-12 sm:w-14 sm:h-14 flex items-center justify-center rounded-2xl text-slate-900 group-hover:text-[#1A3C0E] group-hover:bg-[#94E214]/25 transition-colors">
                        <iconify-icon icon="lucide:clock" width="32" height="32"></iconify-icon>
                    </div>
                    <p class="mt-2.5 text-xs sm:text-sm font-medium text-slate-800 leading-snug">Akses 8-9</p>
                </div>

                {{-- 3. Lokasi mudah dan terjangkau --}}
                <div class="reveal flex flex-col items-center text-center p-3.5 sm:p-4 rounded-2xl hover:bg-lime-50/70 hover:-translate-y-1.5 transition-all duration-300 group" data-delay="160">
                    <div class="pg-icon-pop w-12 h-12 sm:w-14 sm:h-14 flex items-center justify-center rounded-2xl text-slate-900 group-hover:text-[#1A3C0E] group-hover:bg-[#94E214]/25 transition-colors">
                        <iconify-icon icon="lucide:map-pin" width="32" height="32"></iconify-icon>
                    </div>
                    <p class="mt-2.5 text-xs sm:text-sm font-medium text-slate-800 leading-snug">Lokasi mudah dan terjangkau</p>
                </div>

                {{-- 4. Area santai --}}
                <div class="reveal flex flex-col items-center text-center p-3.5 sm:p-4 rounded-2xl hover:bg-lime-50/70 hover:-translate-y-1.5 transition-all duration-300 group" data-delay="240">
                    <div class="pg-icon-pop w-12 h-12 sm:w-14 sm:h-14 flex items-center justify-center rounded-2xl text-slate-900 group-hover:text-[#1A3C0E] group-hover:bg-[#94E214]/25 transition-colors">
                        <iconify-icon icon="lucide:armchair" width="32" height="32"></iconify-icon>
                    </div>
                    <p class="mt-2.5 text-xs sm:text-sm font-medium text-slate-800 leading-snug">Area santai</p>
                </div>

                {{-- 5. Gratis minuman --}}
                <div class="reveal flex flex-col items-center text-center p-3.5 sm:p-4 rounded-2xl hover:bg-lime-50/70 hover:-translate-y-1.5 transition-all duration-300 group" data-delay="320">
                    <div class="pg-icon-pop w-12 h-12 sm:w-14 sm:h-14 flex items-center justify-center rounded-2xl text-slate-900 group-hover:text-[#1A3C0E] group-hover:bg-[#94E214]/25 transition-colors">
                        <iconify-icon icon="lucide:coffee" width="32" height="32"></iconify-icon>
                    </div>
                    <p class="mt-2.5 text-xs sm:text-sm font-medium text-slate-800 leading-snug">Gratis minuman</p>
                </div>

                {{-- 6. Jaringan dan Manfaat Keanggotaan --}}
                <div class="reveal flex flex-col items-center text-center p-3.5 sm:p-4 rounded-2xl hover:bg-lime-50/70 hover:-translate-y-1.5 transition-all duration-300 group" data-delay="400">
                    <div class="pg-icon-pop w-12 h-12 sm:w-14 sm:h-14 flex items-center justify-center rounded-2xl text-slate-900 group-hover:text-[#1A3C0E] group-hover:bg-[#94E214]/25 transition-colors">
                        <iconify-icon icon="lucide:share-2" width="32" height="32"></iconify-icon>
                    </div>
                    <p class="mt-2.5 text-xs sm:text-sm font-medium text-slate-800 leading-snug">Jaringan dan Manfaat Keanggotaan</p>
                </div>
            </div>
        </div>
    </section>

    {{-- ================= SECTION 3: MENU PILIHAN ================= --}}
    <section id="menu" class="py-[5.5vh] pb-[7.5vh] bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="reveal">
                <div class="inline-flex items-center gap-2 text-xs font-bold tracking-wider uppercase text-[#1A3C0E]">
                    <iconify-icon icon="lucide:coffee" width="18" height="18"></iconify-icon>
                    <span>MENU PILIHAN</span>
                </div>

                <h2 class="mt-2 text-[clamp(1.375rem,3.4vh,2.25rem)] font-extrabold text-[#1A3C0E] leading-tight">
                    Temukan Kopi Favorit untuk Menemani Harimu.
                </h2>

                <p class="mt-2 text-[clamp(0.8125rem,1.65vh,0.975rem)] text-slate-600 max-w-3xl">
                    Nikmati racikan kopi pilihan dengan cita rasa istimewa, teman sempurna untuk bekerja, berbagi cerita maupun santai.
                </p>

                <a
                    href="{{ route('menu') }}"
                    class="mt-[2.2vh] inline-flex items-center gap-2 px-5 py-2 rounded-full border border-[#94E214] text-xs sm:text-sm font-bold text-[#1A3C0E] hover:bg-[#94E214]/15 transition-all hover:scale-105"
                >
                    <iconify-icon icon="lucide:book-open" width="15" height="15"></iconify-icon>
                    Semua Menu
                </a>
            </div>

            <div class="mt-[3.8vh] grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5 sm:gap-6">
                @foreach ($menus as $idx => $item)
                    <article
                        class="reveal bg-white rounded-3xl border border-slate-300 hover:border-[#94E214] overflow-hidden shadow-sm hover:shadow-xl hover:-translate-y-1.5 transition-all duration-300 flex flex-col justify-between group"
                        data-delay="{{ $idx * 100 }}"
                    >
                        <div>
                            <div class="relative h-[24vh] min-h-[11.5rem] max-h-[15rem] overflow-hidden">
                                <img
                                    src="{{ $item->image }}"
                                    alt="{{ $item->name }}"
                                    class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                                >
                                @if (!empty($item->badge))
                                    <span class="absolute bottom-3 left-3 inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/95 backdrop-blur-sm text-[11px] sm:text-xs font-bold text-[#1A3C0E] shadow">
                                        <iconify-icon icon="lucide:thumbs-up" width="13" height="13" class="text-[#94E214]"></iconify-icon>
                                        {{ $item->badge }}
                                    </span>
                                @endif
                            </div>

                            <div class="p-4 sm:p-5 pb-2.5">
                                <h3 class="text-base sm:text-lg font-bold text-slate-900">{{ $item->name }}</h3>
                                <p class="mt-1.5 text-xs sm:text-[13px] text-slate-600 leading-relaxed line-clamp-2">{{ $item->description }}</p>
                            </div>
                        </div>

                        <div class="px-4 sm:px-5 pb-4 sm:pb-5 pt-2 flex justify-end">
                            <a
                                href="{{ route('menu.show', $item->slug ?? $item->id) }}"
                                wire:navigate
                                class="inline-flex items-center gap-1.5 text-xs sm:text-sm font-bold text-[#1A3C0E] hover:text-[#5b8e09] transition-colors group/btn"
                            >
                                Lihat Harga
                                <iconify-icon icon="lucide:arrow-right" width="15" height="15" class="group-hover/btn:translate-x-1 transition-transform"></iconify-icon>
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ================= SECTION 4: RUANG COWORKING ================= --}}
    <section id="coworking" class="relative overflow-hidden bg-gradient-to-b from-[#1B3800] via-[#1F3F06] to-[#162E00] py-[6.5vh] text-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 sm:gap-6">
                <div class="reveal">
                    <div class="inline-flex items-center gap-2 text-xs font-bold tracking-wider uppercase text-[#D7F59E]">
                        <iconify-icon icon="lucide:layout-grid" width="16" height="16"></iconify-icon>
                        <span>RUANG COWORKING</span>
                    </div>
                    <h2 class="mt-2 text-[clamp(1.375rem,3.4vh,2.25rem)] font-extrabold text-[#F8FAF4] leading-tight">
                        Pilih Ruang yang Tepat untuk Setiap Ide.
                    </h2>
                </div>

                <a
                    href="{{ url('/coworking') }}"
                    class="inline-flex items-center gap-2 self-start md:self-auto px-5 sm:px-6 py-2.5 rounded-full bg-[#F4F6EE] text-[#1B3800] font-bold text-xs sm:text-sm shadow-md hover:bg-[#D7F59E] transition-all hover:scale-105 shrink-0"
                >
                    Lihat Semua Ruang
                    <iconify-icon icon="lucide:arrow-right" width="15" height="15"></iconify-icon>
                </a>
            </div>

            <div class="mt-[4.2vh] grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 lg:gap-7">
                @foreach ($spaces as $idx => $space)
                    <article
                        class="reveal pg-dark-surface-card bg-[#F4F6EE] text-[#1B3800] rounded-3xl overflow-hidden border border-[#C3E69A]/25 shadow-[0_20px_42px_-14px_rgba(7,18,2,0.72),0_4px_12px_-4px_rgba(7,18,2,0.45)] hover:-translate-y-1.5 transition-all duration-300 flex flex-col justify-between group"
                        data-delay="{{ $idx * 100 }}"
                    >
                        <div>
                            <div class="p-2.5 pb-0">
                                <div class="relative h-[24vh] min-h-[11.5rem] max-h-[15rem] rounded-2xl overflow-hidden bg-[#183103] ring-1 ring-[#1B3800]/10">
                                    <img
                                        src="{{ $space->image }}"
                                        alt="{{ $space->name }}"
                                        class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                                    >
                                    <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-[#1B3800]/18 via-transparent to-transparent"></div>
                                </div>
                            </div>
                            <div class="p-4 sm:p-5 pb-2.5">
                                <h3 class="text-base sm:text-lg font-extrabold text-[#1B3800]">{{ $space->name }}</h3>
                                <p class="mt-1.5 text-xs sm:text-[13px] text-[#4A5544] leading-relaxed line-clamp-3">{{ $space->description }}</p>
                            </div>
                        </div>

                        <div class="px-4 sm:px-5 pb-4 sm:pb-5 pt-2 flex justify-end">
                            <a
                                href="{{ route('coworking.show', $space->slug ?? $space->id) }}"
                                wire:navigate
                                class="inline-flex items-center gap-1.5 text-xs sm:text-sm font-bold text-[#1B3800] hover:text-[#4d7c0f] transition-colors group/btn"
                            >
                                Lihat Harga
                                <iconify-icon icon="lucide:arrow-right" width="15" height="15" class="group-hover/btn:translate-x-1 transition-transform"></iconify-icon>
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ================= SECTION 5: CARA BOOKING ================= --}}
    <section id="cara-booking" class="py-[6.5vh] bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="reveal text-center">
                <div class="inline-flex items-center gap-2 text-xs font-bold tracking-wider uppercase text-slate-600">
                    <iconify-icon icon="lucide:clipboard-check" width="16" height="16"></iconify-icon>
                    <span>CARA BOOKING</span>
                </div>
                <h2 class="mt-2 text-[clamp(1.375rem,3.4vh,2.25rem)] font-extrabold text-[#1A3C0E]">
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

            <div class="mt-[4.2vh] grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">
                @foreach ($steps as $idx => $step)
                    <div
                        class="reveal p-4 sm:p-5 rounded-2xl border border-[#C3E69A] bg-white hover:shadow-md hover:-translate-y-1 transition-all duration-300"
                        data-delay="{{ $idx * 100 }}"
                    >
                        <div class="flex items-center gap-3">
                            <span class="w-7 h-7 shrink-0 rounded-full bg-[#94E214] text-white font-bold text-xs sm:text-sm flex items-center justify-center">
                                {{ $step['num'] }}
                            </span>
                            <h3 class="font-bold text-slate-900 text-sm sm:text-base">{{ $step['title'] }}</h3>
                        </div>
                        <p class="mt-2.5 text-xs sm:text-[13px] text-slate-600 leading-relaxed">
                            {{ $step['desc'] }}
                        </p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ================= SECTION 6: KATA MEMBER KAMI ================= --}}
    <section class="py-[4.5vh] pb-[6.5vh] bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <h2 class="reveal text-[clamp(1.375rem,3vh,1.875rem)] font-extrabold text-[#1A3C0E]">
                Kata Member Kami
            </h2>

            <div class="mt-[3.5vh] grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">
                @foreach ($testimonials as $idx => $item)
                    <div
                        class="reveal p-4 sm:p-5 rounded-2xl border border-[#C3E69A] bg-white hover:shadow-md hover:-translate-y-1 transition-all duration-300 flex flex-col justify-between"
                        data-delay="{{ $idx * 100 }}"
                    >
                        <div>
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-9 h-9 rounded-full bg-slate-100 flex items-center justify-center text-slate-600 shrink-0">
                                        <iconify-icon icon="lucide:user" width="16" height="16"></iconify-icon>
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
                                        <iconify-icon icon="material-symbols:star" width="14" height="14"></iconify-icon>
                                    @endfor
                                </div>
                            </div>

                            <p class="mt-3.5 text-xs text-slate-700 leading-relaxed">
                                “{{ $item->quote }}”
                            </p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ================= SECTION 7: CTA BANNER ================= --}}
    <section class="py-[4vh] pb-[7.5vh] bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="reveal rounded-3xl bg-[#1A3C0E] px-6 py-[4.5vh] sm:px-10 sm:py-[5.5vh] flex flex-col lg:flex-row lg:items-center justify-between gap-6 sm:gap-8 shadow-xl">
                <div class="max-w-2xl">
                    <h2 class="text-[clamp(1.375rem,3.3vh,2.2rem)] font-extrabold text-white leading-tight">
                        Temukan Ruang, Ciptakan Banyak Kemungkinan.
                    </h2>
                    <p class="mt-2.5 text-[clamp(0.8125rem,1.65vh,0.975rem)] text-slate-200/90 leading-relaxed">
                        Dari menyelesaikan pekerjaan hingga berbagi ide bersama, hadirkan pengalaman yang lebih nyaman dan menyenangkan di Pangrango Space.
                    </p>
                </div>

                <a
                    href="{{ url('/booking') }}"
                    class="inline-flex items-center justify-center gap-2 self-start lg:self-end px-7 py-[1.4vh] min-h-[2.75rem] rounded-full bg-[#94E214] hover:bg-[#83CA10] text-[#1A3C0E] font-bold text-sm sm:text-base shadow-lg transition-all hover:scale-105 active:scale-95 shrink-0"
                >
                    Booking Sekarang
                    <iconify-icon icon="lucide:arrow-right" width="16" height="16"></iconify-icon>
                </a>
            </div>
        </div>
    </section>

@endsection