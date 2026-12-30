@extends('layouts.app')

@section('title', 'Syarat & Ketentuan — Pangrango Space')

@php
    $sections = [
        [
            'id' => 'ketentuan-umum',
            'number' => '01',
            'title' => 'Ketentuan Umum',
            'intro' => 'Dengan melakukan pemesanan ruangan atau menggunakan area coworking di Pangrango Space, pengguna dianggap telah membaca, memahami, dan menyetujui seluruh syarat dan ketentuan yang berlaku.',
            'items' => [
                'Layanan coworking space ditujukan untuk aktivitas kerja, belajar, rapat bisnis, maupun diskusi kreatif yang legal dan tidak mengganggu kenyamanan pengunjung lain.',
                'Pengguna wajib menjaga ketertiban, kebersihan, serta mematuhi arahan staf Pangrango Space selama berada di lokasi.',
                'Pangrango Space berhak memperbarui ketentuan ini sewaktu-waktu dengan pemberitahuan melalui situs resmi.',
            ],
        ],
        [
            'id' => 'reservasi-pembayaran',
            'number' => '02',
            'title' => 'Reservasi & Pembayaran',
            'intro' => null,
            'items' => [
                'Pemesanan ruangan (Shared Workspace, maupun Private Room) dilakukan melalui website resmi Pangrango Space dengan memilih tanggal, jam mulai, dan durasi sewa.',
                'Reservasi dinyatakan terkonfirmasi setelah pembayaran lunas diverifikasi oleh sistem.',
                'Jumlah peserta yang hadir tidak boleh melebihi kapasitas maksimal ruangan yang tertera pada halaman detail ruangan.',
                'Perpanjangan waktu penggunaan ruangan (overtime) dilakukan melalui pembuatan transaksi booking baru. Perpanjangan bergantung pada ketersediaan jadwal dan dikenakan tarif per jam sesuai kategori ruangan.',
            ],
        ],
        [
            'id' => 'pembatalan-reschedule',
            'number' => '03',
            'title' => 'Pembatalan & Reschedule',
            'intro' => null,
            'items' => [
                'Perubahan jadwal (reschedule) dapat diajukan maksimal <strong class="text-[#1B3800]">24 jam sebelum waktu mulai booking</strong> tanpa biaya tambahan, menyesuaikan ketersediaan ruangan.',
                'Pembatalan yang dilakukan kurang dari 24 jam sebelum jadwal mulai atau ketidakhadiran (no-show) tidak dapat dikembalikan (non-refundable).',
                'Pengembalian dana untuk pembatalan yang memenuhi syarat diproses maksimal 3–5 hari kerja ke metode pembayaran asal.',
                'Pengembalian dana untuk pembatalan yang memenuhi syarat akan dikenakan potongan pajak sesuai dengan ketentuan dan tarif pajak yang berlaku. Besaran potongan pajak akan diperhitungkan dari total dana yang dikembalikan kepada pelanggan.',
                'Perubahan jadwal booking hanya dapat dilakukan maksimal 2 kali untuk setiap transaksi booking. Perubahan jadwal bergantung pada ketersediaan ruangan dan waktu yang dipilih.',
            ],
        ],
        [
            'id' => 'jam-operasional',
            'number' => '04',
            'title' => 'Jam Operasional & Akses',
            'intro' => null,
            'items' => [
                'Jam operasional Pangrango Space adalah setiap hari pukul <strong class="text-[#1B3800]">08.00 – 21.00 WIB</strong>.',
                'Pengguna diharapkan melakukan check-in di meja resepsionis maksimal 15 menit sebelum jadwal booking dengan menunjukkan bukti reservasi pada Dashboard Pengguna.',
                'Keterlambatan check-in tidak menambah durasi sewa di luar jam akhir yang telah dipesan.',
            ],
        ],
        [
            'id' => 'penggunaan-fasilitas',
            'number' => '05',
            'title' => 'Penggunaan Fasilitas & Etika',
            'intro' => null,
            'items' => [
                'Fasilitas WiFi berkecepatan tinggi, stop kontak, AC, layar display, dan perlengkapan rapat disediakan untuk digunakan secara wajar dan bertanggung jawab.',
                'Dilarang merokok, menggunakan rokok elektrik (vape), atau membawa minuman beralkohol di seluruh area ruangan kerja tertutup.',
                'Tidak diperkenankan membawa makanan dan minuman dari luar ke area coworking maupun cafe Pangrango Space.',
                'Harap menjaga volume suara saat melakukan panggilan daring di area bersama (Shared Workspace &amp; Lounge Area) dengan menggunakan earphone.',
            ],
        ],
        [
            'id' => 'keamanan-tanggung-jawab',
            'number' => '06',
            'title' => 'Keamanan & Tanggung Jawab',
            'intro' => null,
            'items' => [
                'Barang berharga pribadi sepenuhnya menjadi tanggung jawab pemilik; pastikan tidak meninggalkan perangkat elektronik tanpa pengawasan.',
                'Segala kerusakan fasilitas, perangkat elektronik, atau properti Pangrango Space akibat kelalaian pengguna menjadi tanggung jawab pihak pemesan sesuai nilai perbaikan.',
                'Area publik Pangrango Space dilengkapi kamera pengawas (CCTV) 24 jam demi menjaga keamanan dan kenyamanan seluruh pengunjung.',
            ],
        ],
    ];
@endphp

@section('content')
    <section
        x-data="{
            activeId: 'ketentuan-umum',
            sectionIds: @js(array_column($sections, 'id')),
            scrollToSection(id) {
                this.activeId = id;
                const el = document.getElementById(id);
                if (el) {
                    el.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            },
            onScroll() {
                const offset = 140;
                for (let i = this.sectionIds.length - 1; i >= 0; i--) {
                    const el = document.getElementById(this.sectionIds[i]);
                    if (el && el.getBoundingClientRect().top <= offset) {
                        this.activeId = this.sectionIds[i];
                        return;
                    }
                }
                this.activeId = this.sectionIds[0];
            }
        }"
        @scroll.window.throttle.100ms="onScroll()"
        class="bg-[#FBFCF9] py-8 sm:py-12"
    >
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">

            {{-- ================= HEADER ================= --}}
            <div class="max-w-2xl">
                <a
                    href="{{ route('faq') }}"
                    class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans text-xs font-extrabold transition-all shadow-2xs"
                >
                    <iconify-icon icon="lucide:arrow-left" width="14" height="14" class="block"></iconify-icon>
                    <span>Kembali</span>
                </a>

                <h1 class="mt-4 font-sans text-2xl sm:text-3xl lg:text-[34px] font-extrabold text-[#1B3800] tracking-tight leading-tight">
                    Syarat &amp; Ketentuan Coworking Space
                </h1>
                <p class="mt-2 font-body text-xs sm:text-sm text-slate-600 leading-relaxed">
                    Ketentuan penggunaan ruang kerja, reservasi, fasilitas, serta etika bersama untuk menjaga kenyamanan dan produktivitas seluruh pengunjung Pangrango Space.
                </p>
            </div>

            {{-- ================= 2 KOLOM: DAFTAR ISI (KIRI) + KONTEN PASAL (KANAN) ================= --}}
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-start">

                {{-- KOLOM KIRI: DAFTAR ISI + KARTU KONTAK (STICKY) --}}
                <aside class="lg:col-span-4 xl:col-span-3 lg:sticky lg:top-24 space-y-5">

                    {{-- Card Daftar Isi --}}
                    <div class="reveal rounded-3xl border border-slate-200/90 bg-white p-5 shadow-2xs">
                        <h2 class="font-sans text-sm font-extrabold text-[#1B3800] pb-3 border-b border-slate-200/80">
                            Daftar Isi
                        </h2>

                        <nav aria-label="Daftar Isi Syarat dan Ketentuan" class="mt-3 space-y-1">
                            @foreach ($sections as $sec)
                                <a
                                    href="#{{ $sec['id'] }}"
                                    @click.prevent="scrollToSection(@js($sec['id']))"
                                    :class="activeId === @js($sec['id'])
                                        ? 'bg-[#F4F6EE] text-[#1B3800] font-bold'
                                        : 'text-slate-600 hover:bg-[#F4F6EE]/60 hover:text-[#1B3800] font-medium'"
                                    class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl font-sans text-xs transition-colors"
                                >
                                    <span class="font-mono text-[11px] opacity-75 shrink-0">{{ $sec['number'] }}</span>
                                    <span class="truncate">{{ $sec['title'] }}</span>
                                </a>
                            @endforeach
                        </nav>
                    </div>

                    {{-- Card Butuh Penjelasan? --}}
                    <div class="reveal rounded-3xl bg-[#1B3800] p-5 text-white shadow-sm space-y-4" data-delay="80">
                        <div class="flex items-center gap-3">
                            <span class="w-10 h-10 rounded-full bg-[#94DD22] text-[#1B3800] inline-flex items-center justify-center shrink-0">
                                <iconify-icon icon="lucide:headset" width="18" height="18" class="block"></iconify-icon>
                            </span>
                            <div class="min-w-0">
                                <h3 class="font-sans text-sm font-extrabold text-white">Butuh Penjelasan?</h3>
                                <p class="font-body text-[11px] text-slate-200/90 mt-0.5">Tim resepsionis kami siap membantu.</p>
                            </div>
                        </div>

                        <a
                            href="{{ route('faq') }}#kontak"
                            class="w-full py-2.5 px-4 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans text-xs font-extrabold inline-flex items-center justify-center gap-2 transition-colors shadow-2xs"
                        >
                            <iconify-icon icon="lucide:mail" width="14" height="14" class="block"></iconify-icon>
                            <span>Hubungi Tim Kami</span>
                        </a>
                    </div>
                </aside>

                {{-- KOLOM KANAN: 6 KARTU SYARAT & KETENTUAN --}}
                <div class="lg:col-span-8 xl:col-span-9 space-y-5">
                    @foreach ($sections as $secIdx => $sec)
                        <article
                            id="{{ $sec['id'] }}"
                            class="reveal scroll-mt-24 rounded-3xl border border-slate-200/90 bg-white p-6 sm:p-8 shadow-2xs space-y-4"
                            data-delay="{{ ($secIdx % 3) * 70 }}"
                        >
                            <div class="flex items-center gap-3.5">
                                <span class="w-8 h-8 rounded-full bg-[#1B3800] text-[#94DD22] font-sans text-xs font-extrabold inline-flex items-center justify-center shrink-0">
                                    {{ $sec['number'] }}
                                </span>
                                <h2 class="font-sans text-base sm:text-lg font-extrabold text-[#1B3800] tracking-tight">
                                    {{ $sec['title'] }}
                                </h2>
                            </div>

                            @if (!empty($sec['intro']))
                                <p class="font-body text-xs sm:text-sm text-slate-600 leading-relaxed">
                                    {{ $sec['intro'] }}
                                </p>
                            @endif

                            <ul class="space-y-3 font-body text-xs sm:text-sm text-slate-600 leading-relaxed">
                                @foreach ($sec['items'] as $item)
                                    <li class="flex items-start gap-2.5">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#83CA10] mt-2 shrink-0"></span>
                                        <span>{!! $item !!}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </article>
                    @endforeach
                </div>
            </div>
        </div>
    </section>
@endsection
