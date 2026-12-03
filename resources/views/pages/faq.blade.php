@extends('layouts.app')

@section('title', 'FAQ — Pangrango Space')

@php
    // =========================================================================
    // DATA FALLBACK DUMMY FAQ (Nantinya bisa dikirim dari Controller / Database)
    // Disesuaikan dengan Flow & ERD Pangrango Space
    // =========================================================================
    $faqCategories = $faqCategories ?? [
        'umum' => [
            'label' => 'Umum',
            'items' => [
                [
                    'q' => 'Kapan jam operasional Pangrango Space?',
                    'a' => 'Pangrango Space buka setiap hari (Senin – Minggu) mulai pukul 08.00 hingga 21.00 WIB. Kamu dapat memesan slot ruangan per jam sesuai jadwal operasional yang tersedia.',
                ],
                [
                    'q' => 'Apakah saya bisa melihat daftar ruang dan menu tanpa harus login terlebih dahulu?',
                    'a' => 'Bisa! Pengunjung bebas menjelajahi halaman Beranda, detail ruang Coworking, serta daftar dan varian Menu Cafe tanpa login. Namun, saat ingin melakukan pemesanan (Checkout/Booking), kamu perlu mendaftar dan masuk terlebih dahulu ke akun pelanggan.',
                ],
                [
                    'q' => 'Ruang coworking apa saja yang tersedia dan berapa kapasitasnya?',
                    'a' => 'Tersedia tiga pilihan ruang: Chill Corner (area lounge santai, 1–4 Pax, Rp 40.000/jam), Shared Spot (meja kerja individu hot desking, 1 Pax, Rp 50.000/jam), dan Private Space (ruang rapat tertutup kedap suara, 6–10 Pax, Rp 200.000/jam).',
                ],
                [
                    'q' => 'Bagaimana cara memilih jam dan tempat duduk saat booking ruangan?',
                    'a' => 'Pada halaman detail ruangan, pilih tanggal kunjungan lalu centang slot jam secara berurutan (slot abu-abu bertanda reserved menandakan sudah dipesan). Setelah itu, pilih kursi yang masih berwarna hijau muda pada denah Meja Zona A–D.',
                ],
            ],
        ],
        'paket-keanggotaan' => [
            'label' => 'Paket Keanggotaan',
            'items' => [
                [
                    'q' => 'Bagaimana cara mendaftar menjadi anggota (member) Pangrango Space?',
                    'a' => 'Klik tombol Daftar di pojok kanan atas, isi Nama Lengkap, Email aktif, Nomor HP, dan Password, lalu klik Daftar Sekarang. Setelah akun berhasil dibuat, silakan masuk melalui halaman Login untuk mengakses Dashboard Pelanggan.',
                ],
                [
                    'q' => 'Keuntungan apa saja yang didapat setelah memiliki akun anggota?',
                    'a' => 'Anggota dapat melakukan pemesanan ruang coworking beserta paket F&B secara online, memantau riwayat booking dan status kursi di Dashboard Pelanggan, serta mengumpulkan dan menukarkan Reward Point setiap kali bertransaksi.',
                ],
                [
                    'q' => 'Apakah saya bisa memesan makanan/minuman sekaligus saat booking ruang kerja?',
                    'a' => 'Ya! Di formulir pemesanan ruang terdapat opsi Paket F&B (seperti Fresh Focus Combo, Lunch Break Fuel, atau Butterscotch Sea Salt Latte) yang langsung terhitung ke dalam total tagihan agar siap disajikan saat kamu tiba.',
                ],
                [
                    'q' => 'Apakah pemesanan acara komunitas atau grup besar memerlukan akun?',
                    'a' => 'Untuk booking reguler hingga 10 orang di Private Space bisa langsung melalui akun member. Untuk kebutuhan event space atau workshop skala lebih besar, kamu bisa menghubungi kami lewat form Kirim Pesan di bawah atau WhatsApp 0895-1882-9438.',
                ],
            ],
        ],
        'fasilitas' => [
            'label' => 'Fasilitas',
            'items' => [
                [
                    'q' => 'Fasilitas apa saja yang disediakan di setiap ruangan coworking?',
                    'a' => 'Semua ruang dilengkapi Wi-Fi berkecepatan tinggi, AC, stop kontak, dan akses Menu Cafe. Khusus Chill Corner tersedia sofa santai dan layar display; Shared Spot memiliki meja ergonomis & lampu baca pribadi; sedangkan Private Space dilengkapi ruang kedap suara, Smart TV HDMI, dan whiteboard.',
                ],
                [
                    'q' => 'Apakah tersedia pilihan ukuran dan penyajian untuk menu minuman di Cafe?',
                    'a' => 'Ya, pada halaman Detail Menu kamu dapat memilih opsi penyajian Dingin (Iced) atau Panas (Hot) untuk kopi/minuman tertentu, serta memilih ukuran Reguler atau Large dengan harga yang menyesuaikan secara otomatis.',
                ],
                [
                    'q' => 'Apakah tersedia area parkir dan mushola di lokasi?',
                    'a' => 'Ya, lokasi kami di Graha Kartika Pratama Blok F2 No. 11, Bojong Gede, Bogor menyediakan area parkir kendaraan roda dua maupun roda empat serta fasilitas ibadah yang bersih dan nyaman.',
                ],
            ],
        ],
        'pembayaran' => [
            'label' => 'Pembayaran',
            'items' => [
                [
                    'q' => 'Berapa lama batas waktu pembayaran setelah saya memilih slot jam dan kursi?',
                    'a' => 'Setelah kamu menekan tombol Pesan Sekarang, slot jam dan kursi pada denah akan ditahan sementara selama 15 menit. Jika pembayaran belum diselesaikan dalam 15 menit, slot otomatis terbuka kembali untuk pengunjung lain.',
                ],
                [
                    'q' => 'Apakah harga ruang dan menu yang tertera sudah termasuk pajak?',
                    'a' => 'Ya, seluruh harga sewa ruang per jam maupun harga menu makanan dan minuman yang tampil di halaman detail sudah termasuk pajak tanpa biaya tersembunyi.',
                ],
                [
                    'q' => 'Bisakah saya menggunakan Reward Point saat checkout pembayaran?',
                    'a' => 'Tentu! Pada tahap checkout di akun pelanggan, kamu dapat menukarkan saldo Reward Point yang terkumpul dari transaksi sebelumnya untuk mendapatkan potongan harga.',
                ],
                [
                    'q' => 'Bagaimana cara mengecek status pembayaran atau kode check-in booking saya?',
                    'a' => 'Setelah pembayaran terkonfirmasi, kode booking dan detail jadwal (tanggal, jam, zona kursi, serta paket F&B) dapat dilihat langsung di Dashboard Pelanggan dan cukup ditunjukkan saat tiba di kasir.',
                ],
            ],
        ],
    ];
@endphp

@push('styles')
<style>
    .font-body {
        font-family: "Inter", ui-sans-serif, system-ui, sans-serif;
    }

    @keyframes faqReveal {
        from { opacity: 0; transform: translateY(8px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .faq-animate {
        animation: faqReveal 0.3s cubic-bezier(0.22, 1, 0.36, 1) forwards;
    }
</style>
@endpush

@section('content')
    {{-- ================= SECTION 1: HERO BANNER & SEARCH ================= --}}
    <section class="relative py-16 sm:py-20 overflow-hidden bg-[#1B3800]">
        <div class="absolute inset-0">
            <img
                src="{{ asset('images/share.jpg') }}"
                alt="FAQ Pangrango Space"
                class="w-full h-full object-cover blur-[2px] scale-105 opacity-45"
            >
            <div class="absolute inset-0 bg-gradient-to-b from-[#1B3800]/75 via-[#1B3800]/65 to-[#1B3800]/80"></div>
        </div>

        <div class="relative z-10 max-w-4xl mx-auto px-4 sm:px-6 text-center animate-fade-up">
            <h1 class="font-sans text-3xl sm:text-5xl font-extrabold text-white tracking-tight">
                FAQ
            </h1>
            <p class="mt-2 font-body text-sm sm:text-base text-slate-100/95">
                Ada pertanyaan? Kami siap membantu.
            </p>

            {{-- Form Search FAQ --}}
            <form id="faq-search-form" class="mt-7 flex flex-col sm:flex-row items-center justify-center gap-3 max-w-xl mx-auto">
                <div class="relative w-full">
                    <span class="absolute inset-y-0 left-4 flex items-center text-slate-400 pointer-events-none">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <circle cx="11" cy="11" r="8"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.3-4.3"/>
                        </svg>
                    </span>

                    <input
                        id="faq-search-input"
                        type="text"
                        placeholder="Informasi apa yang Anda cari?"
                        aria-label="Cari pertanyaan FAQ"
                        class="w-full pl-11 pr-9 py-2.5 rounded-full bg-white font-body text-xs sm:text-sm text-[#333333] placeholder:text-slate-400 shadow-md focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                    >

                    <button
                        id="faq-search-clear"
                        type="button"
                        aria-label="Hapus kata kunci"
                        class="hidden absolute inset-y-0 right-3.5 items-center text-slate-400 hover:text-[#1B3800] cursor-pointer"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <button
                    type="submit"
                    class="w-full sm:w-auto px-7 py-2.5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans font-bold text-xs sm:text-sm shadow-md transition-all hover:scale-105 active:scale-95 shrink-0 cursor-pointer"
                >
                    Cari
                </button>
            </form>
        </div>
    </section>

    {{-- ================= SECTION 2: KATEGORI & ACCORDION FAQ ================= --}}
    <section class="bg-white pt-10 pb-14 sm:pt-12 sm:pb-16">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">

            {{-- Tab Kategori --}}
            <div id="faq-tabs" class="flex flex-wrap items-center justify-center gap-3 sm:gap-10" role="tablist">
                @foreach ($faqCategories as $slug => $category)
                    @php $isFirst = $loop->first; @endphp
                    <button
                        type="button"
                        role="tab"
                        data-tab="{{ $slug }}"
                        data-label="{{ $category['label'] }}"
                        aria-selected="{{ $isFirst ? 'true' : 'false' }}"
                        class="faq-tab-btn px-5 py-2 rounded-xl text-xs sm:text-sm transition-all duration-200 cursor-pointer {{ $isFirst ? 'bg-slate-100 text-[#1B3800] font-bold shadow-2xs' : 'bg-transparent text-[#333333] font-semibold hover:bg-slate-100/70 hover:text-[#1B3800]' }}"
                    >
                        {{ $category['label'] }}
                    </button>
                @endforeach
            </div>

            {{-- Judul Kategori Aktif / Hasil Pencarian --}}
            <div class="mt-10 flex items-center justify-between gap-4">
                <h2 id="faq-active-heading" class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800]">
                    Umum
                </h2>
                <button
                    id="faq-reset-search"
                    type="button"
                    class="hidden text-xs font-bold text-[#1B3800] underline hover:text-[#5b8e09] cursor-pointer"
                >
                    Reset Pencarian
                </button>
            </div>

            {{-- Daftar Accordion Pertanyaan --}}
            <div id="faq-list" class="mt-4 divide-y divide-slate-300 border-b border-slate-300">
                @foreach ($faqCategories as $slug => $category)
                    @foreach ($category['items'] as $idx => $item)
                        <div
                            class="faq-item py-5 {{ $slug === 'umum' ? 'faq-animate' : 'hidden' }}"
                            data-category="{{ $slug }}"
                            data-search="{{ \Illuminate\Support\Str::lower($item['q'] . ' ' . $item['a']) }}"
                        >
                            <button
                                type="button"
                                aria-expanded="false"
                                class="faq-question-btn w-full flex items-center justify-between gap-4 text-left group cursor-pointer"
                            >
                                <span class="font-sans text-sm sm:text-[15px] font-semibold text-[#1B3800] group-hover:text-[#5b8e09] transition-colors leading-snug">
                                    {{ $item['q'] }}
                                </span>
                                <svg class="faq-chevron w-4 h-4 text-[#1B3800] shrink-0 transition-transform duration-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/>
                                </svg>
                            </button>

                            <div class="faq-answer hidden mt-3 pr-6 font-body text-xs sm:text-sm text-[#333333] leading-[1.6]">
                                {{ $item['a'] }}
                            </div>
                        </div>
                    @endforeach
                @endforeach
            </div>

            {{-- Empty State Pencarian FAQ --}}
            <div id="faq-empty" class="hidden mt-8 py-10 px-6 rounded-2xl border border-dashed border-[#C3E69A] bg-lime-50/40 text-center">
                <p class="font-sans text-base font-bold text-[#1B3800]">
                    Pertanyaan tidak ditemukan
                </p>
                <p class="mt-1 font-body text-xs sm:text-sm text-[#333333]">
                    Coba kata kunci lain seperti <span class="font-semibold">booking</span>, <span class="font-semibold">kursi</span>, <span class="font-semibold">reward</span>, atau hubungi kami di bawah.
                </p>
            </div>

        </div>
    </section>

    {{-- ================= SECTION 3: KONTAK & KIRIM PESAN ================= --}}
    <section class="bg-white pb-20 pt-4">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">

            <div class="reveal">
                <h2 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800]">
                    Mari ngobrol, atau mampir langsung
                </h2>
                <p class="mt-2 font-body text-xs sm:text-sm text-[#333333] max-w-lg leading-relaxed">
                    Kami di kaki Gunung Pangrango, Bogor. Hubungi kami untuk booking grup, acara, atau sekadar tanya.
                </p>
            </div>

            <div class="mt-7 grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">

                {{-- Kolom Kiri: Kartu Informasi & Peta --}}
                <div class="reveal lg:col-span-5 rounded-3xl bg-[#F4F5F6] p-6 sm:p-7 flex flex-col justify-between">
                    <div>
                        <h3 class="font-sans text-lg sm:text-xl font-extrabold text-[#1B3800]">
                            Informasi
                        </h3>

                        <ul class="mt-5 space-y-4 font-body text-xs text-[#333333]">
                            {{-- Alamat --}}
                            <li class="flex items-start gap-3">
                                <svg class="w-4 h-4 text-[#1B3800] shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s7-5.686 7-11a7 7 0 1 0-14 0c0 5.314 7 11 7 11z"/>
                                    <circle cx="12" cy="10" r="2.5"/>
                                </svg>
                                <div>
                                    <span class="block font-bold text-[#1B3800]">Alamat</span>
                                    <p class="mt-0.5 leading-relaxed">
                                        Graha Kartika Pratama Blok F2 Nomor 11 Kelurahan Bojong Baru Kecamatan Bojong Gede Kabupaten Bogor Jawa Barat
                                    </p>
                                </div>
                            </li>

                            {{-- Telepon --}}
                            <li class="flex items-start gap-3">
                                <svg class="w-4 h-4 text-[#6da813] shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M22 16.92v3a2 2 0 0 1-2.18 2 19.86 19.86 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6A19.86 19.86 0 0 1 2.12 4.18 2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.12.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.58 2.81.7A2 2 0 0 1 22 16.92z"/>
                                </svg>
                                <div>
                                    <span class="block font-bold text-[#1B3800]">Telepon</span>
                                    <a href="tel:089518829438" class="mt-0.5 inline-block hover:text-[#1B3800] hover:underline">
                                        0895-1882-9438
                                    </a>
                                </div>
                            </li>

                            {{-- Email --}}
                            <li class="flex items-start gap-3">
                                <svg class="w-4 h-4 text-[#94DD22] shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <rect width="20" height="16" x="2" y="4" rx="2"/>
                                    <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>
                                </svg>
                                <div>
                                    <span class="block font-bold text-[#1B3800]">Email</span>
                                    <a href="mailto:PangrangoSpace@gmail.com" class="mt-0.5 inline-block underline hover:text-[#1B3800]">
                                        PangrangoSpace@gmail.com
                                    </a>
                                </div>
                            </li>

                            {{-- Jam Operasional --}}
                            <li class="flex items-start gap-3">
                                <svg class="w-4 h-4 text-[#1B3800] shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <circle cx="12" cy="12" r="9"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l3 2"/>
                                </svg>
                                <div class="w-full">
                                    <span class="block font-bold text-[#1B3800]">Jam Operasional</span>
                                    <div class="mt-1 flex items-center justify-between text-xs">
                                        <span>Senin - Minggu</span>
                                        <span class="font-semibold text-[#1B3800]">08.00 - 21.00</span>
                                    </div>
                                </div>
                            </li>
                        </ul>
                    </div>

                    {{-- Peta Lokasi Interaktif --}}
                    <div class="mt-5 rounded-2xl overflow-hidden border border-slate-200 bg-white">
                        <iframe
                            title="Lokasi Pangrango Space"
                            src="https://maps.google.com/maps?q=Graha%20Kartika%20Pratama%20Bojong%20Gede%20Bogor&t=&z=15&ie=UTF8&iwloc=&output=embed"
                            class="w-full h-40 border-0"
                            loading="lazy"
                            referrerpolicy="no-referrer-when-downgrade"
                        ></iframe>
                    </div>
                </div>

                {{-- Kolom Kanan: Kartu Form Kirim Pesan --}}
                <div class="reveal lg:col-span-7 rounded-3xl bg-[#F4F5F6] p-6 sm:p-7 flex flex-col justify-between" data-delay="100">
                    <div>
                        <h3 class="font-sans text-lg sm:text-xl font-extrabold text-[#1B3800]">
                            Kirim pesan
                        </h3>

                        <form id="faq-contact-form" class="mt-5 space-y-4">
                            @csrf

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                {{-- Nama --}}
                                <div>
                                    <label for="contact-name" class="block font-body text-xs font-semibold text-[#1B3800] mb-1.5">
                                        Nama
                                    </label>
                                    <input
                                        id="contact-name"
                                        name="name"
                                        type="text"
                                        required
                                        placeholder="Nama Lengkap"
                                        class="w-full px-4 py-2.5 rounded-xl bg-white border border-slate-200 font-body text-xs text-[#333333] placeholder:text-slate-400 focus:outline-none focus:border-[#94DD22] focus:ring-2 focus:ring-[#94DD22]/25"
                                    >
                                </div>

                                {{-- Email --}}
                                <div>
                                    <label for="contact-email" class="block font-body text-xs font-semibold text-[#1B3800] mb-1.5">
                                        Email
                                    </label>
                                    <input
                                        id="contact-email"
                                        name="email"
                                        type="email"
                                        required
                                        placeholder="emailanda@gmail.com"
                                        class="w-full px-4 py-2.5 rounded-xl bg-white border border-slate-200 font-body text-xs text-[#333333] placeholder:text-slate-400 focus:outline-none focus:border-[#94DD22] focus:ring-2 focus:ring-[#94DD22]/25"
                                    >
                                </div>
                            </div>

                            {{-- Subjek --}}
                            <div class="sm:w-1/2 sm:pr-2">
                                <label for="contact-subject" class="block font-body text-xs font-semibold text-[#1B3800] mb-1.5">
                                    Subjek
                                </label>
                                <input
                                    id="contact-subject"
                                    name="subject"
                                    type="text"
                                    required
                                    placeholder="Misal : Booking event space"
                                    class="w-full px-4 py-2.5 rounded-xl bg-white border border-slate-200 font-body text-xs text-[#333333] placeholder:text-slate-400 focus:outline-none focus:border-[#94DD22] focus:ring-2 focus:ring-[#94DD22]/25"
                                >
                            </div>

                            {{-- Pesan --}}
                            <div>
                                <label for="contact-message" class="block font-body text-xs font-semibold text-[#1B3800] mb-1.5">
                                    Pesan
                                </label>
                                <textarea
                                    id="contact-message"
                                    name="message"
                                    rows="5"
                                    required
                                    placeholder="Ceritakan kebutuhanmu...."
                                    class="w-full px-4 py-3 rounded-2xl bg-white border border-slate-200 font-body text-xs text-[#333333] placeholder:text-slate-400 focus:outline-none focus:border-[#94DD22] focus:ring-2 focus:ring-[#94DD22]/25 resize-none"
                                ></textarea>
                            </div>

                            {{-- Tombol Submit --}}
                            <button
                                type="submit"
                                class="w-full py-3 px-6 rounded-full bg-[#1B3800] hover:bg-[#274f02] text-white font-sans font-bold text-xs sm:text-sm flex items-center justify-center gap-2 shadow-md transition-all duration-200 hover:scale-[1.01] active:scale-95 cursor-pointer"
                            >
                                <span>Kirim pesan</span>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m22 2-7 20-4-9-9-4Z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M22 2 11 13"/>
                                </svg>
                            </button>

                            {{-- Notifikasi Sukses Sementara (Frontend Preview) --}}
                            <div
                                id="contact-success-alert"
                                class="hidden p-3.5 rounded-xl border border-[#C3E69A] bg-lime-50 text-xs font-body text-[#1B3800]"
                            >
                                Terima kasih! Pesan Anda telah dicatat dan tim Pangrango Space akan segera menghubungi Anda.
                            </div>
                        </form>
                    </div>
                </div>

            </div>
        </div>
    </section>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const tabBtns = document.querySelectorAll('.faq-tab-btn');
        const faqItems = Array.from(document.querySelectorAll('.faq-item'));
        const activeHeading = document.getElementById('faq-active-heading');
        const searchForm = document.getElementById('faq-search-form');
        const searchInput = document.getElementById('faq-search-input');
        const clearSearchBtn = document.getElementById('faq-search-clear');
        const resetSearchBtn = document.getElementById('faq-reset-search');
        const emptyState = document.getElementById('faq-empty');

        let activeTab = 'umum';
        let activeTabLabel = 'Umum';

        const activeTabClass = ['bg-slate-100', 'text-[#1B3800]', 'font-bold', 'shadow-2xs'];
        const inactiveTabClass = ['bg-transparent', 'text-[#333333]', 'font-semibold', 'hover:bg-slate-100/70', 'hover:text-[#1B3800]'];

        const updateTabStyles = (selectedSlug) => {
            tabBtns.forEach((btn) => {
                const isSelected = btn.dataset.tab === selectedSlug;
                btn.setAttribute('aria-selected', isSelected ? 'true' : 'false');
                if (isSelected) {
                    btn.classList.remove(...inactiveTabClass);
                    btn.classList.add(...activeTabClass);
                } else {
                    btn.classList.remove(...activeTabClass);
                    btn.classList.add(...inactiveTabClass);
                }
            });
        };

        // 1. Filter berdasarkan Tab Kategori atau Kata Kunci Search
        const renderFaq = () => {
            const keyword = (searchInput?.value || '').trim().toLowerCase();
            const isSearching = keyword.length > 0;
            let visibleCount = 0;

            clearSearchBtn?.classList.toggle('hidden', !isSearching);
            clearSearchBtn?.classList.toggle('flex', isSearching);
            resetSearchBtn?.classList.toggle('hidden', !isSearching);

            if (activeHeading) {
                activeHeading.textContent = isSearching
                    ? `Hasil pencarian "${searchInput.value.trim()}"`
                    : activeTabLabel;
            }

            faqItems.forEach((item) => {
                const matchTab = item.dataset.category === activeTab;
                const matchSearch = (item.dataset.search || '').includes(keyword);
                const shouldShow = isSearching ? matchSearch : matchTab;

                if (shouldShow) {
                    item.classList.remove('hidden');
                    item.classList.remove('faq-animate');
                    void item.offsetWidth;
                    item.classList.add('faq-animate');
                    visibleCount++;
                } else {
                    item.classList.add('hidden');
                }
            });

            emptyState?.classList.toggle('hidden', visibleCount > 0);
        };

        // Klik Tab Kategori
        tabBtns.forEach((btn) => {
            btn.addEventListener('click', () => {
                activeTab = btn.dataset.tab || 'umum';
                activeTabLabel = btn.dataset.label || 'Umum';
                if (searchInput) searchInput.value = '';
                updateTabStyles(activeTab);
                renderFaq();
            });
        });

        // Search Live & Submit
        searchInput?.addEventListener('input', renderFaq);
        searchForm?.addEventListener('submit', (e) => {
            e.preventDefault();
            renderFaq();
        });

        const resetSearch = () => {
            if (searchInput) searchInput.value = '';
            renderFaq();
        };

        clearSearchBtn?.addEventListener('click', resetSearch);
        resetSearchBtn?.addEventListener('click', resetSearch);

        // 2. Accordion Buka / Tutup Jawaban
        document.querySelectorAll('.faq-question-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                const item = btn.closest('.faq-item');
                const answer = item?.querySelector('.faq-answer');
                const chevron = btn.querySelector('.faq-chevron');
                if (!answer) return;

                const isOpen = !answer.classList.contains('hidden');

                // Tutup item lain yang sedang terbuka agar rapi
                document.querySelectorAll('.faq-item').forEach((other) => {
                    if (other !== item) {
                        other.querySelector('.faq-answer')?.classList.add('hidden');
                        other.querySelector('.faq-question-btn')?.setAttribute('aria-expanded', 'false');
                        other.querySelector('.faq-chevron')?.classList.remove('rotate-180');
                    }
                });

                answer.classList.toggle('hidden', isOpen);
                btn.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
                chevron?.classList.toggle('rotate-180', !isOpen);
            });
        });

        // 3. Simulasi Kirim Pesan (Frontend Preview sebelum dihubungkan ke Controller Backend)
        const contactForm = document.getElementById('faq-contact-form');
        const contactSuccess = document.getElementById('contact-success-alert');

        contactForm?.addEventListener('submit', (e) => {
            e.preventDefault();
            contactSuccess?.classList.remove('hidden');
            contactForm.reset();
        });
    });
</script>
@endpush