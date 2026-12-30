@extends('layouts.app')

@section('title', 'Scan Barcode Meja — Pangrango Space')

@php
    $resolveUrl = \Illuminate\Support\Facades\Route::has('table.qr.resolve')
        ? route('table.qr.resolve')
        : url('/scan-meja/resolve');

    $scannerConfig = [
        'resolveUrl' => $resolveUrl,
        'orderUrl' => $orderUrl,
        'lockedTable' => $lockedTable,
    ];
@endphp

@section('content')
    <script type="application/json" id="table-qr-scanner-config">@json($scannerConfig)</script>

    <section
        x-data="{
            resolveUrl: '',
            orderUrl: '',
            lockedTable: null,
            manualCode: '',
            cameraActive: false,
            cameraStarting: false,
            cameraError: '',
            submitting: false,
            errorMsg: '',
            successMsg: '',
            showAllCafe: false,
            qrInstance: null,
            init() {
                const el = document.getElementById('table-qr-scanner-config');
                if (el) {
                    const cfg = JSON.parse(el.textContent || '{}');
                    this.resolveUrl = cfg.resolveUrl || '';
                    this.orderUrl = cfg.orderUrl || '';
                    this.lockedTable = cfg.lockedTable || null;
                }
            },
            async startCamera() {
                if (this.cameraActive || this.cameraStarting) return;
                this.cameraError = '';
                this.errorMsg = '';

                if (typeof window.Html5Qrcode === 'undefined') {
                    this.cameraError = 'Modul kamera belum termuat. Silakan gunakan unggah foto QR atau masukkan kode meja secara manual.';
                    return;
                }

                this.cameraStarting = true;
                try {
                    const readerId = 'pangrango-qr-reader';
                    this.qrInstance = new window.Html5Qrcode(readerId);
                    await this.qrInstance.start(
                        { facingMode: 'environment' },
                        { fps: 10, qrbox: { width: 220, height: 220 } },
                        async (decodedText) => {
                            await this.stopCamera();
                            await this.submitCode(decodedText);
                        },
                        () => {}
                    );
                    this.cameraActive = true;
                } catch (err) {
                    this.cameraError = 'Kamera tidak tersedia atau izin kamera ditolak. Anda tetap bisa unggah foto QR atau masukkan kode meja di samping.';
                    this.qrInstance = null;
                    this.cameraActive = false;
                } finally {
                    this.cameraStarting = false;
                }
            },
            async stopCamera() {
                if (!this.qrInstance) {
                    this.cameraActive = false;
                    return;
                }
                try {
                    if (this.cameraActive) {
                        await this.qrInstance.stop();
                    }
                    await this.qrInstance.clear();
                } catch (e) {
                    // Abaikan error saat menghentikan stream kamera
                } finally {
                    this.qrInstance = null;
                    this.cameraActive = false;
                }
            },
            async scanImageFile(event) {
                const file = event?.target?.files?.[0];
                if (!file) return;
                this.cameraError = '';
                this.errorMsg = '';

                if (typeof window.Html5Qrcode === 'undefined') {
                    this.cameraError = 'Pemindai gambar QR belum siap. Silakan ketik kode meja secara manual.';
                    return;
                }

                await this.stopCamera();
                try {
                    const tempScanner = new window.Html5Qrcode('pangrango-qr-file-reader');
                    const decodedText = await tempScanner.scanFile(file, false);
                    tempScanner.clear();
                    await this.submitCode(decodedText);
                } catch (err) {
                    this.errorMsg = 'QR / Barcode tidak terdeteksi pada gambar tersebut. Pastikan gambar jelas atau masukkan kode meja.';
                } finally {
                    event.target.value = '';
                }
            },
            async submitCode(rawText) {
                const code = String(rawText ?? this.manualCode ?? '').trim();
                if (!code || this.submitting) {
                    if (!code) this.errorMsg = 'Masukkan kode meja atau hasil scan QR terlebih dahulu.';
                    return;
                }

                this.submitting = true;
                this.errorMsg = '';
                this.successMsg = '';

                try {
                    const res = await fetch(this.resolveUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || ''
                        },
                        body: JSON.stringify({ code })
                    });
                    const data = await res.json();

                    if (!res.ok || !data.ok) {
                        this.errorMsg = data.message || 'Kode meja tidak valid atau tidak terdaftar.';
                        return;
                    }

                    this.lockedTable = data.table || null;
                    this.successMsg = data.message || 'Meja berhasil dipindai dan dikunci. Mengalihkan ke halaman menu...';

                    if (data.redirect_url) {
                        window.location.href = data.redirect_url;
                    }
                } catch (e) {
                    this.errorMsg = 'Gagal terhubung ke server. Silakan coba lagi.';
                } finally {
                    this.submitting = false;
                }
            }
        }"
        @beforeunload.window="stopCamera()"
        class="bg-[#F4F6EE]/60 pt-10 pb-20 sm:pt-12 sm:pb-24 min-h-[75vh]"
    >
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">

            {{-- ================= HEADER ================= --}}
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 animate-fade-up">
                <div>
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#E2F4C7] text-[#1B3800] text-xs font-bold tracking-wide uppercase">
                        <iconify-icon icon="lucide:qr-code" width="15" height="15"></iconify-icon>
                        <span>Scan Barcode Meja</span>
                    </div>
                    <h1 class="mt-3 font-sans text-3xl sm:text-4xl font-extrabold text-[#1B3800] tracking-tight leading-tight">
                        Pindai QR Meja untuk Mulai Memesan
                    </h1>
                    <p class="mt-2 font-body text-sm text-slate-600 max-w-2xl leading-relaxed">
                        Arahkan kamera ke stiker QR/Barcode di meja Anda. Setelah berhasil dipindai, nomor meja akan
                        <span class="font-semibold text-[#1B3800]">otomatis terkunci</span> agar pesanan menu diantar tepat ke tempat Anda.
                    </p>
                </div>

                <a
                    href="{{ $orderUrl }}"
                    class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-full border border-[#1B3800]/20 bg-white hover:border-[#94DD22] hover:bg-[#F7FAF1] text-[#1B3800] font-sans text-xs font-bold transition-all shrink-0"
                >
                    <iconify-icon icon="lucide:utensils" width="15" height="15"></iconify-icon>
                    <span>Ke Halaman Pesan Menu</span>
                </a>
            </div>

            {{-- ================= BANNER MEJA TERKUNCI AKTIF ================= --}}
            @if ($lockedTable)
                <div class="mt-6 rounded-2xl border-2 border-[#1B3800] bg-[#1B3800] text-white p-5 sm:p-6 shadow-md flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="flex items-start gap-3.5">
                        <span class="w-11 h-11 rounded-xl bg-[#94DD22] text-[#1B3800] flex items-center justify-center shrink-0">
                            <iconify-icon icon="lucide:lock" width="20" height="20"></iconify-icon>
                        </span>
                        <div>
                            <span class="inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider text-[#94DD22]">
                                <iconify-icon icon="lucide:check-circle-2" width="13" height="13"></iconify-icon>
                                Nomor Meja Terkunci di Sesi Ini
                            </span>
                            <p class="mt-1 font-sans text-lg font-extrabold text-white">
                                {{ $lockedTable['label'] }} &middot; {{ $lockedTable['area'] }}
                            </p>
                            <p class="mt-0.5 font-body text-xs text-white/80">
                                Kode <span class="font-mono font-semibold text-[#D7F59E]">{{ $lockedTable['code'] }}</span> sudah dikunci dan tidak dapat diubah di halaman pemesanan.
                            </p>
                        </div>
                    </div>

                    <a
                        href="{{ $orderUrl }}"
                        class="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans text-xs font-extrabold transition-all shrink-0 shadow-xs"
                    >
                        <span>Lanjut Pesan Menu</span>
                        <iconify-icon icon="lucide:arrow-right" width="15" height="15"></iconify-icon>
                    </a>
                </div>
            @endif

            {{-- ================= ALERT ERROR / SUKSES ================= --}}
            <div x-cloak x-show="errorMsg" x-transition class="mt-5 rounded-2xl border border-red-200 bg-red-50 px-4 py-3.5 flex items-start gap-3 text-red-700">
                <iconify-icon icon="lucide:alert-circle" width="18" height="18" class="shrink-0 mt-0.5"></iconify-icon>
                <p x-text="errorMsg" class="font-body text-xs sm:text-sm font-medium"></p>
            </div>

            <div x-cloak x-show="successMsg" x-transition class="mt-5 rounded-2xl border border-[#94DD22] bg-[#E9F9CE] px-4 py-3.5 flex items-start gap-3 text-[#1B3800]">
                <iconify-icon icon="lucide:check-circle-2" width="18" height="18" class="shrink-0 mt-0.5 text-[#5b8e09]"></iconify-icon>
                <p x-text="successMsg" class="font-body text-xs sm:text-sm font-semibold"></p>
            </div>

            {{-- ================= GRID 2 KOLOM: KAMERA & INPUT MANUAL / UJI SCAN ================= --}}
            <div class="mt-7 grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

                {{-- KOLOM KIRI: KAMERA SCANNER --}}
                <div class="reveal lg:col-span-6 rounded-3xl border border-[#C3E69A] bg-white p-6 shadow-xs" data-delay="0">
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5">
                            <span class="w-10 h-10 rounded-xl bg-[#1B3800] text-[#94DD22] flex items-center justify-center shrink-0">
                                <iconify-icon icon="lucide:scan-line" width="20" height="20"></iconify-icon>
                            </span>
                            <div>
                                <h2 class="font-sans text-base font-extrabold text-[#1B3800]">Pemindai Kamera</h2>
                                <p class="font-body text-xs text-slate-500">Dukungan QR Code &amp; Barcode meja</p>
                            </div>
                        </div>

                        <span
                            :class="cameraActive ? 'bg-[#E2F4C7] text-[#1B3800]' : 'bg-slate-100 text-slate-500'"
                            class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold"
                        >
                            <span :class="cameraActive ? 'bg-[#5b8e09] animate-pulse' : 'bg-slate-400'" class="w-2 h-2 rounded-full"></span>
                            <span x-text="cameraActive ? 'Kamera Aktif' : 'Siap Memindai'"></span>
                        </span>
                    </div>

                    {{-- Viewport Kamera --}}
                    <div class="mt-5 relative rounded-2xl border-2 border-dashed border-[#C3E69A] bg-[#F7FAF1] overflow-hidden min-h-[260px] flex flex-col items-center justify-center p-4">
                        <div id="pangrango-qr-reader" class="w-full max-w-sm mx-auto rounded-xl overflow-hidden"></div>
                        <div id="pangrango-qr-file-reader" class="hidden"></div>

                        <div x-show="!cameraActive" class="text-center py-6 px-4">
                            <div class="w-16 h-16 mx-auto rounded-2xl bg-[#1B3800]/10 text-[#1B3800] flex items-center justify-center">
                                <iconify-icon icon="lucide:camera" width="30" height="30"></iconify-icon>
                            </div>
                            <p class="mt-3 font-sans text-sm font-bold text-[#1B3800]">
                                Aktifkan Kamera untuk Scan QR Meja
                            </p>
                            <p class="mt-1 font-body text-xs text-slate-500 max-w-xs mx-auto">
                                Arahkan kamera ke stiker QR di sudut meja Cafe atau kursi Shared Spot.
                            </p>
                        </div>
                    </div>

                    <p x-cloak x-show="cameraError" x-text="cameraError" class="mt-3 font-body text-xs text-amber-700 bg-amber-50 border border-amber-200 rounded-xl px-3.5 py-2.5"></p>

                    {{-- Tombol Kontrol Kamera & Unggah Foto QR --}}
                    <div class="mt-4 flex flex-wrap items-center gap-3">
                        <button
                            x-show="!cameraActive"
                            type="button"
                            @click="startCamera()"
                            :disabled="Boolean(cameraStarting || submitting)"
                            class="flex-1 inline-flex items-center justify-center gap-2 px-5 py-3 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans text-xs sm:text-sm font-extrabold transition-all active:scale-95 disabled:opacity-50 cursor-pointer"
                        >
                            <iconify-icon icon="lucide:camera" width="16" height="16"></iconify-icon>
                            <span x-text="cameraStarting ? 'Membuka Kamera...' : 'Mulai Scan Kamera'"></span>
                        </button>

                        <button
                            x-cloak
                            x-show="cameraActive"
                            type="button"
                            @click="stopCamera()"
                            class="flex-1 inline-flex items-center justify-center gap-2 px-5 py-3 rounded-full bg-red-600 hover:bg-red-700 text-white font-sans text-xs sm:text-sm font-bold transition-all cursor-pointer"
                        >
                            <iconify-icon icon="lucide:video-off" width="16" height="16"></iconify-icon>
                            <span>Hentikan Kamera</span>
                        </button>

                        <label class="inline-flex items-center justify-center gap-2 px-4 py-3 rounded-full border border-slate-300 bg-white hover:border-[#94DD22] text-[#1B3800] font-sans text-xs font-bold transition-all cursor-pointer">
                            <iconify-icon icon="lucide:image-up" width="15" height="15"></iconify-icon>
                            <span>Scan dari Foto</span>
                            <input type="file" accept="image/*" @change="scanImageFile($event)" class="hidden">
                        </label>
                    </div>
                </div>

                {{-- KOLOM KANAN: INPUT KODE & SIMULASI SCAN CEPAT --}}
                <div class="lg:col-span-6 space-y-6">

                    {{-- Form Input Kode / URL QR --}}
                    <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-xs">
                        <div class="flex items-center gap-2.5">
                            <span class="w-10 h-10 rounded-xl bg-[#E2F4C7] text-[#1B3800] flex items-center justify-center shrink-0">
                                <iconify-icon icon="lucide:keyboard" width="20" height="20"></iconify-icon>
                            </span>
                            <div>
                                <h2 class="font-sans text-base font-extrabold text-[#1B3800]">Masukkan Kode Barcode / URL QR</h2>
                                <p class="font-body text-xs text-slate-500">Alternatif cepat jika kamera perangkat tidak tersedia</p>
                            </div>
                        </div>

                        <form @submit.prevent="submitCode(manualCode)" class="mt-4 space-y-3">
                            <div>
                                <label for="table-qr-code-input" class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">
                                    Kode Meja / Kursi atau URL QR
                                </label>
                                <div class="flex flex-col sm:flex-row gap-2.5">
                                    <input
                                        id="table-qr-code-input"
                                        x-model="manualCode"
                                        type="text"
                                        autocomplete="off"
                                        placeholder="Contoh: MEJA-01, A1, atau tempel URL QR"
                                        class="flex-1 px-4 py-2.5 rounded-xl border border-slate-300 bg-[#F8FAF4] font-body text-xs sm:text-sm text-[#1B3800] placeholder:text-slate-400 focus:outline-none focus:bg-white focus:border-[#94DD22] focus:ring-2 focus:ring-[#94DD22]/25"
                                    >
                                    <button
                                        type="submit"
                                        :disabled="Boolean(submitting)"
                                        class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-[#1B3800] hover:bg-[#17361F] text-[#94DD22] font-sans text-xs sm:text-sm font-bold transition-all active:scale-95 disabled:opacity-50 cursor-pointer shrink-0"
                                    >
                                        <iconify-icon icon="lucide:lock" width="15" height="15"></iconify-icon>
                                        <span x-text="submitting ? 'Memverifikasi...' : 'Kunci Meja'"></span>
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>

                    {{-- Simulasi Scan Cepat (Tautan Langsung QR Meja) --}}
                    <div class="reveal rounded-3xl border border-slate-200 bg-white p-6 shadow-xs" data-delay="120">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <h2 class="font-sans text-sm sm:text-base font-extrabold text-[#1B3800]">
                                    Simulasi Scan Meja Cepat
                                </h2>
                                <p class="font-body text-xs text-slate-500 mt-0.5">
                                    Klik kode di bawah untuk langsung memindai &amp; mengunci meja pada sesi Anda.
                                </p>
                            </div>
                        </div>

                        {{-- Area Cafe --}}
                        <div class="mt-4">
                            <div class="flex items-center justify-between mb-2">
                                <span class="font-sans text-[11px] font-bold uppercase tracking-wider text-slate-500">
                                    Area Cafe (MEJA-01 s.d. MEJA-12)
                                </span>
                                <button
                                    type="button"
                                    @click="showAllCafe = !showAllCafe"
                                    class="font-sans text-[11px] font-bold text-[#5b8e09] hover:underline cursor-pointer"
                                    x-text="showAllCafe ? 'Tampilkan Ringkas' : 'Lihat Semua 12 Meja'"
                                ></button>
                            </div>

                            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
                                @foreach ($cafeTables as $idx => $table)
                                    <a
                                        href="{{ $table['scan_url'] }}"
                                        @if ($idx >= 6) x-cloak x-show="showAllCafe" @endif
                                        class="group flex items-center justify-between gap-2 px-3.5 py-2.5 rounded-xl border border-slate-200 hover:border-[#94DD22] bg-[#F8FAF4] hover:bg-[#E9F9CE]/60 transition-all"
                                    >
                                        <div class="min-w-0">
                                            <span class="block font-sans text-xs font-extrabold text-[#1B3800]">{{ $table['code'] }}</span>
                                            <span class="block font-body text-[10px] text-slate-500 truncate">{{ $table['zone'] }}</span>
                                        </div>
                                        <iconify-icon icon="lucide:qr-code" width="16" height="16" class="text-[#1B3800]/60 group-hover:text-[#1B3800] shrink-0"></iconify-icon>
                                    </a>
                                @endforeach
                            </div>
                        </div>

                        {{-- Kursi Shared Workspace --}}
                        @if (count($coworkSeats) > 0)
                            <div class="mt-5 pt-4 border-t border-slate-100">
                                <span class="block font-sans text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-2">
                                    Kursi Shared Workspace Aktif
                                </span>
                                <div class="flex flex-wrap gap-2">
                                    @foreach (array_slice($coworkSeats, 0, 8) as $seat)
                                        <a
                                            href="{{ $seat['scan_url'] }}"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-200 hover:border-[#94DD22] bg-white hover:bg-[#F7FAF1] text-[#1B3800] font-sans text-xs font-bold transition-all"
                                        >
                                            <iconify-icon icon="lucide:armchair" width="13" height="13" class="text-[#5b8e09]"></iconify-icon>
                                            <span>{{ $seat['code'] }}</span>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js" defer></script>
@endpush
