@extends('layouts.app')

@section('title', 'FAQ — Pangrango Space')

@push('styles')
<style>
    html.faq-jump-pending body { opacity: 0 !important; }
</style>
<script>
    if (window.location.hash === '#kontak') {
        if ('scrollRestoration' in history) history.scrollRestoration = 'manual';
        document.documentElement.classList.add('faq-jump-pending');
    }
</script>
@endpush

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

    $quickKeywords = ['jam', 'booking', 'kursi', 'reward', 'parkir'];
@endphp

@push('styles')
<style>
    .font-body {
        font-family: "Inter", ui-sans-serif, system-ui, sans-serif;
    }

    @keyframes faqReveal {
        from { opacity: 0; transform: translate3d(0, 8px, 0); }
        to { opacity: 1; transform: translate3d(0, 0, 0); }
    }

    .faq-animate {
        animation: faqReveal 0.28s cubic-bezier(0.22, 1, 0.36, 1) both;
    }
</style>
@endpush

@section('content')
    <div
        x-data="{
            tab: 'umum',
            tabLabel: 'Umum',
            query: '',
            openId: 'umum-0',
            contactUrl: @js(route('faq.contact.store')),
            contactLoading: false,
            contactSent: @js((bool) session('contact_success')),
            contactSuccessMsg: @js((string) session('contact_success', '')),
            contactErrorMsg: @js((string) (session('contact_error') ?: ($errors->any() ? $errors->first() : ''))),
            copiedField: '',
            async sendContact(formEl) {
                if (this.contactLoading) return;
                this.contactLoading = true;
                this.contactSent = false;
                this.contactSuccessMsg = '';
                this.contactErrorMsg = '';

                try {
                    const formData = new FormData(formEl);
                    const token = formData.get('_token') || document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
                    const response = await fetch(this.contactUrl, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': String(token),
                        },
                        body: formData,
                    });

                    const payload = await response.json().catch(() => ({}));
                    if (!response.ok || !payload.ok) {
                        const firstValidationError = payload.errors ? Object.values(payload.errors).flat()[0] : null;
                        this.contactErrorMsg = firstValidationError || payload.message || 'Gagal mengirim email. Silakan periksa isian Anda dan coba lagi.';
                        return;
                    }

                    this.contactSent = true;
                    this.contactSuccessMsg = payload.message || 'Terima kasih! Pesan Anda berhasil dikirim ke tim Pangrango Space.';
                    formEl.reset();
                } catch (e) {
                    this.contactErrorMsg = 'Terjadi gangguan jaringan saat mengirim pesan. Silakan coba beberapa saat lagi.';
                } finally {
                    this.contactLoading = false;
                }
            },
            get isSearching() { return this.query.trim().length > 0; },
            matches(cat, search) {
                const q = this.query.trim().toLowerCase();
                return q.length > 0 ? search.includes(q) : cat === this.tab;
            },
            get visibleCount() {
                const q = this.query.trim().toLowerCase();
                return Array.from(this.$refs.faqList?.querySelectorAll('[data-category]') || [])
                    .filter((el) => q.length > 0 ? el.dataset.search.includes(q) : el.dataset.category === this.tab)
                    .length;
            },
            pickKeyword(kw) {
                this.query = this.query.trim().toLowerCase() === kw ? '' : kw;
                this.openId = null;
            },
            copyText(field, value) {
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(value);
                }
                this.copiedField = field;
                setTimeout(() => {
                    if (this.copiedField === field) this.copiedField = '';
                }, 2000);
            }
        }"
    >
    {{-- ================= SECTION 1: HERO BANNER & SEARCH ================= --}}
    <section class="relative py-16 sm:py-20 overflow-hidden bg-[#1B3800]">
        <div class="absolute inset-0 overflow-hidden" data-parallax="0.12">
            <img
                src="{{ asset('images/share.jpg') }}"
                alt="FAQ Pangrango Space"
                class="w-full h-full object-cover scale-105 opacity-45 pg-ken-burns"
            >
            <div class="absolute inset-0 bg-gradient-to-b from-[#1B3800]/75 via-[#1B3800]/55 to-[#1B3800]/75"></div>
        </div>

        <div class="relative z-10 max-w-4xl mx-auto px-4 sm:px-6 text-center">
            <h1 class="pg-hero-item font-sans text-3xl sm:text-5xl font-extrabold text-white tracking-tight" style="animation-delay: 0ms;">
                FAQ
            </h1>
            <p class="pg-hero-item mt-2 font-body text-sm sm:text-base text-slate-100/95" style="animation-delay: 70ms;">
                Ada pertanyaan? Kami siap membantu.
            </p>

            {{-- Form Search FAQ --}}
            <form @submit.prevent class="pg-hero-item mt-7 flex flex-col sm:flex-row items-center justify-center gap-3 max-w-xl mx-auto" style="animation-delay: 140ms;">
                <div class="relative w-full">
                    <span class="absolute inset-y-0 left-4 flex items-center text-slate-400 pointer-events-none">
                        <iconify-icon icon="lucide:search" width="16" height="16"></iconify-icon>
                    </span>

                    <input
                        x-model="query"
                        type="text"
                        placeholder="Informasi apa yang Anda cari?"
                        aria-label="Cari pertanyaan FAQ"
                        class="w-full pl-11 pr-9 py-2.5 rounded-full bg-white font-body text-xs sm:text-sm text-[#333333] placeholder:text-slate-400 shadow-md focus:outline-none focus:ring-2 focus:ring-[#94DD22] transition-shadow"
                    >

                    <button
                        x-cloak
                        x-show="isSearching"
                        @click="query = ''"
                        type="button"
                        aria-label="Hapus kata kunci"
                        class="absolute inset-y-0 right-3.5 flex items-center text-slate-400 hover:text-[#1B3800] cursor-pointer"
                    >
                        <iconify-icon icon="lucide:x" width="16" height="16"></iconify-icon>
                    </button>
                </div>

                <button
                    type="submit"
                    class="w-full sm:w-auto px-7 py-2.5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans font-bold text-xs sm:text-sm shadow-md transition-all hover:scale-105 active:scale-95 shrink-0 cursor-pointer"
                >
                    Cari
                </button>
            </form>

            {{-- Kata Kunci Populer --}}
            <div class="pg-hero-item mt-4 flex flex-wrap items-center justify-center gap-1.5 text-[11px]" style="animation-delay: 200ms;">
                <span class="text-white/75 font-body mr-1">Populer:</span>
                @foreach ($quickKeywords as $kw)
                    <button
                        type="button"
                        @click="pickKeyword(@js($kw))"
                        :class="query.trim().toLowerCase() === @js($kw)
                            ? 'bg-[#94DD22] text-[#1B3800] border-[#94DD22] font-bold'
                            : 'bg-white/10 text-white/90 border-white/20 hover:bg-white/20'"
                        class="px-3 py-1 rounded-full border transition-colors cursor-pointer"
                    >
                        {{ $kw }}
                    </button>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ================= SECTION 2: KATEGORI & ACCORDION FAQ ================= --}}
    <section class="bg-white pt-10 pb-14 sm:pt-12 sm:pb-16" x-init="$watch('tab', () => $nextTick(() => window.refreshPangrangoReveals && window.refreshPangrangoReveals())); $watch('query', () => $nextTick(() => window.refreshPangrangoReveals && window.refreshPangrangoReveals()))">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">

            {{-- Tab Kategori --}}
            <div class="reveal flex flex-wrap items-center justify-center gap-2.5 sm:gap-4" role="tablist">
                @foreach ($faqCategories as $slug => $category)
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="tab === @js($slug) && !isSearching"
                        @click="tab = @js($slug); tabLabel = @js($category['label']); query = ''; openId = @js($slug . '-0')"
                        :class="tab === @js($slug) && !isSearching
                            ? 'bg-[#1B3800] text-white border-[#1B3800] shadow-xs'
                            : 'bg-[#F4F6EE]/80 text-[#1B3800] border-[#C3E69A]/60 hover:bg-[#D7F59E]/55'"
                        class="px-5 py-2 rounded-full border text-xs sm:text-sm font-bold transition-all duration-200 cursor-pointer"
                    >
                        {{ $category['label'] }}
                    </button>
                @endforeach
            </div>

            {{-- Judul Kategori Aktif / Hasil Pencarian --}}
            <div class="reveal mt-10 flex items-center justify-between gap-4 pb-3 border-b border-slate-200/80" data-delay="60">
                <div>
                    <h2
                        x-text="isSearching ? `Hasil pencarian &quot;${query.trim()}&quot;` : tabLabel"
                        class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800]"
                    >
                        Umum
                    </h2>
                    <p class="mt-0.5 font-body text-xs text-slate-500" x-text="`Menampilkan ${visibleCount} pertanyaan`"></p>
                </div>

                <button
                    x-cloak
                    x-show="isSearching"
                    @click="query = ''"
                    type="button"
                    class="px-3.5 py-1.5 rounded-full bg-[#F4F6EE] hover:bg-[#D7F59E]/70 text-xs font-bold text-[#1B3800] transition-colors cursor-pointer shrink-0"
                >
                    Reset Pencarian
                </button>
            </div>

            {{-- Daftar Accordion Pertanyaan --}}
            <div x-ref="faqList" class="mt-5 space-y-3">
                @foreach ($faqCategories as $slug => $category)
                    @foreach ($category['items'] as $idx => $item)
                        @php $itemKey = $slug . '-' . $idx; @endphp
                        <div
                            x-show="matches(@js($slug), @js(\Illuminate\Support\Str::lower($item['q'] . ' ' . $item['a'])))"
                            :class="openId === @js($itemKey)
                                ? 'border-[#C3E69A] bg-[#F8FAF4]/90 shadow-2xs'
                                : 'border-slate-200/90 bg-white hover:border-slate-300'"
                            class="reveal faq-animate rounded-2xl border transition-colors duration-200"
                            data-delay="{{ ($idx % 4) * 60 }}"
                            data-category="{{ $slug }}"
                            data-search="{{ \Illuminate\Support\Str::lower($item['q'] . ' ' . $item['a']) }}"
                        >
                            <button
                                type="button"
                                @click="openId = openId === @js($itemKey) ? null : @js($itemKey)"
                                :aria-expanded="openId === @js($itemKey)"
                                class="w-full px-5 py-4 flex items-center justify-between gap-4 text-left group cursor-pointer"
                            >
                                <span class="font-sans text-sm sm:text-[15px] font-bold text-[#1B3800] group-hover:text-[#3d6b00] transition-colors leading-snug">
                                    {{ $item['q'] }}
                                </span>
                                <span
                                    :class="openId === @js($itemKey)
                                        ? 'bg-[#1B3800] text-[#94DD22] rotate-180'
                                        : 'bg-[#F4F6EE] text-[#1B3800] group-hover:bg-[#D7F59E]/70'"
                                    class="w-7 h-7 rounded-full inline-flex items-center justify-center shrink-0 transition-all duration-250"
                                >
                                    <iconify-icon icon="lucide:chevron-down" width="15" height="15" class="block"></iconify-icon>
                                </span>
                            </button>

                            <div
                                :class="openId === @js($itemKey) ? 'grid-rows-[1fr] opacity-100' : 'grid-rows-[0fr] opacity-0'"
                                class="grid transition-all duration-250 ease-out"
                            >
                                <div class="overflow-hidden">
                                    <div class="px-5 pb-5 pt-0.5">
                                        <div class="pl-3.5 border-l-2 border-[#94DD22] font-body text-xs sm:text-sm text-slate-600 leading-[1.75]">
                                            {{ $item['a'] }}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                @endforeach
            </div>

            {{-- Empty State Pencarian FAQ --}}
            <div x-cloak x-show="visibleCount === 0" x-transition class="mt-8 py-10 px-6 rounded-2xl border border-dashed border-[#C3E69A] bg-[#F8FAF4] text-center">
                <span class="w-10 h-10 mx-auto rounded-2xl bg-[#D7F59E]/70 text-[#1B3800] flex items-center justify-center mb-3">
                    <iconify-icon icon="lucide:search-x" width="20" height="20"></iconify-icon>
                </span>
                <p class="font-sans text-base font-bold text-[#1B3800]">
                    Pertanyaan tidak ditemukan
                </p>
                <p class="mt-1 font-body text-xs sm:text-sm text-slate-600">
                    Coba kata kunci lain seperti <span class="font-semibold">booking</span>, <span class="font-semibold">kursi</span>, <span class="font-semibold">reward</span>, atau hubungi kami di bawah.
                </p>
            </div>

        </div>
    </section>

    {{-- ================= SECTION 3: KONTAK & KIRIM PESAN ================= --}}
    <section id="kontak" class="scroll-mt-24 bg-white pb-20 pt-4">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">

            <div class="reveal">
                <h2 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800]">
                    Mari ngobrol, atau mampir langsung
                </h2>
                <p class="mt-2 font-body text-xs sm:text-sm text-slate-600 max-w-lg leading-relaxed">
                    Kami di kaki Gunung Pangrango, Bogor. Hubungi kami untuk booking grup, acara, atau sekadar tanya.
                </p>
            </div>

            <div class="mt-7 grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">

                {{-- Kolom Kiri: Kartu Informasi & Peta --}}
                <div class="reveal lg:col-span-5 rounded-3xl bg-[#F4F6EE]/85 border border-[#C3E69A]/50 p-6 sm:p-7 flex flex-col justify-between transition-shadow duration-300 hover:shadow-sm">
                    <div>
                        <h3 class="font-sans text-lg sm:text-xl font-extrabold text-[#1B3800]">
                            Informasi
                        </h3>

                        <ul class="mt-5 space-y-4 font-body text-xs text-slate-600">
                            {{-- Alamat --}}
                            <li class="group flex items-start gap-3">
                                <span class="pg-icon-pop w-8 h-8 rounded-xl bg-white border border-slate-200/80 text-[#1B3800] flex items-center justify-center shrink-0 mt-0.5">
                                    <iconify-icon icon="lucide:map-pin" width="15" height="15"></iconify-icon>
                                </span>
                                <div>
                                    <span class="block font-sans font-bold text-[#1B3800]">Alamat</span>
                                    <p class="mt-0.5 leading-relaxed">
                                        Graha Kartika Pratama Blok F2 Nomor 11 Kelurahan Bojong Baru Kecamatan Bojong Gede Kabupaten Bogor Jawa Barat
                                    </p>
                                </div>
                            </li>

                            {{-- Telepon --}}
                            <li class="group flex items-start gap-3">
                                <span class="pg-icon-pop w-8 h-8 rounded-xl bg-white border border-slate-200/80 text-[#1B3800] flex items-center justify-center shrink-0 mt-0.5">
                                    <iconify-icon icon="lucide:phone" width="15" height="15"></iconify-icon>
                                </span>
                                <div class="flex-1 min-w-0">
                                    <span class="block font-sans font-bold text-[#1B3800]">Telepon</span>
                                    <div class="mt-0.5 flex items-center justify-between gap-2">
                                        <a href="tel:089518829438" class="hover:text-[#1B3800] hover:underline">
                                            0895-1882-9438
                                        </a>
                                        <button
                                            type="button"
                                            @click="copyText('phone', '0895-1882-9438')"
                                            class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-white border border-slate-200 hover:border-[#94DD22] text-[10px] font-bold text-[#1B3800] cursor-pointer transition-colors"
                                        >
                                            <iconify-icon :icon="copiedField === 'phone' ? 'lucide:check' : 'lucide:copy'" width="11" height="11"></iconify-icon>
                                            <span x-text="copiedField === 'phone' ? 'Tersalin' : 'Salin'"></span>
                                        </button>
                                    </div>
                                </div>
                            </li>

                            {{-- Email --}}
                            <li class="group flex items-start gap-3">
                                <span class="pg-icon-pop w-8 h-8 rounded-xl bg-white border border-slate-200/80 text-[#1B3800] flex items-center justify-center shrink-0 mt-0.5">
                                    <iconify-icon icon="lucide:mail" width="15" height="15"></iconify-icon>
                                </span>
                                <div class="flex-1 min-w-0">
                                    <span class="block font-sans font-bold text-[#1B3800]">Email</span>
                                    <div class="mt-0.5 flex items-center justify-between gap-2">
                                        <a href="mailto:PangrangoSpace@gmail.com" class="underline hover:text-[#1B3800] truncate">
                                            PangrangoSpace@gmail.com
                                        </a>
                                        <button
                                            type="button"
                                            @click="copyText('email', 'PangrangoSpace@gmail.com')"
                                            class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-white border border-slate-200 hover:border-[#94DD22] text-[10px] font-bold text-[#1B3800] shrink-0 cursor-pointer transition-colors"
                                        >
                                            <iconify-icon :icon="copiedField === 'email' ? 'lucide:check' : 'lucide:copy'" width="11" height="11"></iconify-icon>
                                            <span x-text="copiedField === 'email' ? 'Tersalin' : 'Salin'"></span>
                                        </button>
                                    </div>
                                </div>
                            </li>

                            {{-- Jam Operasional --}}
                            <li class="group flex items-start gap-3">
                                <span class="pg-icon-pop w-8 h-8 rounded-xl bg-white border border-slate-200/80 text-[#1B3800] flex items-center justify-center shrink-0 mt-0.5">
                                    <iconify-icon icon="lucide:clock" width="15" height="15"></iconify-icon>
                                </span>
                                <div class="w-full">
                                    <span class="block font-sans font-bold text-[#1B3800]">Jam Operasional</span>
                                    <div class="mt-0.5 flex items-center justify-between text-xs">
                                        <span>Senin – Minggu</span>
                                        <span class="font-semibold text-[#1B3800]">08.00 – 21.00 WIB</span>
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
                <div class="reveal lg:col-span-7 rounded-3xl bg-[#F4F6EE]/85 border border-[#C3E69A]/50 p-6 sm:p-7 flex flex-col justify-between transition-shadow duration-300 hover:shadow-sm" data-delay="80">
                    <div>
                        <h3 class="font-sans text-lg sm:text-xl font-extrabold text-[#1B3800]">
                            Kirim pesan
                        </h3>

                        <form
                            action="{{ route('faq.contact.store') }}"
                            method="POST"
                            @submit.prevent="sendContact($el)"
                            class="mt-5 space-y-4"
                        >
                            @csrf
                            <input type="text" name="website" value="" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">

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
                                        minlength="2"
                                        maxlength="120"
                                        value="{{ old('name') }}"
                                        placeholder="Nama Lengkap"
                                        class="w-full px-4 py-2.5 rounded-xl bg-white border border-slate-200 font-body text-xs text-[#333333] placeholder:text-slate-400 focus:outline-none focus:border-[#94DD22] focus:ring-2 focus:ring-[#94DD22]/25 transition-all"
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
                                        maxlength="255"
                                        value="{{ old('email') }}"
                                        placeholder="emailanda@gmail.com"
                                        class="w-full px-4 py-2.5 rounded-xl bg-white border border-slate-200 font-body text-xs text-[#333333] placeholder:text-slate-400 focus:outline-none focus:border-[#94DD22] focus:ring-2 focus:ring-[#94DD22]/25 transition-all"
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
                                    minlength="3"
                                    maxlength="150"
                                    value="{{ old('subject') }}"
                                    placeholder="Misal : Booking event space"
                                    class="w-full px-4 py-2.5 rounded-xl bg-white border border-slate-200 font-body text-xs text-[#333333] placeholder:text-slate-400 focus:outline-none focus:border-[#94DD22] focus:ring-2 focus:ring-[#94DD22]/25 transition-all"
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
                                    minlength="5"
                                    maxlength="3000"
                                    placeholder="Ceritakan kebutuhanmu...."
                                    class="w-full px-4 py-3 rounded-2xl bg-white border border-slate-200 font-body text-xs text-[#333333] placeholder:text-slate-400 focus:outline-none focus:border-[#94DD22] focus:ring-2 focus:ring-[#94DD22]/25 resize-none transition-all"
                                >{{ old('message') }}</textarea>
                            </div>

                            {{-- Tombol Submit --}}
                            <button
                                type="submit"
                                :disabled="contactLoading"
                                class="group w-full py-3 px-6 rounded-full bg-[#1B3800] hover:bg-[#274f02] disabled:opacity-55 disabled:cursor-not-allowed text-white font-sans font-bold text-xs sm:text-sm flex items-center justify-center gap-2 shadow-sm transition-all duration-200 active:scale-[0.98] cursor-pointer"
                            >
                                <span x-text="contactLoading ? 'Mengirim pesan...' : 'Kirim pesan'">Kirim pesan</span>
                                <iconify-icon x-show="!contactLoading" icon="lucide:send" width="16" height="16" class="transition-transform duration-250 group-hover:translate-x-1 group-hover:-translate-y-0.5"></iconify-icon>
                            </button>

                            {{-- Notifikasi Error --}}
                            <div
                                x-cloak
                                x-show="contactErrorMsg !== ''"
                                x-transition
                                class="p-3.5 rounded-xl border border-red-200 bg-red-50 text-xs font-body font-semibold text-red-700 flex items-center gap-2"
                            >
                                <iconify-icon icon="lucide:alert-circle" width="16" height="16" class="text-red-600 shrink-0"></iconify-icon>
                                <span x-text="contactErrorMsg"></span>
                            </div>

                            {{-- Notifikasi Sukses --}}
                            <div
                                x-cloak
                                x-show="contactSent && contactSuccessMsg !== ''"
                                x-transition
                                class="p-3.5 rounded-xl border border-[#C3E69A] bg-white text-xs font-body font-semibold text-[#1B3800] flex items-center gap-2"
                            >
                                <iconify-icon icon="lucide:check-circle-2" width="16" height="16" class="text-emerald-600 shrink-0"></iconify-icon>
                                <span x-text="contactSuccessMsg"></span>
                            </div>
                        </form>
                    </div>
                </div>

            </div>
        </div>
    </section>
    </div>

    <script>
        (() => {
            if (window.location.hash !== '#kontak') return;

            let revealed = false;
            const jumpAndReveal = () => {
                const target = document.getElementById('kontak');
                if (target) {
                    target.querySelectorAll('.reveal').forEach((el) => el.classList.add('is-visible'));
                    const top = target.getBoundingClientRect().top + window.scrollY - 88;
                    window.scrollTo({ top: Math.max(0, top), behavior: 'instant' });
                }
                if (!revealed) {
                    revealed = true;
                    document.documentElement.classList.remove('faq-jump-pending');
                }
            };

            const finish = () => {
                requestAnimationFrame(() => {
                    jumpAndReveal();
                    setTimeout(jumpAndReveal, 60);
                });
            };

            if (document.readyState === 'complete') {
                finish();
            } else {
                window.addEventListener('load', finish, { once: true });
                setTimeout(finish, 350);
            }
        })();
    </script>
@endsection
