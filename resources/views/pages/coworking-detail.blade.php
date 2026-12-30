@extends('layouts.app')

@php
    $allSpaces = [
        1 => (object) [
            'id' => 'chill-corner',
            'db_id' => 1,
            'name' => 'Chill Corner',
            'type_label' => 'Shared Space',
            'price' => 40000,
            'unit' => 'jam',
            'pax' => '1–4 Orang',
            'image' => asset('images/chill.jpg'),
            'description' => 'Ruang coworking bergaya lounge dengan sofa empuk, meja santai, dan pencahayaan hangat. Dilengkapi area duduk yang nyaman serta suasana tenang, cocok untuk bekerja, mengerjakan tugas, berdiskusi, maupun bersantai sambil menikmati kopi.',
            'facilities' => [
                ['icon' => 'lucide:wifi', 'label' => 'Wifi berkecepatan tinggi'],
                ['icon' => 'lucide:plug', 'label' => 'Stop kontak'],
                ['icon' => 'lucide:armchair', 'label' => 'Sofa dan tempat duduk yang nyaman'],
                ['icon' => 'lucide:tv', 'label' => 'Layar Display'],
                ['icon' => 'lucide:wind', 'label' => 'Air conditioning'],
                ['icon' => 'lucide:coffee', 'label' => 'Akses menu cafe'],
            ],
        ],
        2 => (object) [
            'id' => 'shared-spot',
            'db_id' => 2,
            'name' => 'Shared Spot',
            'type_label' => 'Shared Space',
            'price' => 50000,
            'unit' => 'jam',
            'pax' => '1 Orang',
            'image' => asset('images/share.jpg'),
            'description' => 'Area kerja terbuka (hot desking) dengan meja luas dan pencahayaan alami yang terang. Ideal bagi pekerja remote, freelancer, atau mahasiswa yang membutuhkan fokus tinggi dan suasana kerja yang produktif.',
            'facilities' => [
                ['icon' => 'lucide:wifi', 'label' => 'Wifi berkecepatan tinggi'],
                ['icon' => 'lucide:plug', 'label' => 'Stop kontak tiap meja'],
                ['icon' => 'lucide:armchair', 'label' => 'Meja & kursi kerja ergonomis'],
                ['icon' => 'lucide:lamp-desk', 'label' => 'Lampu meja pribadi'],
                ['icon' => 'lucide:wind', 'label' => 'Air conditioning'],
                ['icon' => 'lucide:coffee', 'label' => 'Akses menu cafe'],
            ],
        ],
        3 => (object) [
            'id' => 'private-space',
            'db_id' => 3,
            'name' => 'Private Space',
            'type_label' => 'Private Space',
            'price' => 200000,
            'unit' => 'jam',
            'pax' => '6–10 Orang',
            'image' => asset('images/private.jpg'),
            'description' => 'Ruangan tertutup dan kedap suara yang dirancang khusus untuk rapat tim, presentasi klien, kelas kecil, atau acara privat tanpa terganggu keramaian area kafe.',
            'facilities' => [
                ['icon' => 'lucide:wifi', 'label' => 'Wifi dedicated 100 Mbps'],
                ['icon' => 'lucide:lock', 'label' => 'Ruang tertutup & kedap suara'],
                ['icon' => 'lucide:tv', 'label' => 'Smart TV & HDMI Presentasi'],
                ['icon' => 'lucide:presentation', 'label' => 'Whiteboard & spidol'],
                ['icon' => 'lucide:wind', 'label' => 'Air conditioning'],
                ['icon' => 'lucide:coffee', 'label' => 'Gratis air mineral & akses cafe'],
            ],
        ],
    ];

    $spaceId = (int) ($id ?? 1);
    $space = $space ?? ($allSpaces[$spaceId] ?? $allSpaces[1]);
    $spaceTypeLabel = $space->type_label
        ?? (($space->type ?? '') === 'private' || str_contains(strtolower((string) ($space->name ?? '')), 'private')
            ? 'Private Space'
            : 'Shared Space');

    $bookingUrl = route('guest.order.space', $space->id);
    if (auth()->check()) {
        $dashboardRoute = auth()->user()->dashboardRouteName();
        $bookingUrl = $dashboardRoute === 'dashboard'
            ? route('customer.spaces.detail', $space->db_id ?? $space->id)
            : route($dashboardRoute);
    }

    // Bonus Menu (ambil dari DB jika ada, fallback ke 2 menu default)
    $bonusMenus = $bonusMenus ?? [];
    if (empty($bonusMenus) && !empty($space->db_id)) {
        try {
            $dbBonuses = \App\Models\BonusRuangan::query()
                ->with('menu')
                ->where('id_ruangan', $space->db_id)
                ->get();

            if ($dbBonuses->isNotEmpty()) {
                $bonusMenus = $dbBonuses->map(function ($b): array {
                    $m = $b->menu;
                    $img = $m && filled($m->foto_menu)
                        ? (\Illuminate\Support\Str::startsWith($m->foto_menu, ['http://', 'https://', '/']) ? $m->foto_menu : asset($m->foto_menu))
                        : asset('images/latte.jpg');

                    return [
                        'name'  => $m?->nama_menu ?? 'Minuman Kafe Pilihan',
                        'qty'   => max(1, (int) ($b->jumlah ?? 1)) . 'x',
                        'image' => $img,
                    ];
                })->all();
            }
        } catch (\Throwable $e) {
            // fallback ke default di bawah
        }
    }

    if (empty($bonusMenus)) {
        $bonusMenus = [
            ['name' => 'Es Kopi Susu Gula Aren', 'qty' => '1x', 'image' => asset('images/latte.jpg')],
            ['name' => 'Butter Croissant',       'qty' => '1x', 'image' => asset('images/oricroissant.jpg')],
        ];
    }

    // Rekomendasi Ruangan Lainnya (ambil dari DB, kecualikan ruangan yang sedang dibuka)
    $otherSpaces = $otherSpaces ?? [];
    if (empty($otherSpaces)) {
        try {
            $currentDbId = $space->db_id ?? null;
            $dbOthers = \App\Models\Ruangan::query()
                ->where('status_aktif', true)
                ->where('status_persetujuan', 'disetujui')
                ->when($currentDbId, fn ($q) => $q->where('id_ruangan', '!=', $currentDbId))
                ->with(['tarif' => fn ($q) => $q->whereNull('berlaku_sampai')])
                ->orderBy('id_ruangan')
                ->take(3)
                ->get();

            $otherSpaces = $dbOthers->map(function (\App\Models\Ruangan $r): object {
                $perJam = $r->tarif->firstWhere('nama_paket', 'per_jam') ?? $r->tarif->first();
                $img = filled($r->foto_ruangan)
                    ? (\Illuminate\Support\Str::startsWith($r->foto_ruangan, ['http://', 'https://', '/']) ? $r->foto_ruangan : asset($r->foto_ruangan))
                    : asset($r->jenis_ruangan === 'private' ? 'images/private.jpg' : 'images/share.jpg');

                return (object) [
                    'slug'        => $r->slug,
                    'name'        => $r->nama_ruangan,
                    'type_badge'  => $r->jenis_ruangan === 'private' ? 'Private Room' : 'Shared Workspace',
                    'description' => $r->deskripsi ?? '',
                    'price'       => $perJam ? (int) $perJam->harga_tarif : 0,
                    'image'       => $img,
                ];
            })->all();
        } catch (\Throwable $e) {
            $otherSpaces = [];
        }
    }
@endphp

@section('title', $space->name . ' — Coworking Pangrango Space')

@push('styles')
<style>
    .font-body {
        font-family: "Inter", ui-sans-serif, system-ui, sans-serif;
    }
</style>
@endpush

@section('content')
    <section class="bg-white pt-8 pb-20 sm:pt-10 sm:pb-24">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            {{-- Breadcrumb --}}
            <nav aria-label="Breadcrumb" class="mb-6 flex items-center gap-2 font-body text-xs text-slate-500">
                <a href="{{ route('home') }}" wire:navigate class="hover:text-[#1B3800] transition-colors">Beranda</a>
                <span>/</span>
                <a href="{{ route('coworking') }}" wire:navigate class="hover:text-[#1B3800] transition-colors">Space</a>
                <span>/</span>
                <span class="font-semibold text-[#1B3800]">Detail Space</span>
            </nav>

            {{-- ================= HERO: FOTO RUANGAN + TENTANG RUANG & KAPASITAS + PESAN SEKARANG ================= --}}
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-center">

                {{-- Kiri: Foto Ruangan --}}
                <div class="lg:col-span-6 pg-hero-item" style="animation-delay: 0ms;">
                    <div class="rounded-3xl border border-[#C3E69A] bg-white p-2.5 sm:p-3 shadow-xs">
                        <div class="relative overflow-hidden rounded-2xl bg-slate-100 aspect-[16/10] group">
                            <img
                                src="{{ $space->image }}"
                                alt="{{ $space->name }}"
                                class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700"
                            >
                        </div>
                    </div>
                </div>

                {{-- Kanan: Tipe, Judul, Deskripsi, Kapasitas, Harga & CTA Pesan Sekarang --}}
                <div class="lg:col-span-6 space-y-5 pg-hero-item" style="animation-delay: 80ms;">
                    <div>
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#D7F59E] text-[#1B3800] font-sans text-[11px] font-bold">
                            <iconify-icon icon="lucide:shapes" width="13" height="13"></iconify-icon>
                            <span>Tipe: {{ $spaceTypeLabel }}</span>
                        </span>

                        <h1 class="mt-3 font-sans text-3xl sm:text-4xl font-extrabold text-[#1B3800] tracking-tight">
                            {{ $space->name }}
                        </h1>

                        <div class="mt-3.5">
                            <h2 class="font-sans text-xs font-extrabold text-[#1B3800]">Tentang Ruang</h2>
                            <p class="mt-1.5 font-body text-sm text-slate-600 leading-[1.7]">
                                {{ $space->description }}
                            </p>
                        </div>
                    </div>

                    {{-- Kapasitas & Harga Sewa --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div class="rounded-2xl border border-slate-200/90 bg-[#F8FAF4] px-4 py-3.5 flex items-center gap-3.5">
                            <span class="w-10 h-10 rounded-xl bg-[#D7F59E]/80 text-[#1B3800] flex items-center justify-center shrink-0">
                                <iconify-icon icon="lucide:users" width="19" height="19"></iconify-icon>
                            </span>
                            <div>
                                <span class="block font-body text-[11px] text-slate-500">Kapasitas</span>
                                <span class="font-sans text-base font-extrabold text-[#1B3800]">{{ $space->pax }}</span>
                            </div>
                        </div>

                        <div class="rounded-2xl border border-slate-200/90 bg-[#F8FAF4] px-4 py-3.5 flex items-center gap-3.5">
                            <span class="w-10 h-10 rounded-xl bg-[#D7F59E]/80 text-[#1B3800] flex items-center justify-center shrink-0">
                                <iconify-icon icon="lucide:banknote" width="19" height="19"></iconify-icon>
                            </span>
                            <div>
                                <span class="block font-body text-[11px] text-slate-500">Harga Sewa</span>
                                <span class="font-sans text-base font-extrabold text-[#1B3800]">
                                    Rp{{ number_format((int) $space->price, 0, ',', '.') }} / {{ $space->unit ?? 'jam' }}
                                </span>
                            </div>
                        </div>
                    </div>

                    {{-- Tombol Pesan Sekarang --}}
                    <div class="pt-1">
                        <a
                            href="{{ $bookingUrl }}"
                            class="group w-full py-3.5 px-8 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans font-extrabold text-sm inline-flex items-center justify-center gap-2.5 shadow-sm hover:shadow-md transition-all hover:scale-[1.01] active:scale-95"
                        >
                            <span>Pesan Sekarang</span>
                            <iconify-icon icon="lucide:arrow-right" width="17" height="17" class="group-hover:translate-x-1 transition-transform"></iconify-icon>
                        </a>
                    </div>
                </div>
            </div>

            {{-- ================= SECTION: BONUS MENU ================= --}}
            <div class="mt-12 reveal">
                <h2 class="font-sans text-xl sm:text-2xl font-extrabold text-[#1B3800] tracking-tight">
                    Bonus Menu
                </h2>

                <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    @foreach ($bonusMenus as $bonusIdx => $bonus)
                        <div class="reveal pg-compact-card rounded-2xl border border-slate-200 bg-white px-4 py-3.5 flex items-center justify-between gap-4 hover:border-[#C3E69A] hover:shadow-xs transition-all" data-delay="{{ $bonusIdx * 80 }}">
                            <div class="flex items-center gap-3.5 min-w-0">
                                <img
                                    src="{{ $bonus['image'] }}"
                                    alt="{{ $bonus['name'] }}"
                                    class="w-11 h-11 rounded-xl object-cover bg-[#F4F6EE] shrink-0"
                                >
                                <span class="font-sans text-sm sm:text-base font-bold text-[#1B3800] truncate">
                                    {{ $bonus['name'] }}
                                </span>
                            </div>
                            <span class="px-3 py-1 rounded-lg bg-[#E2F4C7] text-[#1B3800] font-sans text-xs font-extrabold shrink-0">
                                {{ $bonus['qty'] }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- ================= SECTION: FASILITAS RUANG ================= --}}
            <div class="mt-12 reveal" data-delay="60">
                <h2 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">
                    Fasilitas ruang
                </h2>

                <div class="mt-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach ($space->facilities as $facIdx => $facility)
                        <div class="reveal group rounded-2xl border border-slate-300/90 bg-white px-5 py-4 flex items-center gap-3.5 hover:border-[#94DD22] hover:bg-[#F8FAF4] transition-all duration-200" data-delay="{{ ($facIdx % 3) * 80 }}">
                            <span class="pg-icon-pop w-10 h-10 rounded-xl bg-[#94DD22]/15 text-[#75b812] group-hover:bg-[#1B3800] group-hover:text-[#94DD22] flex items-center justify-center shrink-0 transition-colors">
                                <iconify-icon icon="{{ $facility['icon'] }}" width="22" height="22"></iconify-icon>
                            </span>
                            <span class="font-body text-sm font-medium text-[#333333] leading-snug">
                                {{ $facility['label'] }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- ================= SECTION: DENAH KURSI (SHARED SPACE) ================= --}}
            @if (!empty($seatZones))
                <div class="mt-12 reveal" data-delay="80">
                    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
                        <div>
                            <h2 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">
                                Denah Kursi
                            </h2>
                            <p class="mt-1 font-body text-xs sm:text-sm text-slate-500">
                                Tata letak kursi per zona meja pada ruangan ini. Pilih kursi saat proses pemesanan.
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-3 text-xs font-body text-slate-600 shrink-0">
                            <span class="inline-flex items-center gap-1.5">
                                <span class="w-3.5 h-3.5 rounded bg-[#E2F4C7] border border-[#C3E69A]"></span>
                                Aktif / Tersedia
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <span class="w-3.5 h-3.5 rounded bg-slate-200 border border-slate-300"></span>
                                Tidak Aktif
                            </span>
                        </div>
                    </div>

                    <div class="mt-5 grid grid-cols-1 md:grid-cols-2 gap-4">
                        @foreach ($seatZones as $zoneIdx => $zone)
                            <div class="reveal rounded-2xl border border-slate-200 bg-[#F8FAF4] p-4 sm:p-5 text-center space-y-3" data-delay="{{ ($zoneIdx % 2) * 80 }}">
                                <div>
                                    <p class="font-sans text-xs font-extrabold tracking-wider uppercase text-[#1B3800]">
                                        {{ $zone['title'] }}
                                    </p>
                                    @if (!empty($zone['desk']))
                                        <p class="mt-0.5 font-body text-[11px] text-slate-500">
                                            {{ $zone['desk'] }}
                                        </p>
                                    @endif
                                </div>

                                @if (!empty($zone['top']))
                                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                                        @foreach ($zone['top'] as $seat)
                                            <div class="px-2.5 py-2 rounded-xl border text-xs font-sans font-bold {{ !empty($seat['booked']) ? 'bg-slate-200 border-slate-300 text-slate-500 line-through' : 'bg-[#E2F4C7] border-[#C3E69A] text-[#1B3800]' }}">
                                                {{ $seat['code'] }}
                                            </div>
                                        @endforeach
                                    </div>
                                @endif

                                <div class="rounded-xl bg-white border border-dashed border-[#C3E69A] py-2 text-[10px] font-sans font-bold uppercase tracking-wider text-slate-400">
                                    Meja Kerja
                                </div>

                                @if (!empty($zone['bottom']))
                                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                                        @foreach ($zone['bottom'] as $seat)
                                            <div class="px-2.5 py-2 rounded-xl border text-xs font-sans font-bold {{ !empty($seat['booked']) ? 'bg-slate-200 border-slate-300 text-slate-500 line-through' : 'bg-[#E2F4C7] border-[#C3E69A] text-[#1B3800]' }}">
                                                {{ $seat['code'] }}
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- ================= SECTION: REKOMENDASI RUANGAN LAINNYA ================= --}}
            @if (count($otherSpaces) > 0)
                <div class="mt-14 pt-10 border-t border-slate-200 reveal" data-delay="100">
                    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                        <div>
                            <h2 class="font-sans text-xl sm:text-2xl font-extrabold text-[#1B3800] tracking-tight">
                                Rekomendasi Ruangan Lainnya
                            </h2>
                            <p class="mt-1 font-body text-xs sm:text-sm text-slate-500">
                                Pilihan ruang kerja nyaman lain yang sesuai dengan kebutuhan fokus atau kolaborasi tim Anda.
                            </p>
                        </div>

                        <a
                            href="{{ route('coworking') }}"
                            wire:navigate
                            class="inline-flex items-center gap-1.5 font-sans text-xs sm:text-sm font-bold text-[#1B3800] hover:text-[#5b8e09] transition-colors group shrink-0"
                        >
                            <span>Lihat Semua Ruangan</span>
                            <iconify-icon icon="lucide:arrow-right" width="16" height="16" class="group-hover:translate-x-1 transition-transform"></iconify-icon>
                        </a>
                    </div>

                    <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                        @foreach ($otherSpaces as $recIdx => $rec)
                            <a
                                href="{{ route('coworking.show', $rec->slug) }}"
                                wire:navigate
                                class="reveal group rounded-3xl border border-slate-200 hover:border-[#94DD22] bg-white overflow-hidden shadow-xs hover:shadow-lg transition-all duration-300 flex flex-col justify-between"
                                data-delay="{{ $recIdx * 90 }}"
                            >
                                <div>
                                    <div class="relative h-48 overflow-hidden bg-slate-100">
                                        <img
                                            src="{{ $rec->image }}"
                                            alt="{{ $rec->name }}"
                                            class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                                        >
                                        <span class="absolute bottom-3 left-3 px-3 py-1 rounded-full bg-white/95 text-[#1B3800] font-sans text-[11px] font-bold shadow-xs">
                                            {{ $rec->type_badge }}
                                        </span>
                                    </div>

                                    <div class="p-5 pb-2">
                                        <h3 class="font-sans text-base sm:text-lg font-extrabold text-[#1B3800]">
                                            {{ $rec->name }}
                                        </h3>
                                        <p class="mt-1.5 font-body text-xs text-slate-600 leading-relaxed line-clamp-2">
                                            {{ $rec->description }}
                                        </p>
                                    </div>
                                </div>

                                <div class="px-5 pb-5 pt-2 flex items-center justify-between">
                                    <span class="font-sans text-base font-extrabold text-[#1B3800]">
                                        Rp{{ number_format((int) $rec->price, 0, ',', '.') }}<span class="font-body text-[11px] font-normal text-slate-500">/jam</span>
                                    </span>
                                    <span class="inline-flex items-center gap-1 font-sans text-xs font-bold text-[#1B3800] group-hover:text-[#5b8e09]">
                                        <span>Detail</span>
                                        <iconify-icon icon="lucide:arrow-right" width="14" height="14" class="group-hover:translate-x-1 transition-transform"></iconify-icon>
                                    </span>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif

        </div>
    </section>
@endsection
